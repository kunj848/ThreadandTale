import os
from pathlib import Path
from pydantic_settings import BaseSettings

BASE_DIR = Path(__file__).resolve().parent.parent

class Settings(BaseSettings):
    APP_NAME: str = "Thread & Tale REST API"
    API_V1_PREFIX: str = "/api/v1"
    DEBUG: bool = True
    
    SECRET_KEY: str = "thread_and_tale_super_secret_jwt_key_change_in_production_2026"
    ALGORITHM: str = "HS256"
    ACCESS_TOKEN_EXPIRE_MINUTES: int = 60
    REFRESH_TOKEN_EXPIRE_DAYS: int = 30
    
    # Auto-resolve existing database path
    DATABASE_URL: str = os.getenv(
        "DATABASE_URL", 
        f"sqlite:///{BASE_DIR.parent / 'database' / 'store.sqlite'}"
    )
    ALLOWED_ORIGINS: str = "http://localhost,http://localhost:8080,http://127.0.0.1:8080,http://127.0.0.1:8000"

    class Config:
        env_file = ".env"
        extra = "ignore"

settings = Settings()

