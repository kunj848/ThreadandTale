import numpy as np
import cv2
from typing import Optional, List, Dict, Any

def refine_garment_mask(
    raw_mask: np.ndarray,
    bgr: np.ndarray,
    close_kernel_size: int = 5,
    blur_kernel_size: int = 3,
    blur_sigma: float = 0.8
) -> np.ndarray:
    """
    Applies high-resolution morphological hole filling, component pruning,
    and anti-aliased edge smoothing to produce a production-grade fabric mask.
    """
    mask_u8 = (raw_mask.astype(np.uint8) * 255)
    
    # Fill internal small holes (seams, button holes, weave texture)
    kernel_close = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (close_kernel_size, close_kernel_size))
    mask_closed = cv2.morphologyEx(mask_u8, cv2.MORPH_CLOSE, kernel_close)
    
    # Remove tiny detached noise specks (JPEG compression artifacts)
    kernel_open = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (3, 3))
    mask_clean = cv2.morphologyEx(mask_closed, cv2.MORPH_OPEN, kernel_open)
    
    # Keep significant connected components (garment body + sleeves)
    num_labels, labels, stats, _ = cv2.connectedComponentsWithStats(mask_clean, connectivity=8)
    if num_labels > 1:
        # Sort components by area (excluding background index 0)
        areas = stats[1:, cv2.CC_STAT_AREA]
        max_area = np.max(areas) if len(areas) > 0 else 0
        min_allowed_area = max(500, int(max_area * 0.05))
        
        pruned_mask = np.zeros_like(mask_clean)
        for i, area in enumerate(areas, start=1):
            if area >= min_allowed_area:
                pruned_mask[labels == i] = 255
    else:
        pruned_mask = mask_clean
        
    # Controlled anti-aliasing feathering (Never over-feather into skin or background)
    if blur_kernel_size > 0:
        feathered = cv2.GaussianBlur(pruned_mask, (blur_kernel_size, blur_kernel_size), blur_sigma)
    else:
        feathered = pruned_mask
        
    return feathered

def apply_manual_corrections(mask: np.ndarray, strokes: List[Dict[str, Any]]) -> np.ndarray:
    """
    Applies user brush/eraser correction strokes to an existing mask.
    Each stroke: {"type": "add"|"erase", "points": [[x, y], ...], "radius": 15}
    """
    corrected = mask.copy()
    for stroke in strokes:
        mode = stroke.get("type", "add")
        points = stroke.get("points", [])
        radius = int(stroke.get("radius", 15))
        color = 255 if mode == "add" else 0
        
        for pt in points:
            x, y = int(pt[0]), int(pt[1])
            cv2.circle(corrected, (x, y), radius, color, -1)
            
        if len(points) > 1:
            for i in range(len(points) - 1):
                pt1 = (int(points[i][0]), int(points[i][1]))
                pt2 = (int(points[i+1][0]), int(points[i+1][1]))
                cv2.line(corrected, pt1, pt2, color, thickness=radius * 2)
                
    return corrected

