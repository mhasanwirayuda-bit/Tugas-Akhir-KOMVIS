import json
import os
import random
from collections import Counter
from pathlib import Path
from typing import Dict, List, Tuple

import cv2
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
import tensorflow as tf
from sklearn.metrics import (
    accuracy_score,
    classification_report,
    confusion_matrix,
    precision_recall_fscore_support,
)
from sklearn.model_selection import train_test_split
from tensorflow import keras
from tensorflow.keras import layers

from preprocess import INPUT_CHANNELS, INPUT_HEIGHT, INPUT_WIDTH, preprocess_bgr

SEED = 42
random.seed(SEED)
np.random.seed(SEED)
tf.random.set_seed(SEED)

BASE_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = BASE_DIR.parent
DATASET_DIR = PROJECT_ROOT / "storage" / "app" / "datasets" / "Lampung"
ARTIFACTS_DIR = BASE_DIR / "artifacts"

# Pemetaan label terverifikasi sesuai 20 induk huruf (Kelabai Surat) Aksara Lampung
VERIFIED_LABEL_META: Dict[str, Dict[str, str]] = {
    "a": {"label": "A", "code": "KL-14"},
    "ba": {"label": "Ba", "code": "KL-05"},
    "ca": {"label": "Ca", "code": "KL-10"},
    "da": {"label": "Da", "code": "KL-08"},
    "ga": {"label": "Ga", "code": "KL-02"},
    "gha": {"label": "Gha", "code": "KL-20"},
    "ha": {"label": "Ha", "code": "KL-19"},
    "ja": {"label": "Ja", "code": "KL-11"},
    "ka": {"label": "Ka", "code": "KL-01"},
    "la": {"label": "La", "code": "KL-15"},
    "ma": {"label": "Ma", "code": "KL-06"},
    "na": {"label": "Na", "code": "KL-09"},
    "nga": {"label": "Nga", "code": "KL-03"},
    "nya": {"label": "Nya", "code": "KL-12"},
    "pa": {"label": "Pa", "code": "KL-04"},
    "ra": {"label": "Ra", "code": "KL-16"},
    "sa": {"label": "Sa", "code": "KL-17"},
    "ta": {"label": "Ta", "code": "KL-07"},
    "wa": {"label": "Wa", "code": "KL-18"},
    "ya": {"label": "Ya", "code": "KL-13"},
}


def imread_unicode(path: Path) -> np.ndarray:
    data = np.fromfile(str(path), dtype=np.uint8)
    img = cv2.imdecode(data, cv2.IMREAD_UNCHANGED)
    if img is None:
        raise ValueError(f"Gagal membaca gambar: {path}")
    return img


def load_dataset() -> Tuple[np.ndarray, np.ndarray, List[str], List[str]]:
    if not DATASET_DIR.exists():
        raise FileNotFoundError(f"Dataset directory tidak ditemukan: {DATASET_DIR}")

    class_dirs = sorted([p for p in DATASET_DIR.iterdir() if p.is_dir()], key=lambda p: p.name.lower())
    class_names = [d.name for d in class_dirs]

    for cname in class_names:
        if cname not in VERIFIED_LABEL_META:
            raise ValueError(f"Kelas '{cname}' pada dataset belum terpetakan di VERIFIED_LABEL_META.")

    images: List[np.ndarray] = []
    labels: List[int] = []
    rel_paths: List[str] = []

    debug_samples = []

    for idx, cls_dir in enumerate(class_dirs):
        files = sorted([p for p in cls_dir.iterdir() if p.is_file() and p.suffix.lower() in {".png", ".jpg", ".jpeg", ".webp"}], key=lambda p: p.name)
        for f_idx, fpath in enumerate(files):
            bgr = imread_unicode(fpath)
            processed, dbg = preprocess_bgr(bgr, return_debug=(f_idx == 0 and idx < 8))
            images.append(processed)
            labels.append(idx)
            rel_paths.append(f"{cls_dir.name}/{fpath.name}")

            if f_idx == 0 and idx < 8:
                debug_samples.append((cls_dir.name, bgr, processed, dbg))

    save_preprocessing_debug_grid(debug_samples, ARTIFACTS_DIR / "preprocessing_debug_samples.png")

    X = np.stack(images, axis=0).astype(np.float32)
    y = np.array(labels, dtype=np.int32)
    return X, y, class_names, rel_paths


