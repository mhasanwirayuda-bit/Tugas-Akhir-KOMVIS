import base64
from dataclasses import dataclass
from typing import Any, Dict, Optional, Tuple

import cv2
import numpy as np

INPUT_HEIGHT = 100
INPUT_WIDTH = 100
INPUT_CHANNELS = 1


@dataclass
class ImageQualityResult:
    ok: bool
    reason: Optional[str]
    blur_score: float
    contrast_range: float
    ink_ratio: float


def _encode_gray_png_base64(gray_img: np.ndarray) -> str:
    success, buf = cv2.imencode(".png", gray_img)
    if not success:
        return ""
    b64 = base64.b64encode(buf.tobytes()).decode("ascii")
    return f"data:image/png;base64,{b64}"


def _safe_normalize_polarity(gray: np.ndarray) -> Tuple[np.ndarray, bool]:
    """
    Pastikan karakter berupa tinta gelap di atas latar terang, tanpa membalik
    gambar dataset yang memang sudah berlatar putih.
    Hanya membalik jika tepi jelas gelap dan bagian tengah lebih terang.
    """
    h, w = gray.shape
    pad_y = max(2, min(6, h // 12))
    pad_x = max(2, min(6, w // 12))

    border_pixels = np.concatenate([
        gray[:pad_y, :].ravel(),
        gray[-pad_y:, :].ravel(),
        gray[:, :pad_x].ravel(),
        gray[:, -pad_x:].ravel(),
    ])
    border_median = float(np.median(border_pixels))

    cy1, cy2 = h // 4, max(h // 4 + 1, (3 * h) // 4)
    cx1, cx2 = w // 4, max(w // 4 + 1, (3 * w) // 4)
    center_mean = float(np.mean(gray[cy1:cy2, cx1:cx2]))

    if border_median < 110.0 and center_mean > border_median + 18.0:
        return 255 - gray, True
    return gray, False


def preprocess_bgr(
    image_bgr: np.ndarray,
    return_debug: bool = False,
) -> Tuple[np.ndarray, Dict[str, Any]]:
    """
    Pipeline preprocessing OpenCV yang IDENTIK untuk training & prediksi Flask:
    1. Konversi ke grayscale.
    2. Denoising ringan dengan GaussianBlur 3x3.
    3. Cek polaritas latar aman (tidak membalik gambar normal secara sembarangan).
    4. Normalisasi pencahayaan (morphological closing background division) agar
       foto kamera dan citra dataset memiliki latar terang yang konsisten tanpa
       thresholding keras yang menghapus guratan tipis.
    5. Deteksi bounding box karakter + padding persegi 18% lalu resize ke 100x100.
    6. Normalisasi piksel [0.0, 1.0] float32 shape (100, 100, 1).
    """
    if image_bgr is None or image_bgr.size == 0:
        raise ValueError("Citra kosong atau tidak dapat dibaca oleh OpenCV.")

    if image_bgr.ndim == 2:
        gray = image_bgr.copy()
    elif image_bgr.shape[2] == 4:
        # Kompositkan alpha channel di atas latar putih agar transparansi tidak jadi hitam
        bgr = image_bgr[:, :, :3].astype(np.float32)
        alpha = (image_bgr[:, :, 3:4].astype(np.float32)) / 255.0
        composited = bgr * alpha + 255.0 * (1.0 - alpha)
        gray = cv2.cvtColor(composited.astype(np.uint8), cv2.COLOR_BGR2GRAY)
    else:
        gray = cv2.cvtColor(image_bgr, cv2.COLOR_BGR2GRAY)

    # Ukur kualitas citra awal sebelum pemrosesan
    p5, p95 = np.percentile(gray, [5, 95])
    contrast_range = float(p95 - p5)
    blur_score = float(cv2.Laplacian(gray, cv2.CV_64F).var())

    # Reduksi noise ringan tanpa menghilangkan guratan 1-2 px
    denoised = cv2.GaussianBlur(gray, (3, 3), 0)
    polarity_fixed, was_inverted = _safe_normalize_polarity(denoised)

    # Normalisasi pencahayaan latar belakang (aman untuk foto kertas / bayangan)
    h, w = polarity_fixed.shape
    ksize = max(15, min(45, (min(h, w) // 4) | 1))
    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (ksize, ksize))
    background = cv2.morphologyEx(polarity_fixed, cv2.MORPH_CLOSE, kernel)
    background = np.maximum(background, 1)
    normalized = cv2.divide(polarity_fixed, background, scale=255)

    # Bersihkan sedikit noise latar sangat terang tanpa memotong anti-aliasing guratan
    cleaned = normalized.copy()
    cleaned[cleaned > 238] = 255

    # Gunakan Otsu hanya untuk menemukan ROI guratan karakter secara aman
    otsu_val, otsu_inv = cv2.threshold(
        cleaned, 0, 255, cv2.THRESH_BINARY_INV + cv2.THRESH_OTSU
    )
    ink_mask = (cleaned < min(215, max(120, int(otsu_val)))).astype(np.uint8)
    # Gabungkan dengan threshold gelap absolut agar guratan tipis tetap masuk ROI
    ink_mask = np.maximum(ink_mask, (cleaned < 195).astype(np.uint8))

    ys, xs = np.where(ink_mask > 0)
    ink_ratio = float(np.mean(ink_mask > 0))

    if len(xs) > 12 and len(ys) > 12:
        x1, x2 = int(xs.min()), int(xs.max())
        y1, y2 = int(ys.min()), int(ys.max())
        bw = x2 - x1 + 1
        bh = y2 - y1 + 1
        side = max(bw, bh)
        pad = max(6, int(round(side * 0.20)))
        canvas_side = side + 2 * pad

        square = np.full((canvas_side, canvas_side), 255, dtype=np.uint8)
        crop = cleaned[y1 : y2 + 1, x1 : x2 + 1]
        offset_y = (canvas_side - bh) // 2
        offset_x = (canvas_side - bw) // 2
        square[offset_y : offset_y + bh, offset_x : offset_x + bw] = crop
        roi_used = True
    else:
        square = cleaned
        roi_used = False

    interp = (
        cv2.INTER_AREA
        if square.shape[0] > INPUT_HEIGHT or square.shape[1] > INPUT_WIDTH
        else cv2.INTER_CUBIC
    )
    resized = cv2.resize(square, (INPUT_WIDTH, INPUT_HEIGHT), interpolation=interp)

    # Normalisasi [0.0, 1.0] float32
    model_input = (resized.astype(np.float32) / 255.0)[..., np.newaxis]

    debug_info: Dict[str, Any] = {
        "original_shape": [int(h), int(w)],
        "was_inverted": was_inverted,
        "blur_score": round(blur_score, 2),
        "contrast_range": round(contrast_range, 2),
        "ink_ratio": round(ink_ratio, 4),
        "otsu_threshold": int(otsu_val),
        "roi_cropped": roi_used,
    }

    if return_debug:
        # Buat preview thumbnail untuk visualisasi debugging
        gray_vis = cv2.resize(gray, (INPUT_WIDTH, INPUT_HEIGHT), interpolation=cv2.INTER_AREA)
        norm_vis = cv2.resize(cleaned, (INPUT_WIDTH, INPUT_HEIGHT), interpolation=cv2.INTER_AREA)
        debug_info["visualizations"] = {
            "grayscale": _encode_gray_png_base64(gray_vis),
            "normalized": _encode_gray_png_base64(norm_vis),
            "model_input": _encode_gray_png_base64(resized),
        }

    return model_input, debug_info


def validate_image_quality(debug_info: Dict[str, Any], is_camera_or_upload: bool = True) -> ImageQualityResult:
    """
    Validasi dasar kualitas gambar sebelum dipercaya untuk prediksi:
    - Memeriksa keberadaan guratan/kontras karakter.
    - Memeriksa keburaman ekstrem pada foto kamera/unggah baru.
    """
    blur_score = float(debug_info.get("blur_score", 0.0))
    contrast = float(debug_info.get("contrast_range", 0.0))
    ink_ratio = float(debug_info.get("ink_ratio", 0.0))
    roi_cropped = bool(debug_info.get("roi_cropped", False))

    if not roi_cropped or ink_ratio < 0.0025:
        return ImageQualityResult(
            ok=False,
            reason="Karakter tidak terlihat jelas pada gambar. Pastikan gambar berisi satu karakter Aksara Lampung dengan latar yang cukup kontras.",
            blur_score=blur_score,
            contrast_range=contrast,
            ink_ratio=ink_ratio,
        )

    if contrast < 18.0:
        return ImageQualityResult(
            ok=False,
            reason="Kontras gambar terlalu rendah sehingga guratan aksara sulit dibedakan dari latar belakang.",
            blur_score=blur_score,
            contrast_range=contrast,
            ink_ratio=ink_ratio,
        )

    if is_camera_or_upload and blur_score < 10.0:
        return ImageQualityResult(
            ok=False,
            reason="Gambar terlalu buram untuk diproses dengan baik. Ambil ulang foto dengan fokus yang lebih tajam.",
            blur_score=blur_score,
            contrast_range=contrast,
            ink_ratio=ink_ratio,
        )

    return ImageQualityResult(
        ok=True,
        reason=None,
        blur_score=blur_score,
        contrast_range=contrast,
        ink_ratio=ink_ratio,
    )
