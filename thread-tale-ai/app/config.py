import os
from pathlib import Path
from pydantic import BaseModel
import torch

BASE_DIR = Path(__file__).resolve().parent.parent

class Settings(BaseModel):
    PROJECT_NAME: str = "Thread & Tale Fashion AI Engine"
    VERSION: str = "2.0.0"
    API_PREFIX: str = "/api/ai"
    HOST: str = os.getenv("TT_AI_HOST", "127.0.0.1")
    PORT: int = int(os.getenv("TT_AI_PORT", "8001"))
    
    BASE_DIR: Path = BASE_DIR
    UPLOAD_DIR: Path = BASE_DIR / "uploads"
    OUTPUT_DIR: Path = BASE_DIR / "outputs"
    CACHE_DIR: Path = BASE_DIR / "cache"
    MODEL_DIR: Path = BASE_DIR / "models"
    
    MODEL_NAME: str = "mattmdjaga/segformer_b2_clothes"
    DEVICE: str = "cuda" if torch.cuda.is_available() else "cpu"
    DEVICE_NAME: str = torch.cuda.get_device_name(0) if torch.cuda.is_available() else "CPU"
    
    MAX_IMAGE_DIM: int = 2500
    DEFAULT_OUTPUT_FORMAT: str = "webp"
    QUALITY_THRESHOLD: float = 0.85

settings = Settings()

os.makedirs(settings.UPLOAD_DIR, exist_ok=True)
os.makedirs(settings.OUTPUT_DIR, exist_ok=True)
os.makedirs(settings.CACHE_DIR, exist_ok=True)
os.makedirs(settings.MODEL_DIR, exist_ok=True)