def save_preprocessing_debug_grid(samples: list, out_path: Path) -> None:
    if not samples:
        return
    out_path.parent.mkdir(parents=True, exist_ok=True)
    n = len(samples)
    fig, axes = plt.subplots(n, 2, figsize=(6, 2.3 * n))
    if n == 1:
        axes = np.array([axes])
    for row, (cname, raw_bgr, proc, _) in enumerate(samples):
        raw_rgb = cv2.cvtColor(raw_bgr, cv2.COLOR_BGR2RGB) if raw_bgr.ndim == 3 else raw_bgr
        axes[row, 0].imshow(raw_rgb)
        axes[row, 0].set_title(f"Asli: {cname}")
        axes[row, 0].axis("off")

        axes[row, 1].imshow(proc[:, :, 0], cmap="gray", vmin=0.0, vmax=1.0)
        axes[row, 1].set_title(f"Preprocessed: {cname} (100x100)")
        axes[row, 1].axis("off")

    plt.tight_layout()
    plt.savefig(out_path, dpi=140)
    plt.close(fig)


def build_cnn_model(num_classes: int) -> keras.Model:
    # Augmentasi hanya aktif saat training=True (tidak aktif saat validation/testing/predict)
    # Catatan: tidak memakai flip karena membalik karakter aksara mengubah identitas huruf.
    data_augmentation = keras.Sequential(
        [
            layers.RandomRotation(0.05, fill_mode="constant", fill_value=1.0),
            layers.RandomTranslation(0.06, 0.06, fill_mode="constant", fill_value=1.0),
            layers.RandomZoom(0.07, fill_mode="constant", fill_value=1.0),
        ],
        name="aksara_augmentation",
    )

    inputs = keras.Input(shape=(INPUT_HEIGHT, INPUT_WIDTH, INPUT_CHANNELS), name="image_input")
    x = data_augmentation(inputs)

    for filters, drop_rate in [(32, 0.15), (64, 0.20), (128, 0.25)]:
        x = layers.Conv2D(filters, (3, 3), padding="same", use_bias=False)(x)
        x = layers.BatchNormalization()(x)
        x = layers.ReLU()(x)
        x = layers.Conv2D(filters, (3, 3), padding="same", use_bias=False)(x)
        x = layers.BatchNormalization()(x)
        x = layers.ReLU()(x)
        x = layers.MaxPooling2D((2, 2))(x)
        x = layers.Dropout(drop_rate)(x)

    x = layers.Conv2D(192, (3, 3), padding="same", use_bias=False)(x)
    x = layers.BatchNormalization()(x)
    x = layers.ReLU()(x)
    x = layers.GlobalAveragePooling2D()(x)
    x = layers.Dropout(0.35)(x)
    x = layers.Dense(192, activation="relu")(x)
    x = layers.Dropout(0.30)(x)
    outputs = layers.Dense(num_classes, activation="softmax", name="predictions")(x)

    model = keras.Model(inputs=inputs, outputs=outputs, name="AksaraLampungCNN")
    model.compile(
        optimizer=keras.optimizers.Adam(learning_rate=1e-3),
        loss=keras.losses.SparseCategoricalCrossentropy(),
        metrics=["accuracy"],
    )
    return model


