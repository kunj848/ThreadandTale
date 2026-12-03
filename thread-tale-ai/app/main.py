import os
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.staticfiles import StaticFiles

from app.config import settings
from app.utils.logging import logger
from app.model_manager import model_manager
from app.routes import detect, recolor, refine, status

app = FastAPI(
    title=settings.PROJECT_NAME,
    version=settings.VERSION,
    description="Universal AI Garment Detection, Segmentation & Photorealistic Fabric Color Transformation Engine."
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Mount outputs and uploads as static assets
app.mount("/outputs", StaticFiles(directory=str(settings.OUTPUT_DIR)), name="outputs")
app.mount("/uploads", StaticFiles(directory=str(settings.UPLOAD_DIR)), name="uploads")

# Include Routers
app.include_router(detect.router, prefix=settings.API_PREFIX, tags=["Detection"])
app.include_router(recolor.router, prefix=settings.API_PREFIX, tags=["Recolor"])
app.include_router(refine.router, prefix=settings.API_PREFIX, tags=["Refinement"])
app.include_router(status.router, prefix=settings.API_PREFIX, tags=["System"])

@app.on_event("startup")
def on_startup():
    logger.info(f"=== {settings.PROJECT_NAME} v{settings.VERSION} Starting ===")
    sys_status = model_manager.get_system_status()
    logger.info(f"Execution Device: {sys_status['device']} ({sys_status['device_name']})")
    logger.info(f"CUDA Available: {sys_status['cuda_available']}, CPU Cores: {sys_status['cpu_cores']}, RAM: {sys_status['ram_available_gb']}GB / {sys_status['ram_total_gb']}GB")
    logger.info("FastAPI AI Microservice Ready.")

@app.get("/")
def root():
    return {
        "status": "online",
        "service": settings.PROJECT_NAME,
        "version": settings.VERSION,
        "docs_url": "/docs"
    }

