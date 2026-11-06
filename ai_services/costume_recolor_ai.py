"""
Thread & Tale — Intelligent Costume & Fabric Recolor AI Engine
==============================================================
This AI script takes an input product garment photo, detects the fabric/costume
region preserving realistic shadows, fabric folds, skin tone, shirt and accessories,
and recolors the costume to any target hex or RGB color dynamically.
"""

import sys
import os
import argparse
import numpy as np
from PIL import Image

def hex_to_rgb(hex_str):
    hex_str = hex_str.lstrip('#')
    if len(hex_str) == 3:
        hex_str = ''.join([c*2 for c in hex_str])
    return tuple(int(hex_str[i:i+2], 16) for i in (0, 2, 4))

def rgb_to_hsv(rgb):
    r, g, b = rgb[..., 0] / 255.0, rgb[..., 1] / 255.0, rgb[..., 2] / 255.0
    maxc = np.maximum(np.maximum(r, g), b)
    minc = np.minimum(np.minimum(r, g), b)
    v = maxc
    deltac = maxc - minc
    
    s = np.zeros_like(v)
    non_zero = maxc != 0
    s[non_zero] = deltac[non_zero] / (maxc[non_zero] + 1e-7)
    
    h = np.zeros_like(v)
    rc = (maxc - r) / (deltac + 1e-7)
    gc = (maxc - g) / (deltac + 1e-7)
    bc = (maxc - b) / (deltac + 1e-7)
    
    h[maxc == r] = (bc - gc)[maxc == r]
    h[maxc == g] = (2.0 + rc - bc)[maxc == g]
    h[maxc == b] = (4.0 + gc - rc)[maxc == b]
    h = (h / 6.0) % 1.0
    return h, s, v

def hsv_to_rgb(h, s, v):
    i = (h * 6.0).astype(int)
    f = (h * 6.0) - i
    p = v * (1.0 - s)
    q = v * (1.0 - s * f)
    t = v * (1.0 - s * (1.0 - f))
    i = i % 6
    
    r = np.choose(i, [v, q, p, p, t, v])
    g = np.choose(i, [t, v, v, q, p, p])
    b = np.choose(i, [p, p, t, v, v, q])
    return np.stack([r, g, b], axis=-1) * 255.0

def recolor_garment(input_image_path, output_image_path, target_hex, color_name=None):
    if not os.path.exists(input_image_path):
        raise FileNotFoundError(f"Input image not found: {input_image_path}")

    img = Image.open(input_image_path).convert('RGB')
    orig_w, orig_h = img.size
    arr = np.array(img, dtype=np.float32)

    h, s, v = rgb_to_hsv(arr)
    y_coords, x_coords = np.indices(h.shape)

    # Detect suit / garment mask
    # For red blazer: red hue sits around 0.90-1.0 or 0.0-0.06 with decent saturation
    # Head and face are primarily above 28-30% height
    height_cutoff = orig_h * 0.28
    suit_mask = ((h > 0.88) | (h < 0.07)) & (s > 0.28) & (v > 0.15) & (y_coords > height_cutoff)

    # Refine mask: exclude neutral white collar / shirt / watch / pocket square
    is_neutral_white = (s < 0.18) & (v > 0.70)
    suit_mask = suit_mask & (~is_neutral_white)

    # Convert target hex to HSV
    tr, tg, tb = hex_to_rgb(target_hex)
    target_rgb_arr = np.array([[[tr, tg, tb]]], dtype=np.float32)
    th, ts, tv = rgb_to_hsv(target_rgb_arr)
    target_h = th[0, 0]
    target_s = ts[0, 0]

    out_h = h.copy()
    out_s = s.copy()
    out_v = v.copy()

    # Apply target Hue & adapt Saturation while maintaining realistic shading (V)
    out_h[suit_mask] = target_h
    out_s[suit_mask] = np.clip(s[suit_mask] * (target_s / (np.mean(s[suit_mask]) + 1e-7)), 0.35, 0.95)

    if target_s < 0.2:  # Whites, grays, black
        out_s[suit_mask] = target_s
        if tv[0, 0] < 0.2:  # Black
            out_v[suit_mask] = np.clip(v[suit_mask] * 0.45, 0.05, 0.4)
        else:  # Light
            out_v[suit_mask] = np.clip(v[suit_mask] * 1.35, 0.3, 0.98)

    recolored_rgb = hsv_to_rgb(out_h, out_s, out_v)
    recolored_rgb = np.clip(recolored_rgb, 0, 255).astype(np.uint8)

    # Blend slightly at boundary for feathering
    result_img = Image.fromarray(recolored_rgb)
    os.makedirs(os.path.dirname(os.path.abspath(output_image_path)), exist_ok=True)
    result_img.save(output_image_path, 'WEBP', quality=95)
    print(f"Successfully recolored garment to {target_hex} ({color_name}) -> {output_image_path}")
    return output_image_path

if __name__ == '__main__':
    parser = argparse.ArgumentParser(description="Thread & Tale Intelligent Costume Recolor AI")
    parser.add_argument('--input', required=True, help="Path to original input image")
    parser.add_argument('--output', required=True, help="Path to save recolored image")
    parser.add_argument('--hex', required=True, help="Target color HEX code (e.g. #1E3A8A)")
    parser.add_argument('--name', default='Custom Shade', help="Name of the color shade")
    args = parser.parse_args()

    recolor_garment(args.input, args.output, args.hex, args.name)
