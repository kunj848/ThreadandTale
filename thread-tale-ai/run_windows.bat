@echo off
title Thread & Tale AI Garment Color Transformation Engine
echo ========================================================
echo   THREAD & TALE UNIVERSAL AI GARMENT COLOR ENGINE
echo ========================================================
cd /d "%~dp0"

echo [1/3] Checking Python installation...
python --version
if errorlevel 1 (
    echo Error: Python is not installed or not in PATH!
    pause
    exit /b 1
)

echo [2/3] Checking environment dependencies...
python -c "import torch, transformers, fastapi, uvicorn, cv2, PIL, numpy; print('All core libraries verified successfully.')"
if errorlevel 1 (
    echo Installing missing requirements...
    pip install -r requirements.txt
)

echo [3/3] Starting FastAPI Microservice on http://127.0.0.1:8001...
python -m uvicorn app.main:app --host 127.0.0.1 --port 8001 --workers 1
pause

