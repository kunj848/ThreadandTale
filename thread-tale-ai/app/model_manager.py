import os
import psutil
import torch
from typing import Dict, Any, Tuple
from transformers import SegformerImageProcessor, AutoModelForSemanticSegmentation

from app.config import settings
from app.utils.logging import logger

class ModelManager:
    _instance = None
    _processor = None
    _model = None
    _device = None

    def __new__(cls):
        if cls._instance is None:
            cls._instance = super(ModelManager, cls).__new__(cls)
            cls._instance._initialize()
        return cls._instance

    def _initialize(self):
        self._device = torch.device(settings.DEVICE)
        logger.info(f"Initializing ModelManager on device: {self._device} ({settings.DEVICE_NAME})")
        self._load_segformer()

    def _load_segformer(self):
        try:
            logger.info(f"Loading SegFormer model: {settings.MODEL_NAME}...")
            self._processor = SegformerImageProcessor.from_pretrained(settings.MODEL_NAME)
            self._model = AutoModelForSemanticSegmentation.from_pretrained(settings.MODEL_NAME)
            self._model.to(self._device)
            self._model.eval()
            logger.info(f"SegFormer loaded successfully on {self._device}")
        except Exception as e:
            logger.error(f"Failed to load SegFormer on {self._device}, falling back to CPU: {e}")
            try:
                self._device = torch.device("cpu")
                self._processor = SegformerImageProcessor.from_pretrained(settings.MODEL_NAME)
                self._model = AutoModelForSemanticSegmentation.from_pretrained(settings.MODEL_NAME)
                self._model.to(self._device)
                self._model.eval()
                logger.info("SegFormer loaded successfully on CPU fallback.")
            except Exception as e2:
                logger.critical(f"Fatal error loading SegFormer: {e2}")
                self._processor = None
                self._model = None

    def get_segformer(self) -> Tuple[Any, Any, torch.device]:
        if self._model is None or self._processor is None:
            self._load_segformer()
        return self._processor, self._model, self._device

    def get_system_status(self) -> Dict[str, Any]:
        cuda_avail = torch.cuda.is_available()
        status = {
            "service": settings.PROJECT_NAME,
            "version": settings.VERSION,
            "device": settings.DEVICE,
            "device_name": settings.DEVICE_NAME,
            "cuda_available": cuda_avail,
            "cpu_cores": psutil.cpu_count(logical=True),
            "ram_total_gb": round(psutil.virtual_memory().total / (1024 ** 3), 2),
            "ram_available_gb": round(psutil.virtual_memory().available / (1024 ** 3), 2),
            "models_loaded": {
                "segformer_b2_clothes": self._model is not None
            }
        }
        if cuda_avail:
            try:
                total_vram = torch.cuda.get_device_properties(0).total_memory / (1024 ** 3)
                allocated_vram = torch.cuda.memory_allocated(0) / (1024 ** 3)
                status["vram_total_gb"] = round(total_vram, 2)
                status["vram_allocated_gb"] = round(allocated_vram, 2)
            except Exception:
                pass
        return status

model_manager = ModelManager()

