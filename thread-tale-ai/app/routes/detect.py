import time
import os
from fastapi import APIRouter, HTTPException

from app.validators import DetectGarmentsRequest, DetectGarmentsResponse
from app.utils.image_loader import load_image
from app.detector import detect_garments_pipeline
from app.utils.logging import logger

router = APIRouter()

@router.post("/detect-garments", response_model=DetectGarmentsResponse)
def detect_garments_endpoint(payload: DetectGarmentsRequest):
    t0 = time.time()
    try:
        bgr, alpha, path = load_image(payload.image)
        img_name = os.path.splitext(os.path.basename(path))[0]
        h, w = bgr.shape[:2]

        instances, _ = detect_garments_pipeline(bgr, alpha, image_id=img_name)
        duration = round(time.time() - t0, 3)

        return DetectGarmentsResponse(
            success=True,
            image_id=img_name,
            image_width=w,
            image_height=h,
            instances_count=len(instances),
            garments=instances,
            processing_time_sec=duration
        )
    except Exception as e:
        logger.error(f"Garment detection failed: {e}")
        raise HTTPException(status_code=500, detail=str(e))

