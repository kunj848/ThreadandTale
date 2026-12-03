from fastapi import APIRouter, HTTPException

from app.validators import (
    RecolorGarmentRequest, RecolorGarmentResponse,
    RecolorMultipleRequest, RecolorMultipleResponse
)
from app.recolor_pipeline import run_single_garment_recolor, run_multi_garment_recolor
from app.utils.logging import logger

router = APIRouter()

@router.post("/recolor-garment", response_model=RecolorGarmentResponse)
def recolor_garment_endpoint(payload: RecolorGarmentRequest):
    try:
        res = run_single_garment_recolor(
            image_input=payload.image,
            target_hex=payload.target_hex,
            garment_id=payload.garment_id,
            color_name=payload.color_name or "Custom Color",
            output_format=payload.output_format or "webp"
        )
        return RecolorGarmentResponse(**res)
    except Exception as e:
        logger.error(f"Single recolor failed: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@router.post("/recolor-multiple", response_model=RecolorMultipleResponse)
def recolor_multiple_endpoint(payload: RecolorMultipleRequest):
    try:
        transformations = [t.dict() for t in payload.transformations]
        res = run_multi_garment_recolor(
            image_input=payload.image,
            transformations=transformations,
            output_format=payload.output_format or "webp"
        )
        return RecolorMultipleResponse(**res)
    except Exception as e:
        logger.error(f"Multi-garment recolor failed: {e}")
        raise HTTPException(status_code=500, detail=str(e))

