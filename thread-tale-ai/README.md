# Thread & Tale - Universal AI Garment Color Transformation Engine

Production-grade, locally deployable Computer Vision microservice for fashion e-commerce.

## Architecture
- **Framework**: FastAPI (Async REST API on port 8001)
- **Deep Learning Model**: SegFormer Fashion Semantic Transformer (`mattmdjaga/segformer_b2_clothes`)
- **Acceleration**: NVIDIA CUDA GPU accelerated (auto-fallback to CPU)
- **Color Engine**: Perceptual CIELAB fabric dyeing with specular, shadow, and fold preservation
- **Categories Supported**:
  - Top wear: Shirts, T-shirts, Tops, Kurtis, Jackets, Blazers
  - Bottom wear: Jeans, Pants, Trousers, Leggings, Palazzo, Shorts, Skirts
  - One-piece: Dresses, Gowns, Jumpsuits
  - Traditional: Sarees, Blouses, Lehengas, Dupattas
  - Studio Apparel: Ghost mannequins, flat-lays, hangers (transparent, white, or black backgrounds)

## API Endpoints
- `POST /api/ai/detect-garments`: Detects fashion garments, returns instances with bounding boxes and mask IDs.
- `POST /api/ai/recolor-garment`: Transforms fabric color using photorealistic CIELAB lightness modulation.
- `POST /api/ai/recolor-multiple`: Transforms multiple garments in a single pass (e.g. Kurti to Red + Leggings to Black).
- `POST /api/ai/refine-mask`: Allows manual brush/erase stroke refinement on masks.
- `GET /api/ai/model-status`: Returns GPU status, VRAM, and model health.

## Windows Local Run
Double click `run_windows.bat` or run:
```bash
cd thread-tale-ai
python -m uvicorn app.main:app --host 127.0.0.1 --port 8001
```

