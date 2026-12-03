import os
import uuid
from typing import Optional
import numpy as np
import cv2

from app.config import settings

def export_image(
    bgr: np.ndarray,
    alpha: Optional[np.ndarray] = None,
    output_format: str = "webp",
    filename_prefix: str = "recolor"
) -> Tuple[str, str]:
    """
    Saves the final composite image into OUTPUT_DIR.
    Returns (filename, absolute_path).
    """
    unique_id = f"{filename_prefix}_{uuid.uuid4().hex[:12]}"
    filename = f"{unique_id}.{output_format}"
    filepath = str(settings.OUTPUT_DIR / filename)

    ext = output_format.lower()
    params = []
    if ext == "webp":
        params = [cv2.IMWRITE_WEBP_QUALITY, 96]
    elif ext in ["jpg", "jpeg"]:
        params = [cv2.IMWRITE_JPEG_QUALITY, 98]
    elif ext == "png":
        params = [cv2.IMWRITE_PNG_COMPRESSION, 3]

    if alpha is not None and ext in ["png", "webp"]:
        h, w = bgr.shape[:2]
        bgra = np.zeros((h, w, 4), dtype=np.uint8)
        bgra[:, :, :3] = bgr
        bgra[:, :, 3] = alpha
        cv2.imwrite(filepath, bgra, params)
    else:
        cv2.imwrite(filepath, bgr, params)

    return filename, filepath

def export_mask(mask: np.ndarray, filename_prefix: str = "mask") -> Tuple[str, str]:
    """
    Saves a binary/feathered mask (0-255) as a PNG into CACHE_DIR.
    Returns (mask_id, absolute_path).
    """
    mask_id = f"{filename_prefix}_{uuid.uuid4().hex[:12]}"
    filename = f"{mask_id}.png"
    filepath = str(settings.CACHE_DIR / filename)
    cv2.imwrite(filepath, mask.astype(np.uint8))
    return mask_id, filepath

