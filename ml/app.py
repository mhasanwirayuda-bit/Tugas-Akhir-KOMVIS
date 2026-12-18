import json
import os
from pathlib import Path
from typing import Any, Dict, Optional

import cv2
import numpy as np
from flask import Flask, jsonify, request
from flask_cors import CORS

from preprocess import preprocess_bgr, validate_image_quality

BASE_DIR = Path(__file__).resolve().parent
ARTIFACTS_DIR = BASE_DIR / "artifacts"
MODEL_PATH = ARTIFACTS_DIR / "aksara_lampung_cnn.keras"
CONFIG_PATH = ARTIFACTS_DIR / "model_config.json"

app = Flask(__name__)
CORS(app)
app.config["MAX_CONTENT_LENGTH"] = 6 * 1024 * 1024  # sedikit di atas batas 5 MB

_model: Any = None
_model_config: Optional[Dict[str, Any]] = None
_load_error: Optional[str] = None


def load_model_and_config() -> bool:
    global _model, _model_config, _load_error
    if _model is not None and _model_config is not None:
        return True

    if not MODEL_PATH.exists() or not CONFIG_PATH.exists():
        _load_error = "Model pengenalan belum tersedia. Silakan lakukan konfigurasi model terlebih dahulu."
        return False

    try:
        import tensorflow as tf  # lazy import agar cepat memberi pesan jika artefak belum ada

        _model_config = json.loads(CONFIG_PATH.read_text(encoding="utf-8"))
        _model = tf.keras.models.load_model(MODEL_PATH)
        _load_error = None
        return True
    except Exception as exc:  # pragma: no cover
        _model = None
        _model_config = None
        _load_error = f"Gagal memuat model pengenalan: {exc}"
        return False


@app.get("/api/health")
def health():
    ready = load_model_and_config()
    if not ready:
        return jsonify({
            "status": "model_unavailable",
            "model_loaded": False,
            "message": _load_error or "Model pengenalan belum tersedia. Silakan lakukan konfigurasi model terlebih dahulu.",
        }), 503

    return jsonify({
        "status": "ok",
        "model_loaded": True,
        "num_classes": len(_model_config.get("class_names", [])),
        "input_size": _model_config.get("input_size"),
        "confidence_threshold": round(float(_model_config.get("confidence_threshold", 0.6)) * 100.0, 2),
    })


@app.post("/api/predict")
def predict():
    if not load_model_and_config():
        return jsonify({
            "status": "model_unavailable",
            "predicted_class": None,
            "predicted_label": None,
            "confidence": 0.0,
            "probabilities": [],
            "message": _load_error or "Model pengenalan belum tersedia. Silakan lakukan konfigurasi model terlebih dahulu.",
        }), 503

    if "image" not in request.files:
        return jsonify({
            "status": "bad_request",
            "predicted_class": None,
            "predicted_label": None,
            "confidence": 0.0,
            "probabilities": [],
            "message": "File gambar tidak ditemukan pada field 'image'.",
        }), 400

    file_storage = request.files["image"]
    raw_bytes = file_storage.read()
    if not raw_bytes:
        return jsonify({
            "status": "invalid_image",
            "predicted_class": None,
            "predicted_label": None,
            "confidence": 0.0,
            "probabilities": [],
            "message": "File gambar kosong atau tidak valid.",
        }), 400

    if len(raw_bytes) > 5 * 1024 * 1024:
        return jsonify({
            "status": "file_too_large",
            "predicted_class": None,
            "predicted_label": None,
            "confidence": 0.0,
            "probabilities": [],
            "message": "Ukuran gambar melebihi batas maksimal 5 MB.",
        }), 413

    arr = np.frombuffer(raw_bytes, dtype=np.uint8)
    image_bgr = cv2.imdecode(arr, cv2.IMREAD_UNCHANGED)
    if image_bgr is None:
        return jsonify({
            "status": "invalid_image",
            "predicted_class": None,
            "predicted_label": None,
            "confidence": 0.0,
            "probabilities": [],
            "message": "Gambar tidak dapat dibaca oleh OpenCV. Gunakan file JPG, PNG, atau WEBP yang valid.",
        }), 400

    try:
        model_input, debug_info = preprocess_bgr(image_bgr, return_debug=True)
    except Exception as exc:
        return jsonify({
            "status": "preprocessing_error",
            "predicted_class": None,
            "predicted_label": None,
            "confidence": 0.0,
            "probabilities": [],
            "message": f"Gagal melakukan preprocessing gambar: {exc}",
        }), 400

    quality = validate_image_quality(debug_info, is_camera_or_upload=True)
    if not quality.ok:
        return jsonify({
            "status": "unclear_image",
            "predicted_class": None,
            "predicted_label": None,
            "confidence": 0.0,
            "probabilities": [],
            "message": quality.reason,
            "debug": debug_info,
        }), 422

    # Jalankan inferensi model CNN asli (1 karakter per gambar)
    batch = np.expand_dims(model_input, axis=0)
    probs = _model.predict(batch, verbose=0)[0]

    class_names = _model_config["class_names"]
    label_meta = _model_config["label_meta"]
    threshold = float(_model_config.get("confidence_threshold", 0.65))

    top_idx = int(np.argmax(probs))
    top_prob = float(probs[top_idx])
    predicted_class = class_names[top_idx]
    predicted_label = label_meta[predicted_class]["label"]

    sorted_indices = np.argsort(probs)[::-1]
    probabilities = [
        {
            "class": class_names[int(i)],
            "label": label_meta[class_names[int(i)]]["label"],
            "code": label_meta[class_names[int(i)]]["code"],
            "probability": round(float(probs[int(i)]) * 100.0, 2),
        }
        for i in sorted_indices[:5]
    ]

    confidence_pct = round(top_prob * 100.0, 2)
    threshold_pct = round(threshold * 100.0, 2)

    if top_prob < threshold:
        status = "low_confidence"
        message = (
            "Hasil belum meyakinkan. Pastikan gambar hanya memuat satu karakter "
            "Aksara Lampung yang jelas dan tidak buram."
        )
    else:
        status = "success"
        message = "Karakter berhasil dikenali oleh model CNN."

    return jsonify({
        "status": status,
        "predicted_class": predicted_class,
        "predicted_label": predicted_label,
        "confidence": confidence_pct,
        "confidence_threshold": threshold_pct,
        "probabilities": probabilities,
        "message": message,
        "debug": debug_info,
    })


if __name__ == "__main__":
    load_model_and_config()
    port = int(os.environ.get("FLASK_PORT", "5000"))
    app.run(host="127.0.0.1", port=port, debug=False)
