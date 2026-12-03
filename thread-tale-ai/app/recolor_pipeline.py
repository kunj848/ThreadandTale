import time
import os
import cv2
import numpy as np
from typing import Dict, Any, List, Optional

from app.utils.image_loader import load_image
from app.utils.image_export import export_image
from app.detector import detect_garments_pipeline
from app.color_engine import recolor_fabric_cielab, composite_recolored_garment
from app.quality_checker import evaluate_recolor_quality
from app.config import settings
from app.utils.logging import logger

def run_single_garment_recolor(
    image_input: str,
    target_hex: str,
    garment_id: Optional[str] = None,
    color_name: str = "Variant",
    output_format: str = "webp"
) -> Dict[str, Any]:
    """
    Executes single garment instance recoloring.
    """
    t0 = time.time()
    bgr, alpha, path = load_image(image_input)
    img_name = os.path.splitext(os.path.basename(path))[0]

    instances, masks_dict = detect_garments_pipeline(bgr, alpha, image_id=img_name)
    if not instances:
        raise ValueError("No garments detected in the provided image.")

    # Select target garment mask
    if garment_id and garment_id in masks_dict:
        selected_gid = garment_id
        target_mask = masks_dict[garment_id]
    else:
        # Default to primary detected garment (e.g. top_wear, dress, or studio)
        selected_gid = instances[0]["garment_id"]
        target_mask = masks_dict[selected_gid]

    # Recolor fabric in CIELAB
    recolored_fabric = recolor_fabric_cielab(bgr, target_mask, target_hex)
    
    # Composite onto scene
    final_bgr = composite_recolored_garment(bgr, recolored_fabric, target_mask)

    # Quality Gate
    passed, score, metrics = evaluate_recolor_quality(bgr, final_bgr, target_mask)

    # Export image
    filename, abs_path = export_image(final_bgr, alpha=alpha, output_format=output_format, filename_prefix=f"recolor_{target_hex.lstrip('#')}")

    # Relative web URL
    rel_url = f"outputs/{filename}"
    duration = round(time.time() - t0, 3)

    return {
        "success": True,
        "recolored_image_url": rel_url,
        "recolored_image_path": abs_path,
        "target_hex": target_hex,
        "color_name": color_name,
        "garment_id": selected_gid,
        "quality_passed": passed,
        "quality_score": score,
        "metrics": metrics,
        "processing_time_sec": duration
    }

def run_multi_garment_recolor(
    image_input: str,
    transformations: List[Dict[str, str]],
    output_format: str = "webp"
) -> Dict[str, Any]:
    """
    Executes multi-garment recoloring in one pass (e.g. Top wear to Red, Pants to Black).
    """
    t0 = time.time()
    bgr, alpha, path = load_image(image_input)
    img_name = os.path.splitext(os.path.basename(path))[0]

    instances, masks_dict = detect_garments_pipeline(bgr, alpha, image_id=img_name)
    if not instances:
        raise ValueError("No garments detected in the provided image.")

    current_bgr = bgr.copy()
    transformed_count = 0
    all_masks = []

    for item in transformations:
        gid = item.get("garment_id")
        hex_val = item.get("target_hex")
        if gid in masks_dict and hex_val:
            mask = masks_dict[gid]
            recolored_fabric = recolor_fabric_cielab(current_bgr, mask, hex_val)
            current_bgr = composite_recolored_garment(current_bgr, recolored_fabric, mask)
            transformed_count += 1
            all_masks.append(mask)

    combined_mask = np.maximum.reduce(all_masks) if all_masks else np.zeros(bgr.shape[:2], dtype=np.uint8)
    passed, score, metrics = evaluate_recolor_quality(bgr, current_bgr, combined_mask)

    filename, abs_path = export_image(current_bgr, alpha=alpha, output_format=output_format, filename_prefix="multi_recolor")
    rel_url = f"outputs/{filename}"
    duration = round(time.time() - t0, 3)

    return {
        "success": True,
        "recolored_image_url": rel_url,
        "recolored_image_path": abs_path,
        "transformed_count": transformed_count,
        "quality_passed": passed,
        "quality_score": score,
        "metrics": metrics,
        "processing_time_sec": duration
    }

