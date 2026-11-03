# Thread & Tale - FastAPI REST Backend

Fully integrated, high-performance REST API backend built with **FastAPI** for **Thread & Tale Haute Couture**, working seamlessly alongside the existing PHP frontend and database without any UI disruption.

## Architecture & Features

- **Framework**: FastAPI (Python 3.12+ / 3.14 compatible)
- **Database**: Direct connection to existing store database (MySQL / SQLite) via SQLAlchemy ORM
- **Security**:
  - Argon2id / Bcrypt password hashing
  - JWT Access Tokens (HS256) with configurable TTL
  - CORS security middleware for trusted web origins
  - Parameterized ORM queries preventing SQL injection
  - Strict Pydantic input validation
- **Documentation**: Interactive Swagger UI (`/docs`) and ReDoc (`/redoc`)

## Project Structure

```text
fastapi_app/
├── app/
│   ├── main.py              # Application entrypoint & middleware
│   ├── core/
│   │   ├── config.py        # Environment settings
│   │   ├── database.py      # SQLAlchemy engine & session factory
│   │   └── security.py      # JWT encoding/decoding & password hashing
│   ├── models/
│   │   └── entities.py      # SQLAlchemy models mirroring existing database
│   ├── schemas/
│   │   └── dtos.py          # Pydantic schemas for request/response validation
│   └── routers/
│       ├── auth.py          # /api/v1/auth (Register, Login, Me)
│       ├── catalog.py       # /api/v1/products, /api/v1/categories
│       └── checkout.py      # /api/v1/checkout/cod
├── requirements.txt
├── .env.example
└── README.md
```

## Quick Start (Local Development)

### 1. Install Dependencies
```powershell
cd fastapi_app
pip install -r requirements.txt
```

### 2. Configure Environment
Copy `.env.example` to `.env` and verify database settings:
```powershell
copy .env.example .env
```

### 3. Run FastAPI with Uvicorn
```powershell
uvicorn app.main:app --host 127.0.0.1 --port 8000 --reload
```

Interactive API documentation will be instantly available at:
- Swagger Docs: `http://127.0.0.1:8000/docs`
- ReDoc: `http://127.0.0.1:8000/redoc`
- OpenAPI JSON: `http://127.0.0.1:8000/openapi.json`

