from typing import Optional, List, Any
from pydantic import BaseModel, EmailStr

class ResponseBase(BaseModel):
    success: bool = True
    message: str = "Operation completed successfully"
    data: Optional[Any] = None

class UserRegister(BaseModel):
    username: str
    email: EmailStr
    password: str
    phone: Optional[str] = None

class UserLogin(BaseModel):
    email: str
    password: str
    remember: Optional[bool] = False

class TokenResponse(BaseModel):
    access_token: str
    token_type: str = "bearer"
    user: dict

class CategoryOut(BaseModel):
    id: int
    name: str
    slug: str

    class Config:
        from_attributes = True

class ProductOut(BaseModel):
    id: int
    name: str
    slug: str
    sku: str
    price: float
    sale_price: Optional[float] = None
    stock_quantity: int
    image_url: Optional[str] = None
    category_id: Optional[int] = None

    class Config:
        from_attributes = True

class CODCheckout(BaseModel):
    customer_name: str
    customer_email: EmailStr
    customer_phone: str
    shipping_address: str
    items: List[dict]

