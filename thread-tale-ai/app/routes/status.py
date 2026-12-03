from fastapi import APIRouter
from app.model_manager import model_manager
from app.validators import ModelStatusResponse

router = APIRouter()

@router.get("/model-status", response_model=ModelStatusResponse)
def get_model_status():
    status = model_manager.get_system_status()
    return ModelStatusResponse(**status)

