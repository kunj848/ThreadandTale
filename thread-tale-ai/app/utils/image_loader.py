import os
import base64
import re
import uuid
from typing import Tuple, Optional
import numpy as np
import cv2
from PIL import Image

from app.config import settings
from app.utils.logging import logger

def save_base64_image(base64_str: str, prefix: str = "img") -> Tuple[str, str]:
    """
    Decodes a base64 image string and saves it safely in UPLOAD_DIR.
    Returns (unique_id, absolute_file_path).
    """
    match = re.match(r"^data:image/(\w+);base64,", base64_str)
    ext = "jpg"
    data_str = base64_str
    if match:
        ext = match.group(1).lower()
        if ext == "jpeg":
            ext = "jpg"
        data_str = base64_str[match.end():]
    
    unique_id = f"{prefix}_{uuid.uuid4().hex[:12]}"
    filename = f"{unique_id}.{ext}"
    filepath = str(settings.UPLOAD_DIR / filename)
    
    try:
        raw_bytes = base64.b64decode(data_str)
        with open(filepath, "wb") as f:
            f.write(raw_bytes)
        return unique_id, filepath
    except Exception as e:
        logger.error(f"Failed to decode base64 image: {e}")
        raise ValueError("Invalid base64 image data")

def load_image(image_input: str) -> Tuple[np.ndarray, Optional[np.ndarray], str]:
    """
    Loads an image from a path, image_id, or base64 string.
    Returns (bgr_image, alpha_channel, resolved_path).
    """
    if image_input.startswith("data:image/"):
        _, resolved_path = save_base64_image(image_input)
    elif os.path.isabs(image_input) and os.path.exists(image_input):
        resolved_path = image_input
    else:
        # Check in UPLOAD_DIR or relative to project root
        candidate = settings.UPLOAD_DIR / image_input
        if candidate.exists():
            resolved_path = str(candidate)
        else:
            # Check relative to thread-tale-main
            candidate_main = settings.BASE_DIR.parent / image_input
            if candidate_main.exists():
                resolved_path = str(candidate_main)
            elif os.path.exists(image_input):
                resolved_path = os.path.abspath(image_input)
            else:
                raise FileNotFoundError(f"Image not found: {image_input}")

    raw_img = cv2.imread(resolved_path, cv2.IMREAD_UNCHANGED)
    if raw_img is None:
        raise ValueError(f"Could not decode image at {resolved_path}")

    alpha_channel = None
    if len(raw_img.shape) == 3 and raw_img.shape[2] == 4:
        alpha_channel = raw_img[:, :, 3]
        bgr = raw_img[:, :, :3]
    elif len(raw_img.shape) == 2:
        bgr = cv2.cvtColor(raw_img, cv2.COLOR_GRAY2BGR)
    else:
        bgr = raw_img[:, :, :3]

    return bgr, alpha_channel, resolved_path

