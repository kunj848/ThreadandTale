from fastapi import APIRouter, Depends, HTTPException, status
from sqlalchemy.orm import Session
from app.core.database import get_db
from app.core.security import get_password_hash, verify_password, create_access_token
from app.models.entities import User
from app.schemas.dtos import UserRegister, UserLogin, ResponseBase

router = APIRouter(prefix="/auth", tags=["Authentication"])

@router.post("/register", response_model=ResponseBase)
def register_user(data: UserRegister, db: Session = Depends(get_db)):
    existing = db.query(User).filter((User.email == data.email) | (User.username == data.username)).first()
    if existing:
        raise HTTPException(status_code=400, detail="Username or email already registered")

    pwd_hash = get_password_hash(data.password)
    new_user = User(
        username=data.username,
        email=data.email,
        password_hash=pwd_hash,
        phone=data.phone,
        is_verified=1
    )
    db.add(new_user)
    db.commit()
    db.refresh(new_user)

    return ResponseBase(
        message="Registration successful",
        data={"user_id": new_user.id, "username": new_user.username, "email": new_user.email}
    )

@router.post("/login", response_model=ResponseBase)
def login_user(data: UserLogin, db: Session = Depends(get_db)):
    user = db.query(User).filter((User.email == data.email) | (User.username == data.email)).first()
    if not user or not verify_password(data.password, user.password_hash):
        raise HTTPException(status_code=401, detail="Invalid email/username or password")

    token = create_access_token(subject=user.id)
    return ResponseBase(
        message="Login successful",
        data={
            "access_token": token,
            "token_type": "bearer",
            "user": {
                "id": user.id,
                "username": user.username,
                "email": user.email
            }
        }
    )

