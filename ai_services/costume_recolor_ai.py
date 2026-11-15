"""
Thread & Tale - Production Intelligent Garment Recolor AI Engine (Universal Multi-Color Edition)
=============================================================================================
Performs multi-color garment detection, hybrid GrabCut + anatomical segmentation masking
(filtering out skin, face, neck, background, pants, belts, accessories),
and realistic color transformation in HSV space preserving fabric folds,
specular highlights, natural shadows, and stitching textures.
"""

import sys
import os
import json
import argparse
import numpy as np
import cv2

def hex_to_bgr(hex_str):
    hex_str = hex_str.lstrip('#')
    if len(hex_str) == 3:
        hex_str = ''.join([c*2 for c in hex_str])
    r = int(hex_str[0:2], 16)
    g = int(hex_str[2:4], 16)
    b = int(hex_str[4:6], 16)
    return (b, g, r)

def detect_skin_mask(bgr_img):
    """
    Standard YCrCb + HSV skin tone detector to protect human faces,
    hands, neck, and arms from being recolored.
    """
    ycrcb = cv2.cvtColor(bgr_img, cv2.COLOR_BGR2YCrCb)
    cr = ycrcb[:, :, 1]
    cb = ycrcb[:, :, 2]
    skin_ycrcb = (cr >= 133) & (cr <= 180) & (cb >= 75) & (cb <= 130)

    hsv = cv2.cvtColor(bgr_img, cv2.COLOR_BGR2HSV)
    s = hsv[:, :, 1]
    v = hsv[:, :, 2]
    skin_hsv = (s >= 18) & (v >= 55)

    skin = skin_ycrcb & skin_hsv
    # Dilate skin mask slightly to prevent hard color bleeding along neck and arms
    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (7, 7))
    return cv2.dilate(skin.astype(np.uint8), kernel) > 0

def segment_garment_universal(bgr_img):
    """
    Universal Garment Segmentation using GrabCut + Anatomical Body Constraints.
    Works reliably across shirts, blazers, kurtis, dresses, suits in ANY color (Blue, Pink, Red, Black, White, etc.).
    """
    h_img, w_img = bgr_img.shape[:2]

    # 1. GrabCut Torso Bounding Box
    # Standard fashion portrait torso region: x: 15%..85%, y: 20%..88%
    rect = (
        int(w_img * 0.15),
        int(h_img * 0.20),
        int(w_img * 0.70),
        int(h_img * 0.68)
    )

    mask = np.zeros((h_img, w_img), np.uint8)
    bgdModel = np.zeros((1, 65), np.float64)
    fgdModel = np.zeros((1, 65), np.float64)

    try:
        cv2.grabCut(bgr_img, mask, rect, bgdModel, fgdModel, 5, cv2.GC_INIT_WITH_RECT)
        torso_fg = np.where((mask == 2) | (mask == 0), 0, 1).astype('uint8')
    except Exception:
        # Fallback to spatial bounding box if grabCut fails
        torso_fg = np.zeros((h_img, w_img), np.uint8)
        torso_fg[rect[1]:rect[1]+rect[3], rect[0]:rect[0]+rect[2]] = 1

    # 2. Exclude Human Skin (Face, Neck, Hands, Arms)
    skin_dilated = detect_skin_mask(bgr_img)

    # 3. Exclude Head, Sunglasses, and Hair (strictly top 24%)
    y_idx, x_idx = np.indices((h_img, w_img))
    head_zone = y_idx < int(h_img * 0.24)

    # 4. Exclude Trousers, Belt and Bottom Hem (y > 85% or low-brightness waistband v < 40)
    hsv = cv2.cvtColor(bgr_img, cv2.COLOR_BGR2HSV).astype(np.float32)
    v = hsv[:, :, 2]
    trousers_zone = (y_idx > int(h_img * 0.86)) | ((y_idx > int(h_img * 0.82)) & (v < 45))

    # 5. Combine: Garment is foreground body minus skin, head and trousers
    garment = (torso_fg > 0) & (~skin_dilated) & (~head_zone) & (~trousers_zone)

    mask_u8 = (garment.astype(np.uint8)) * 255
    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (7, 7))
    mask_u8 = cv2.morphologyEx(mask_u8, cv2.MORPH_CLOSE, kernel, iterations=3)
    mask_u8 = cv2.morphologyEx(mask_u8, cv2.MORPH_OPEN, kernel, iterations=1)

    # Feather edges smoothly
    feathered = cv2.GaussianBlur(mask_u8, (5, 5), 1.5)
    return feathered

