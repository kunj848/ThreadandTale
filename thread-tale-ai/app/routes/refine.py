from fastapi import APIRouter, HTTPException
import os
import cv2

from app.validators import RefineMaskRequest, RefineMaskResponse
from app.mask_refiner import apply_manual_corrections
from app.utils.image_export import export_mask
from app.config import settings

router = APIRouter()

@router.post("/refine-mask", response_model=RefineMaskResponse)
def refine_mask_endpoint(payload: RefineMaskRequest):
    try:
        mask_filename = f"{payload.garment_id}.png"
        mask_path = settings.CACHE_DIR / mask_filename
        if not mask_path.exists():
            # Search for pattern
            candidates = list(settings.CACHE_DIR.glob(f"*{payload.garment_id}*.png"))
            if candidates:
                mask_path = candidates[0]
            else:
                raise FileNotFoundError(f"Mask cache not found for {payload.garment_id}")

        existing_mask = cv2.imread(str(mask_path), cv2.IMREAD_GRAYSCALE)
        if existing_mask is None:
            raise ValueError("Could not read cached mask")

        refined = apply_manual_corrections(existing_mask, payload.strokes)
        new_mask_id, _ = export_mask(refined, filename_prefix=f"refined_{payload.garment_id}")

        return RefineMaskResponse(
            success=True,
            garment_id=payload.garment_id,
            updated_mask_id=new_mask_id,
            message="Mask refined successfully."
        )
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

