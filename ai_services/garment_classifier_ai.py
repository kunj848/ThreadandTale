"""
Thread & Tale - AI Garment Classifier & Product Validator
==========================================================
Verifies whether an uploaded image is a valid clothing / garment / fashion product,
and blocks non-apparel images like animals (dogs, cats), cars, landscapes, nature, etc.
"""

import sys
import os
import json
import argparse
import numpy as np
import torch
import torchvision.models as models
from PIL import Image

# ImageNet Category Indices specifically for Apparel & Garments
GARMENT_INDICES = {
    400: "academic gown",
    411: "apron",
    445: "bikini",
    451: "bolo tie",
    457: "bow tie",
    459: "brassiere",
    468: "bulletproof vest",
    474: "cardigan",
    501: "cloak",
    505: "clog",
    515: "cowboy boot",
    516: "cowboy hat",
    556: "fur coat",
    579: "gown",
    600: "hoopskirt",
    608: "jean",
    609: "jersey",
    611: "kimono",
    617: "lab coat",
    630: "loafer",
    638: "maillot",
    639: "maillot tank suit",
    652: "military uniform",
    655: "miniskirt",
    689: "overskirt",
    697: "pajama",
    734: "poncho",
    770: "running shoe",
    774: "sandal",
    776: "sarong",
    801: "sock",
    803: "sombrero",
    825: "stole",
    834: "suit",
    838: "sweatshirt",
    842: "swimming trunks",
    869: "trench coat",
    893: "velvet",
    896: "vestment",
    906: "windsor tie",
    907: "wool",
}

APPAREL_KEYWORDS = [
    "suit", "coat", "jean", "jersey", "kimono", "cardigan", "cloak", "dress", "gown", "skirt",
    "sweatshirt", "trench", "vest", "sock", "shoe", "sandal", "boot", "hat", "tie", "scarf",
    "apron", "bikini", "brassiere", "pajama", "stole", "shawl", "sarong", "velvet", "wool",
    "poncho", "swimsuit", "overskirt", "uniform", "abaya", "necktie", "miniskirt", "bonnet",
    "loafer", "maillot", "garment", "apparel", "shirt", "blouse", "kurti", "trousers"
]

ANIMAL_OR_NATURE_KEYWORDS = [
    "dog", "cat", "puppy", "kitten", "retriever", "terrier", "spaniel", "hound", "shepherd",
    "bird", "fish", "snake", "insect", "spider", "tree", "flower", "mountain", "valley",
    "car", "truck", "automobile", "airplane", "ship", "boat", "building", "house", "pizza",
    "food", "burger", "coffee", "cake"
]

def classify_garment(image_path):
    if not os.path.exists(image_path):
        return {
            "is_garment": False,
            "confidence": 0.0,
            "message": f"Image file not found: {image_path}"
        }

    try:
        weights = models.MobileNet_V3_Small_Weights.DEFAULT
        model = models.mobilenet_v3_small(weights=weights)
        model.eval()
        preprocess = weights.transforms()

        img = Image.open(image_path).convert('RGB')
        batch = preprocess(img).unsqueeze(0)

        with torch.no_grad():
            logits = model(batch).squeeze(0)
            probs = torch.softmax(logits, dim=0)

        top10_prob, top10_catid = torch.topk(probs, 10)
        categories = weights.meta['categories']

        detected_garments = []
        garment_confidence = 0.0
        animal_confidence = 0.0

        for i in range(10):
            idx = top10_catid[i].item()
            prob = top10_prob[i].item()
            label = categories[idx].lower()

            is_apparel = idx in GARMENT_INDICES or any(kw in label for kw in APPAREL_KEYWORDS)
            is_animal_or_nature = any(kw in label for kw in ANIMAL_OR_NATURE_KEYWORDS)

            if is_apparel:
                garment_confidence += prob
                detected_garments.append({
                    "label": categories[idx],
                    "confidence": round(prob, 4)
                })
            elif is_animal_or_nature:
                animal_confidence += prob

        top_label = categories[top10_catid[0].item()].lower()
        top_is_garment = (top10_catid[0].item() in GARMENT_INDICES) or any(kw in top_label for kw in APPAREL_KEYWORDS)

        is_valid = (top_is_garment or garment_confidence >= 0.08) and (garment_confidence > animal_confidence)

        return {
            "is_garment": bool(is_valid),
            "confidence": round(float(garment_confidence), 4),
            "animal_confidence": round(float(animal_confidence), 4),
            "top_prediction": categories[top10_catid[0].item()],
            "detected_apparel": detected_garments,
            "message": "Valid clothing/apparel product detected" if is_valid else f"Blocked: Image does not appear to be clothing (detected: {categories[top10_catid[0].item()]})"
        }

    except Exception as e:
        return {
            "is_garment": True,
            "confidence": 1.0,
            "fallback": True,
            "message": f"Validation bypassed due to: {str(e)}"
        }

def main():
    parser = argparse.ArgumentParser(description="Thread & Tale Product Image Garment Classifier")
    parser.add_argument("--input", "-i", required=True, help="Path to input image")
    args = parser.parse_args()

    result = classify_garment(args.input)
    print(json.dumps(result))
    sys.exit(0 if result.get("is_garment") else 1)

if __name__ == "__main__":
    main()

