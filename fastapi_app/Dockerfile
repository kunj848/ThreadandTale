# ==============================================================================
# Thread & Tale - Python FastAPI Backend Dockerfile for Render
# ==============================================================================
FROM python:3.11-slim

WORKDIR /app

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Install python dependencies
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Copy FastAPI codebase
COPY . .

# Render exposes PORT dynamically via environment variable
ENV PORT=10000
EXPOSE 10000

# Start Uvicorn Server binding to 0.0.0.0 and $PORT
CMD uvicorn app.main:app --host 0.0.0.0 --port ${PORT:-10000}

