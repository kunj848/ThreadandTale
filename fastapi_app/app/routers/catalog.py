from typing import List, Optional
from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.orm import Session
from app.core.database import get_db
from app.models.entities import Product, Category
from app.schemas.dtos import ProductOut, CategoryOut, ResponseBase

router = APIRouter(tags=["Catalog"])

@router.get("/products", response_model=ResponseBase)
def get_products(
    category_id: Optional[int] = None,
    limit: int = Query(20, ge=1, le=100),
    db: Session = Depends(get_db)
):
    query = db.query(Product)
    if category_id:
        query = query.filter(Product.category_id == category_id)
    items = query.limit(limit).all()

    return ResponseBase(
        message="Products fetched successfully",
        data=[ProductOut.from_orm(p) for p in items]
    )

@router.get("/products/{product_id}", response_model=ResponseBase)
def get_product_by_id(product_id: int, db: Session = Depends(get_db)):
    prod = db.query(Product).filter(Product.id == product_id).first()
    if not prod:
        raise HTTPException(status_code=404, detail="Product not found")
    return ResponseBase(data=ProductOut.from_orm(prod))

@router.get("/products/slug/{slug}", response_model=ResponseBase)
def get_product_by_slug(slug: str, db: Session = Depends(get_db)):
    prod = db.query(Product).filter(Product.slug == slug).first()
    if not prod:
        raise HTTPException(status_code=404, detail="Product not found")
    return ResponseBase(data=ProductOut.from_orm(prod))

@router.get("/categories", response_model=ResponseBase)
def get_categories(db: Session = Depends(get_db)):
    cats = db.query(Category).all()
    return ResponseBase(
        message="Categories fetched successfully",
        data=[CategoryOut.from_orm(c) for c in cats]
    )

