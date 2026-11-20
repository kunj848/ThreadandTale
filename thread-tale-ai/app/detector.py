import numpy as np
import cv2
import uuid
from typing import List, Dict, Any, Tuple, Optional

from app.fashion_parser import parse_human_fashion, extract_boundary_skin_mask, SEGFORMER_CLASSES
from app.mask_refiner import refine_garment_mask
from app.utils.image_export import export_mask
from app.utils.logging import logger

def is_studio_isolated_image(bgr: np.ndarray, alpha: Optional[np.ndarray] = None) -> Tuple[bool, str]:
    """
    Determines if image is a studio flat-lay / ghost mannequin / isolated product.
    """
    if alpha is not None:
        if np.mean(alpha < 50) > 0.15:
            return True, "transparent"

    corners = [bgr[0, 0], bgr[0, -1], bgr[-1, 0], bgr[-1, -1]]
    if all(np.all(c > 238) for c in corners):
        return True, "white_studio"
    if all(np.all(c < 22) for c in corners):
        return True, "black_studio"

    return False, "model_scene"

def detect_garments_pipeline(
    bgr: np.ndarray,
    alpha: Optional[np.ndarray] = None,
    image_id: str = "img"
) -> Tuple[List[Dict[str, Any]], Dict[str, np.ndarray]]:
    """
    Universal Garment Instance Detector.
    Returns:
        instances: List of detected garment metadata dicts.
        masks_dict: Dict mapping garment_id to refined (H, W) uint8 mask array.
    """
    h, w = bgr.shape[:2]
    total_pixels = h * w
    is_studio, studio_type = is_studio_isolated_image(bgr, alpha)

    instances = []
    masks_dict = {}

    # =========================================================================
    # A. STUDIO ISOLATED APPAREL (Flat-Lay, Hanger, Ghost Mannequin)
    # =========================================================================
    if is_studio:
        logger.info(f"Detected Studio Isolated Garment image (type: {studio_type})")
        if studio_type == "transparent" and alpha is not None:
            raw_mask = (alpha > 30)
        elif studio_type == "white_studio":
            r_ch = bgr[:, :, 2].astype(np.int16)
            g_ch = bgr[:, :, 1].astype(np.int16)
            b_ch = bgr[:, :, 0].astype(np.int16)
            max_channel_diff = np.maximum.reduce([np.abs(r_ch - g_ch), np.abs(g_ch - b_ch), np.abs(r_ch - b_ch)])
            min_channel_val = np.minimum.reduce([r_ch, g_ch, b_ch])

            # Studio white background is neutral and bright
            is_white_neutral = (max_channel_diff <= 22) & (min_channel_val >= 195)
            flood = is_white_neutral.astype(np.uint8).copy()
            mask_ff = np.zeros((h + 2, w + 2), np.uint8)
            for cy, cx in [(0, 0), (0, w - 1), (h - 1, 0), (h - 1, w - 1), (0, w // 2), (h - 1, w // 2), (h // 2, 0), (h // 2, w - 1)]:
                if flood[cy, cx] == 1:
                    cv2.floodFill(flood, mask_ff, (cx, cy), 2)

            ext_bg = (flood == 2)
            ext_bg[:3, :] = is_white_neutral[:3, :]
            ext_bg[-3:, :] = is_white_neutral[-3:, :]
            ext_bg[:, :3] = is_white_neutral[:, :3]
            ext_bg[:, -3:] = is_white_neutral[:, -3:]

            raw_mask = ~ext_bg
            if alpha is not None:
                raw_mask = raw_mask & (alpha > 30)
        else: # black_studio
            corners = [bgr[0, 0], bgr[0, -1], bgr[-1, 0], bgr[-1, -1]]
            bg_color = np.median(corners, axis=0)
            dist = np.linalg.norm(bgr.astype(np.float32) - bg_color.astype(np.float32), axis=2)
            is_bg = (dist <= 20) & (bgr[:, :, 0] < 22) & (bgr[:, :, 1] < 22) & (bgr[:, :, 2] < 22)
            raw_mask = ~is_bg
            ext_bg = is_bg

        refined_mask = refine_garment_mask(raw_mask, bgr, close_kernel_size=3, blur_kernel_size=3)
        if studio_type == "white_studio":
            refined_mask[ext_bg] = 0
        g_id = f"garment_studio_1"
        mask_id, mask_path = export_mask(refined_mask, filename_prefix=f"{image_id}_{g_id}")

        y_indices, x_indices = np.where(refined_mask > 20)
        if len(y_indices) > 0:
            ymin, ymax = int(np.min(y_indices)), int(np.max(y_indices))
            xmin, xmax = int(np.min(x_indices)), int(np.max(x_indices))
            bbox = {"x": xmin, "y": ymin, "width": xmax - xmin, "height": ymax - ymin}
        else:
            bbox = {"x": 0, "y": 0, "width": w, "height": h}

        coverage = float(np.sum(refined_mask > 20) / total_pixels)
        instances.append({
            "garment_id": g_id,
            "category": "apparel",
            "label": "Studio Garment / Outfit",
            "confidence": 0.99,
            "bounding_box": bbox,
            "segmentation_mask": mask_id,
            "mask_path": mask_path,
            "mask_quality": {
                "coverage_pct": round(coverage * 100, 2),
                "mean_confidence": 0.99,
                "is_studio": True
            },
            "editable": True
        })
        masks_dict[g_id] = refined_mask
        return instances, masks_dict

    # =========================================================================
    # B. REAL FASHION MODELS (Outdoor, Lifestyle, Runway, Street Scenes)
    # =========================================================================
    logger.info("Executing SegFormer Fashion Parsing on Model Scene...")
    pred_seg, confidence_map = parse_human_fashion(bgr)

    # Categories to extract:
    # Class 4: Upper-clothes (Shirts, T-shirts, Tops, Kurtis, Jackets, Blazers)
    # Class 6: Pants (Jeans, Trousers, Leggings, Palazzo, Shorts, Joggers)
    # Class 5: Skirt
    # Class 7: Dress (One-piece dresses, Gowns, Anarkali)
    # Class 17: Scarf (Dupattas, Stoles)
    target_defs = [
        {"class_id": 4, "category": "top_wear", "label": "Top Wear / Shirt / Kurti"},
        {"class_id": 6, "category": "bottom_wear", "label": "Bottom Wear / Pants / Jeans"},
        {"class_id": 5, "category": "bottom_wear", "label": "Skirt"},
        {"class_id": 7, "category": "one_piece", "label": "Dress / Gown / One-Piece"},
        {"class_id": 17, "category": "accessory", "label": "Dupatta / Scarf"}
    ]

    # Arm, Leg, Face, and Pants segmentation masks for boundary skin & bleed prevention
    arm_segments = (pred_seg == 14) | (pred_seg == 15)
    leg_segments = (pred_seg == 12) | (pred_seg == 13)
    face_mask = (pred_seg == 11)
    pants_mask = (pred_seg == 6) | (pred_seg == 5)
    shoes_mask = (pred_seg == 9) | (pred_seg == 10)
    boundary_skin = extract_boundary_skin_mask(bgr, arm_segments | leg_segments)

    # Detect exposed neck / chest V opening below chin to protect open collar skin
    face_y, face_x = np.where(face_mask)
    if len(face_y) > 0:
        chin_y = int(np.max(face_y))
        face_cx = int(np.mean(face_x))
        neck_zone = np.zeros((h, w), dtype=bool)
        neck_zone[chin_y:min(h, chin_y + int(h * 0.16)), max(0, face_cx - int(w * 0.08)):min(w, face_cx + int(w * 0.08))] = True
        
        lab = cv2.cvtColor(bgr, cv2.COLOR_BGR2LAB).astype(np.float32)
        face_pts = lab[face_mask]
        dist_to_skin = np.sqrt((lab[:, :, 1] - np.median(face_pts[:, 1]))**2 + (lab[:, :, 2] - np.median(face_pts[:, 2]))**2)
        exposed_chest_skin = neck_zone & (dist_to_skin < 18.0)
        exposed_chest_skin = cv2.dilate(exposed_chest_skin.astype(np.uint8), cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (5, 5))) > 0
    else:
        exposed_chest_skin = np.zeros((h, w), dtype=bool)

    for target in target_defs:
        cid = target["class_id"]
        class_pixels = (pred_seg == cid)
        pixel_count = np.sum(class_pixels)

        # Minimum significant threshold: 1.5% of total image area
        if pixel_count >= int(total_pixels * 0.015):
            # Clean boundary: exclude face, shoes, pants bleed, and exposed chest skin
            if cid in [4, 7]: # Top wear or dress
                lab_img = cv2.cvtColor(bgr, cv2.COLOR_BGR2LAB).astype(np.float32)
                if np.sum(class_pixels) > 100:
                    med_L = np.median(lab_img[class_pixels, 0])
                    med_a = np.median(lab_img[class_pixels, 1])
                    med_b = np.median(lab_img[class_pixels, 2])
                    chroma_dist = np.sqrt((lab_img[:, :, 1] - med_a)**2 + (lab_img[:, :, 2] - med_b)**2)
                    candidate_fabric = (chroma_dist < 20.0) & (lab_img[:, :, 0] > (med_L * 0.40)) & (~pants_mask) & (~boundary_skin) & (~face_mask) & (~shoes_mask) & (~exposed_chest_skin)
                    dilated_core = cv2.dilate(class_pixels.astype(np.uint8), cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (31, 31))) > 0
                    clean_mask = (class_pixels | (candidate_fabric & dilated_core)) & (~face_mask) & (~boundary_skin) & (~pants_mask) & (~shoes_mask) & (~exposed_chest_skin)
                else:
                    clean_mask = class_pixels & (~face_mask) & (~boundary_skin) & (~pants_mask) & (~shoes_mask) & (~exposed_chest_skin)
            elif cid in [6, 5]: # Pants or skirt
                clean_mask = class_pixels & (~face_mask) & (~shoes_mask) & (~boundary_skin)
            else:
                clean_mask = class_pixels & (~face_mask)

            refined_mask = refine_garment_mask(clean_mask, bgr, close_kernel_size=5, blur_kernel_size=3)
            if cid in [4, 7]:
                refined_mask[exposed_chest_skin] = 0
                refined_mask[face_mask] = 0
                refined_mask[boundary_skin] = 0
                refined_mask[pants_mask] = 0
            active_px = np.sum(refined_mask > 20)

            if active_px >= int(total_pixels * 0.012):
                g_id = f"garment_{target['category']}_{cid}"
                mask_id, mask_path = export_mask(refined_mask, filename_prefix=f"{image_id}_{g_id}")

                y_indices, x_indices = np.where(refined_mask > 20)
                ymin, ymax = int(np.min(y_indices)), int(np.max(y_indices))
                xmin, xmax = int(np.min(x_indices)), int(np.max(x_indices))
                bbox = {"x": xmin, "y": ymin, "width": xmax - xmin, "height": ymax - ymin}

                mean_conf = float(np.mean(confidence_map[clean_mask])) if np.sum(clean_mask) > 0 else 0.95
                coverage = float(active_px / total_pixels)

                instances.append({
                    "garment_id": g_id,
                    "category": target["category"],
                    "label": target["label"],
                    "confidence": round(mean_conf, 4),
                    "bounding_box": bbox,
                    "segmentation_mask": mask_id,
                    "mask_path": mask_path,
                    "mask_quality": {
                        "coverage_pct": round(coverage * 100, 2),
                        "mean_confidence": round(mean_conf, 4),
                        "is_studio": False
                    },
                    "editable": True
                })
                masks_dict[g_id] = refined_mask

    return instances, masks_dict

