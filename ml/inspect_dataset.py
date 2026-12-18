import hashlib
import json
from collections import Counter, defaultdict
from pathlib import Path

import numpy as np
from PIL import Image, UnidentifiedImageError

DATASET_DIR = Path(__file__).resolve().parent.parent / "storage" / "app" / "datasets" / "Lampung"
OUT_PATH = Path(__file__).resolve().parent / "artifacts" / "dataset_audit.json"


def inspect_dataset() -> dict:
    if not DATASET_DIR.exists():
        raise FileNotFoundError(f"Dataset folder not found: {DATASET_DIR}")

    class_dirs = sorted([p for p in DATASET_DIR.iterdir() if p.is_dir()], key=lambda p: p.name.lower())
    class_counts = {}
    corrupted = []
    sizes = Counter()
    modes = Counter()
    bg_polarities = Counter()
    md5_map = defaultdict(list)
    pixel_hash_map = defaultdict(list)
    mean_luminances = []
    min_ink_ratios = []

    for cls_dir in class_dirs:
        files = sorted([p for p in cls_dir.iterdir() if p.is_file()], key=lambda p: p.name)
        valid_count = 0
        for f in files:
            raw = f.read_bytes()
            md5 = hashlib.md5(raw).hexdigest()
            md5_map[md5].append(f"{cls_dir.name}/{f.name}")

            try:
                with Image.open(f) as img:
                    img.verify()
                with Image.open(f) as img:
                    sizes[f"{img.size[0]}x{img.size[1]}"] += 1
                    modes[img.mode] += 1
                    gray = img.convert("L")
                    arr = np.array(gray, dtype=np.uint8)
                    pixel_hash = hashlib.md5(arr.tobytes()).hexdigest()
                    pixel_hash_map[pixel_hash].append(f"{cls_dir.name}/{f.name}")

                    # Corner/border mean luminance vs center luminance to detect polarity
                    border = np.concatenate([arr[0, :], arr[-1, :], arr[:, 0], arr[:, -1]])
                    border_mean = float(np.mean(border))
                    bg_polarities["light_bg_dark_ink" if border_mean >= 128 else "dark_bg_light_ink"] += 1
                    mean_luminances.append(float(np.mean(arr)))
                    ink_ratio = float(np.mean(arr < 200)) if border_mean >= 128 else float(np.mean(arr > 55))
                    min_ink_ratios.append(ink_ratio)
                    valid_count += 1
            except (UnidentifiedImageError, OSError, ValueError) as exc:
                corrupted.append({"file": f"{cls_dir.name}/{f.name}", "error": str(exc)})

        class_counts[cls_dir.name] = valid_count

    exact_byte_dups = {k: v for k, v in md5_map.items() if len(v) > 1}
    exact_pixel_dups = {k: v for k, v in pixel_hash_map.items() if len(v) > 1}
    cross_class_pixel_dups = [
        v for v in exact_pixel_dups.values()
        if len({item.split("/")[0] for item in v}) > 1
    ]

    report = {
        "dataset_dir": str(DATASET_DIR),
        "total_classes": len(class_dirs),
        "classes": [d.name for d in class_dirs],
        "total_valid_images": sum(class_counts.values()),
        "corrupted_count": len(corrupted),
        "corrupted_files": corrupted,
        "class_counts": class_counts,
        "min_class_count": min(class_counts.values()) if class_counts else 0,
        "max_class_count": max(class_counts.values()) if class_counts else 0,
        "image_sizes": dict(sizes),
        "image_modes": dict(modes),
        "polarities": dict(bg_polarities),
        "mean_luminance_avg": round(float(np.mean(mean_luminances)), 2) if mean_luminances else 0.0,
        "ink_ratio_min": round(float(np.min(min_ink_ratios)), 4) if min_ink_ratios else 0.0,
        "ink_ratio_avg": round(float(np.mean(min_ink_ratios)), 4) if min_ink_ratios else 0.0,
        "exact_byte_duplicate_groups": len(exact_byte_dups),
        "exact_pixel_duplicate_groups": len(exact_pixel_dups),
        "exact_pixel_duplicate_samples": list(exact_pixel_dups.values())[:10],
        "cross_class_duplicate_groups": len(cross_class_pixel_dups),
        "cross_class_duplicate_samples": cross_class_pixel_dups[:10],
    }

    OUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    OUT_PATH.write_text(json.dumps(report, indent=2, ensure_ascii=False), encoding="utf-8")
    return report


if __name__ == "__main__":
    res = inspect_dataset()
    print(json.dumps(res, indent=2, ensure_ascii=False))
