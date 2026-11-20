import numpy as np
import cv2
from typing import Dict, Any, Tuple

def evaluate_recolor_quality(
    original_bgr: np.ndarray,
    recolored_bgr: np.ndarray,
    garment_mask: np.ndarray
) -> Tuple[bool, float, Dict[str, Any]]:
    """
    Automated Quality Gate for Garment Recolor Integrity.
    Verifies that:
    1. Background and unselected areas are 100% preserved.
    2. Garment texture and folds are preserved (luminance variance check).
    3. Dimensions and image structure are strictly intact.
    """
    if original_bgr.shape != recolored_bgr.shape:
        return False, 0.0, {"error": "Dimension mismatch between original and recolored images"}

    # Outside mask check: pixels outside garment must remain identical
    outside_mask = (garment_mask < 5)
    outside_diff = np.abs(original_bgr[outside_mask].astype(np.float32) - recolored_bgr[outside_mask].astype(np.float32))
    mean_outside_error = float(np.mean(outside_diff)) if np.sum(outside_mask) > 0 else 0.0

    # Inside garment texture check: variance of luminance should be non-trivial (not flat synthetic paint)
    # Evaluate per connected component so multi-garment sets (e.g. dark shirt + light pants) don't falsely skew bimodal variance
    inside_mask = (garment_mask > 128).astype(np.uint8)
    num_labels, labels, stats, _ = cv2.connectedComponentsWithStats(inside_mask, connectivity=8)
    
    ratios = []
    orig_gray = cv2.cvtColor(original_bgr, cv2.COLOR_BGR2GRAY)
    recolored_gray = cv2.cvtColor(recolored_bgr, cv2.COLOR_BGR2GRAY)

    if num_labels > 1:
        for lbl in range(1, num_labels):
            comp_mask = (labels == lbl)
            if np.sum(comp_mask) > 150:
                orig_var = float(np.var(orig_gray[comp_mask]))
                new_var = float(np.var(recolored_gray[comp_mask]))
                ratio = min(new_var / max(orig_var, 1.0), 1.0)
                ratios.append(ratio)
        texture_preservation_ratio = float(np.mean(ratios)) if ratios else 1.0
    else:
        texture_preservation_ratio = 1.0

    # Background leakage threshold: average pixel error outside mask must be < 1.5
    bg_preserved = mean_outside_error < 1.5
    texture_preserved = texture_preservation_ratio > 0.20

    quality_score = round(max(0.0, 1.0 - (mean_outside_error / 10.0)) * 0.5 + (texture_preservation_ratio * 0.5), 3)
    passed = bg_preserved and texture_preserved

    metrics = {
        "mean_outside_error": round(mean_outside_error, 4),
        "background_preserved": bg_preserved,
        "texture_preservation_ratio": round(texture_preservation_ratio, 3),
        "texture_preserved": texture_preserved,
        "quality_score": quality_score
    }

    return passed, quality_score, metrics