def calibrate_confidence_threshold(model: keras.Model, X_val: np.ndarray, y_val: np.ndarray) -> dict:
    """
    Menentukan ambang batas confidence berbasis evaluasi validation set,
    bukan memilih angka sembarangan.
    """
    val_probs = model.predict(X_val, batch_size=64, verbose=0)
    val_pred = np.argmax(val_probs, axis=1)
    val_conf = np.max(val_probs, axis=1)
    is_correct = (val_pred == y_val)

    correct_confs = val_conf[is_correct]
    wrong_confs = val_conf[~is_correct]

    candidates = []
    for thr in np.arange(0.50, 0.86, 0.05):
        thr = round(float(thr), 2)
        accepted = val_conf >= thr
        coverage = float(np.mean(accepted))
        accepted_acc = float(np.mean(is_correct[accepted])) if np.any(accepted) else 0.0
        false_high_rate = float(np.mean((~is_correct) & accepted))
        candidates.append({
            "threshold": thr,
            "coverage": round(coverage, 4),
            "accepted_accuracy": round(accepted_acc, 4),
            "false_confident_rate": round(false_high_rate, 4),
        })

    # Pilih ambang yang menjaga akurasi sampel diterima >= 95% (atau tertinggi) dengan coverage >= 85%
    viable = [c for c in candidates if c["coverage"] >= 0.85]
    if viable:
        chosen = max(viable, key=lambda c: (c["accepted_accuracy"], -c["false_confident_rate"], c["threshold"]))
    else:
        chosen = max(candidates, key=lambda c: (c["accepted_accuracy"], c["coverage"]))

    return {
        "recommended_threshold": chosen["threshold"],
        "validation_accuracy": round(float(np.mean(is_correct)), 4),
        "mean_confidence_correct": round(float(np.mean(correct_confs)), 4) if len(correct_confs) else 0.0,
        "mean_confidence_wrong": round(float(np.mean(wrong_confs)), 4) if len(wrong_confs) else 0.0,
        "threshold_sweep": candidates,
    }


def save_training_plots(history: dict, out_path: Path) -> None:
    fig, (ax1, ax2) = plt.subplots(1, 2, figsize=(11, 4.2))
    epochs = range(1, len(history["loss"]) + 1)

    ax1.plot(epochs, history["accuracy"], label="Training Accuracy")
    ax1.plot(epochs, history["val_accuracy"], label="Validation Accuracy")
    ax1.set_title("Akurasi Training vs Validation")
    ax1.set_xlabel("Epoch")
    ax1.set_ylabel("Accuracy")
    ax1.legend()
    ax1.grid(alpha=0.25)

    ax2.plot(epochs, history["loss"], label="Training Loss")
    ax2.plot(epochs, history["val_loss"], label="Validation Loss")
    ax2.set_title("Loss Training vs Validation")
    ax2.set_xlabel("Epoch")
    ax2.set_ylabel("Loss")
    ax2.legend()
    ax2.grid(alpha=0.25)

    plt.tight_layout()
    plt.savefig(out_path, dpi=150)
    plt.close(fig)


def save_confusion_matrix_plot(cm: np.ndarray, class_names: List[str], out_path: Path) -> None:
    fig, ax = plt.subplots(figsize=(11, 9))
    im = ax.imshow(cm, interpolation="nearest", cmap=plt.cm.Blues)
    ax.figure.colorbar(im, ax=ax)
    ax.set(
        xticks=np.arange(len(class_names)),
        yticks=np.arange(len(class_names)),
        xticklabels=class_names,
        yticklabels=class_names,
        ylabel="Label Sebenarnya",
        xlabel="Label Prediksi Model",
        title="Confusion Matrix Evaluasi Testing Set (15%)",
    )
    plt.setp(ax.get_xticklabels(), rotation=45, ha="right", rotation_mode="anchor")

    thresh = cm.max() / 2.0 if cm.size else 0
    for i in range(cm.shape[0]):
        for j in range(cm.shape[1]):
            if cm[i, j] > 0:
                ax.text(
                    j,
                    i,
                    format(cm[i, j], "d"),
                    ha="center",
                    va="center",
                    color="white" if cm[i, j] > thresh else "black",
                    fontsize=8,
                )

    plt.tight_layout()
    plt.savefig(out_path, dpi=150)
    plt.close(fig)


