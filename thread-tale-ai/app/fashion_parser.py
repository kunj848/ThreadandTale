import numpy as np
import cv2
import torch
from PIL import Image
from typing import Dict, Any, Tuple

from app.model_manager import model_manager
from app.utils.logging import logger

# SegFormer Label Mapping
SEGFORMER_CLASSES = {
    0: "Background",
    1: "Hat",
    2: "Hair",
    3: "Sunglasses",
    4: "Upper-clothes",
    5: "Skirt",
    6: "Pants",
    7: "Dress",
    8: "Belt",
    9: "Left-shoe",
    10: "Right-shoe",
    11: "Face",
    12: "Left-leg",
    13: "Right-leg",
    14: "Left-arm",
    15: "Right-arm",
    16: "Bag",
    17: "Scarf"
}

def parse_human_fashion(bgr: np.ndarray) -> Tuple[np.ndarray, np.ndarray]:
    """
    Runs SegFormer clothes semantic segmentation.
    Returns:
        pred_seg: (H, W) array of class IDs (0-17).
        probabilities: (H, W) confidence of top class.
    """
    processor, model, device = model_manager.get_segformer()
    h, w = bgr.shape[:2]
    
    rgb = cv2.cvtColor(bgr, cv2.COLOR_BGR2RGB)
    pil_img = Image.fromarray(rgb)
    
    inputs = processor(images=pil_img, return_tensors="pt")
    inputs = {k: v.to(device) for k, v in inputs.items()}
    
    with torch.no_grad():
        outputs = model(**inputs)
        logits = outputs.logits
        
    upsampled = torch.nn.functional.interpolate(
        logits,
        size=(h, w),
        mode="bilinear",
        align_corners=False
    )
    
    probs = torch.softmax(upsampled, dim=1).cpu().numpy()[0]
    pred_seg = upsampled.argmax(dim=1).cpu().numpy()[0]
    confidence = np.max(probs, axis=0)
    
    return pred_seg, confidence

def extract_boundary_skin_mask(bgr: np.ndarray, arm_leg_mask: np.ndarray) -> np.ndarray:
    """
    CRITICAL SAFETY IMPLEMENTATION:
    Detects bare human skin ONLY within arm/leg regions and along the garment cuffs/borders.
    NEVER applies skin filtering to the torso/chest core, so brown, tan, beige,
    and olive shirts/kurtis are 100% protected and never carved out!
    """
    ycrcb = cv2.cvtColor(bgr, cv2.COLOR_BGR2YCrCb)
    cr = ycrcb[:, :, 1]
    cb = ycrcb[:, :, 2]
    skin_ycrcb = (cr >= 133) & (cr <= 180) & (cb >= 77) & (cb <= 128)

    hsv = cv2.cvtColor(bgr, cv2.COLOR_BGR2HSV)
    s = hsv[:, :, 1]
    v = hsv[:, :, 2]
    skin_hsv = (s >= 20) & (v >= 60)

    raw_skin = skin_ycrcb & skin_hsv
    # Restrict skin strictly to arm/leg/neck zones
    dilated_arm_leg = cv2.dilate(arm_leg_mask.astype(np.uint8), cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (9, 9))) > 0
    return raw_skin & dilated_arm_leg

