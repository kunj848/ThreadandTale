from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional

class DetectGarmentsRequest(BaseModel):
    image: str = Field(..., description="Image path, image_id, or base64 data string")

class BoundingBox(BaseModel):
    x: int
    y: int
    width: int
    height: int

class MaskQuality(BaseModel):
    coverage_pct: float
    mean_confidence: float
    is_studio: bool

class GarmentInstance(BaseModel):
    garment_id: str
    category: str
    label: str
    confidence: float
    bounding_box: BoundingBox
    segmentation_mask: str
    mask_quality: MaskQuality
    editable: bool = True

class DetectGarmentsResponse(BaseModel):
    success: bool
    image_id: str
    image_width: int
    image_height: int
    instances_count: int
    garments: List[GarmentInstance]
    processing_time_sec: float

class RecolorGarmentRequest(BaseModel):
    image: str = Field(..., description="Image path, image_id, or base64")
    garment_id: Optional[str] = Field(None, description="Target garment ID or null for primary garment")
    target_hex: str = Field(..., description="Target color in HEX format e.g. #8B5CF6")
    color_name: Optional[str] = Field("Custom Color", description="Display color name")
    output_format: Optional[str] = Field("webp", description="Output format (webp/png/jpg)")

class RecolorGarmentResponse(BaseModel):
    success: bool
    recolored_image_url: str
    recolored_image_path: str
    target_hex: str
    color_name: str
    garment_id: str
    quality_passed: bool
    quality_score: float
    metrics: Dict[str, Any]
    processing_time_sec: float

class RecolorMultipleItem(BaseModel):
    garment_id: str
    target_hex: str
    color_name: Optional[str] = "Variant"

class RecolorMultipleRequest(BaseModel):
    image: str
    transformations: List[RecolorMultipleItem]
    output_format: Optional[str] = "webp"

class RecolorMultipleResponse(BaseModel):
    success: bool
    recolored_image_url: str
    recolored_image_path: str
    transformed_count: int
    quality_passed: bool
    processing_time_sec: float

class RefineMaskRequest(BaseModel):
    image: str
    garment_id: str
    strokes: List[Dict[str, Any]]

class RefineMaskResponse(BaseModel):
    success: bool
    garment_id: str
    updated_mask_id: str
    message: str

class ModelStatusResponse(BaseModel):
    service: str
    version: str
    device: str
    device_name: str
    cuda_available: bool
    cpu_cores: int
    ram_total_gb: float
    ram_available_gb: float
    vram_total_gb: Optional[float] = None
    vram_allocated_gb: Optional[float] = None
    models_loaded: Dict[str, bool]