def main() -> None:
    ARTIFACTS_DIR.mkdir(parents=True, exist_ok=True)
    print("1. Memuat dan mem-preprocess dataset Lampung...")
    X, y, class_names, rel_paths = load_dataset()
    print(f"   Total gambar: {len(X)} | Kelas: {len(class_names)} | Shape: {X.shape}")

    # Stratified split: 70% train, 15% validation, 15% testing
    indices = np.arange(len(X))
    idx_train, idx_temp, y_train, y_temp = train_test_split(
        indices, y, test_size=0.30, stratify=y, random_state=SEED
    )
    idx_val, idx_test, y_val, y_test = train_test_split(
        idx_temp, y_temp, test_size=0.50, stratify=y_temp, random_state=SEED
    )

    X_train, X_val, X_test = X[idx_train], X[idx_val], X[idx_test]

    split_manifest = {
        "seed": SEED,
        "total_images": int(len(X)),
        "train_count": int(len(idx_train)),
        "val_count": int(len(idx_val)),
        "test_count": int(len(idx_test)),
        "test_files": [rel_paths[i] for i in idx_test],
    }
    (ARTIFACTS_DIR / "dataset_split.json").write_text(
        json.dumps(split_manifest, indent=2), encoding="utf-8"
    )
    print(f"   Split stratified -> Train: {len(X_train)} | Val: {len(X_val)} | Test: {len(X_test)}")

    print("2. Membangun & melatih model CNN...")
    model = build_cnn_model(len(class_names))
    model_path = ARTIFACTS_DIR / "aksara_lampung_cnn.keras"

    callbacks = [
        keras.callbacks.EarlyStopping(
            monitor="val_loss", patience=10, restore_best_weights=True, verbose=1
        ),
        keras.callbacks.ModelCheckpoint(
            filepath=str(model_path),
            monitor="val_loss",
            save_best_only=True,
            mode="min",
            verbose=1,
        ),
        keras.callbacks.ReduceLROnPlateau(
            monitor="val_loss", factor=0.5, patience=4, min_lr=1e-5, verbose=1
        ),
    ]

    hist = model.fit(
        X_train,
        y_train,
        validation_data=(X_val, y_val),
        epochs=45,
        batch_size=32,
        callbacks=callbacks,
        verbose=2,
    )

    history_dict = {k: [float(v) for v in vals] for k, vals in hist.history.items()}
    (ARTIFACTS_DIR / "training_history.json").write_text(
        json.dumps(history_dict, indent=2), encoding="utf-8"
    )
    save_training_plots(history_dict, ARTIFACTS_DIR / "training_history.png")

    print("3. Memuat model terbaik & kalibrasi ambang confidence pada validation set...")
    best_model = keras.models.load_model(model_path)
    calibration = calibrate_confidence_threshold(best_model, X_val, y_val)

    print("4. Mengevaluasi model pada testing set (15% data yang belum pernah dilihat)...")
    test_loss, test_acc_keras = best_model.evaluate(X_test, y_test, batch_size=64, verbose=0)
    test_probs = best_model.predict(X_test, batch_size=64, verbose=0)
    y_pred = np.argmax(test_probs, axis=1)
    test_confs = np.max(test_probs, axis=1)

    acc = float(accuracy_score(y_test, y_pred))
    prec_macro, rec_macro, f1_macro, _ = precision_recall_fscore_support(
        y_test, y_pred, average="macro", zero_division=0
    )
    prec_weighted, rec_weighted, f1_weighted, _ = precision_recall_fscore_support(
        y_test, y_pred, average="weighted", zero_division=0
    )
    report_dict = classification_report(
        y_test, y_pred, target_names=class_names, output_dict=True, zero_division=0
    )
    cm = confusion_matrix(y_test, y_pred)
    save_confusion_matrix_plot(cm, class_names, ARTIFACTS_DIR / "confusion_matrix.png")

    # Identifikasi kelas paling sering salah & pasangan kekeliruan utama
    per_class_errors = []
    for i, cname in enumerate(class_names):
        total_c = int(np.sum(cm[i, :]))
        correct_c = int(cm[i, i])
        wrong_c = total_c - correct_c
        per_class_errors.append({
            "class": cname,
            "support": total_c,
            "correct": correct_c,
            "errors": wrong_c,
            "error_rate": round(wrong_c / total_c, 4) if total_c else 0.0,
        })
    per_class_errors.sort(key=lambda d: (-d["errors"], d["class"]))

    confusion_pairs = Counter()
    correct_examples = []
    wrong_examples = []
    for local_pos, global_idx in enumerate(idx_test):
        true_i = int(y_test[local_pos])
        pred_i = int(y_pred[local_pos])
        conf_val = round(float(test_confs[local_pos]), 4)
        sample_entry = {
            "file": rel_paths[global_idx],
            "true_class": class_names[true_i],
            "predicted_class": class_names[pred_i],
            "confidence": conf_val,
        }
        if true_i == pred_i:
            if len(correct_examples) < 10:
                correct_examples.append(sample_entry)
        else:
            confusion_pairs[(class_names[true_i], class_names[pred_i])] += 1
            if len(wrong_examples) < 15:
                wrong_examples.append(sample_entry)

    top_confusions = [
        {"true_class": k[0], "predicted_class": k[1], "count": v}
        for k, v in confusion_pairs.most_common(10)
    ]

    model_config = {
        "model_file": "aksara_lampung_cnn.keras",
        "class_names": class_names,
        "label_meta": {c: VERIFIED_LABEL_META[c] for c in class_names},
        "input_size": [INPUT_HEIGHT, INPUT_WIDTH, INPUT_CHANNELS],
        "confidence_threshold": calibration["recommended_threshold"],
        "calibration": calibration,
        "preprocessing": {
            "grayscale": True,
            "gaussian_blur": [3, 3],
            "morphology_bg_norm": True,
            "roi_crop_pad_ratio": 0.20,
            "pixel_range": [0.0, 1.0],
        },
    }
    (ARTIFACTS_DIR / "model_config.json").write_text(
        json.dumps(model_config, indent=2, ensure_ascii=False), encoding="utf-8"
    )

    eval_report = {
        "split": {
            "train": int(len(X_train)),
            "validation": int(len(X_val)),
            "testing": int(len(X_test)),
            "total": int(len(X)),
        },
        "epochs_trained": len(history_dict["loss"]),
        "best_val_accuracy": round(max(history_dict["val_accuracy"]), 4),
        "best_val_loss": round(min(history_dict["val_loss"]), 4),
        "test_loss": round(float(test_loss), 4),
        "test_accuracy": round(acc, 4),
        "precision_macro": round(float(prec_macro), 4),
        "recall_macro": round(float(rec_macro), 4),
        "f1_macro": round(float(f1_macro), 4),
        "precision_weighted": round(float(prec_weighted), 4),
        "recall_weighted": round(float(rec_weighted), 4),
        "f1_weighted": round(float(f1_weighted), 4),
        "confidence_calibration": calibration,
        "classification_report": report_dict,
        "confusion_matrix": cm.tolist(),
        "most_misclassified_classes": per_class_errors[:8],
        "top_confusion_pairs": top_confusions,
        "correct_examples": correct_examples,
        "wrong_examples": wrong_examples,
    }
    (ARTIFACTS_DIR / "evaluation_report.json").write_text(
        json.dumps(eval_report, indent=2, ensure_ascii=False), encoding="utf-8"
    )

    print("\n=== RINGKASAN EVALUASI TESTING SET ===")
    print(f"Test Accuracy  : {acc * 100:.2f}%")
    print(f"Macro F1-Score : {f1_macro * 100:.2f}%")
    print(f"Ambang Conf    : {calibration['recommended_threshold'] * 100:.0f}% (berbasis validation set)")
    print(f"Total Salah    : {len(y_test) - int(np.sum(y_test == y_pred))} dari {len(y_test)} gambar uji")


if __name__ == "__main__":
    main()