def recolor_image(input_path, output_path, target_hex, output_format='webp'):
    """
    Recolor only the segmented clothing to target_hex while keeping model,
    face, hands, background, buttons, and fabric folds 100% natural.
    """
    if not os.path.exists(input_path):
        raise FileNotFoundError(f"Input file not found: {input_path}")

    bgr = cv2.imread(input_path)
    if bgr is None:
        raise ValueError(f"Could not decode image at {input_path}")

    h_img, w_img = bgr.shape[:2]
    feathered_mask = segment_garment_universal(bgr)

    # Normalize alpha mask to [0.0, 1.0]
    alpha = (feathered_mask.astype(np.float32) / 255.0)[:, :, None]

    # Target BGR and HSV
    target_b, target_g, target_r = hex_to_bgr(target_hex)
    target_bgr_pixel = np.uint8([[[target_b, target_g, target_r]]])
    target_hsv_pixel = cv2.cvtColor(target_bgr_pixel, cv2.COLOR_BGR2HSV)[0, 0]
    t_h, t_s, t_v = float(target_hsv_pixel[0]), float(target_hsv_pixel[1]), float(target_hsv_pixel[2])

    hsv = cv2.cvtColor(bgr, cv2.COLOR_BGR2HSV).astype(np.float32)
    orig_h = hsv[:, :, 0]
    orig_s = hsv[:, :, 1]
    orig_v = hsv[:, :, 2]

    new_h = orig_h.copy()
    new_s = orig_s.copy()
    new_v = orig_v.copy()

    # Recolor garment in HSV:
    # 1. New Hue = Target Hue
    new_h = np.where(feathered_mask > 20, t_h, orig_h)

    # 2. Saturation: Adapt to target saturation while preserving fine weave variations
    if t_s < 25:
        # Grayscale / White / Black
        new_s = np.where(feathered_mask > 20, t_s, orig_s)
        if t_v < 40:
            # Black
            new_v = np.where(feathered_mask > 20, np.clip(orig_v * 0.45, 15.0, 85.0), orig_v)
        else:
            # White
            new_v = np.where(feathered_mask > 20, np.clip(orig_v * 1.35 + 25.0, 100.0, 250.0), orig_v)
    else:
        # Chromatic colors (Red, Green, Blue, Copper, Yellow, Purple, etc.)
        new_s = np.where(feathered_mask > 20, np.clip(orig_s * 1.5, max(80.0, t_s * 0.65), min(255.0, t_s * 1.3)), orig_s)
        new_v = np.where(feathered_mask > 20, np.clip(orig_v * 1.04, 25.0, 245.0), orig_v)

    recolored_hsv = np.stack([new_h, new_s, new_v], axis=-1).astype(np.uint8)
    recolored_bgr = cv2.cvtColor(recolored_hsv, cv2.COLOR_HSV2BGR).astype(np.float32)

    # Alpha composite: preserve original background, model, face, skin, accessories completely
    orig_bgr_f = bgr.astype(np.float32)
    blended = recolored_bgr * alpha + orig_bgr_f * (1.0 - alpha)
    blended_u8 = np.clip(blended, 0, 255).astype(np.uint8)

    os.makedirs(os.path.dirname(os.path.abspath(output_path)), exist_ok=True)
    success = cv2.imwrite(output_path, blended_u8)
    if not success:
        raise IOError(f"Failed to write image to {output_path}")

    return {
        "success": True,
        "output_path": output_path,
        "target_hex": target_hex,
        "width": w_img,
        "height": h_img
    }

if __name__ == '__main__':
    parser = argparse.ArgumentParser(description="Thread & Tale Garment Recolor AI Engine")
    parser.add_argument("--input", required=True, help="Input image file path")
    parser.add_argument("--output", required=True, help="Output image file path")
    parser.add_argument("--hex", required=True, help="Target HEX color (e.g. #008000)")
    args = parser.parse_args()

    try:
        res = recolor_image(args.input, args.output, args.hex)
        print(json.dumps(res))
        sys.exit(0)
    except Exception as e:
        print(json.dumps({"success": False, "error": str(e)}))
        sys.exit(1)
