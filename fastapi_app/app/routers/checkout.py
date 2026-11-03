import uuid
from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from app.core.database import get_db
from app.models.entities import Order, Product
from app.schemas.dtos import CODCheckout, ResponseBase

router = APIRouter(prefix="/checkout", tags=["Checkout & Orders"])

@router.post("/cod", response_model=ResponseBase)
def place_cod_order(order_data: CODCheckout, db: Session = Depends(get_db)):
    if not order_data.items:
        raise HTTPException(status_code=400, detail="Cart items cannot be empty")

    order_num = f"TT-{uuid.uuid4().hex[:8].upper()}"
    subtotal = 0.0

    for item in order_data.items:
        p_id = item.get("product_id") or item.get("id")
        qty = int(item.get("quantity") or 1)
        prod = db.query(Product).filter(Product.id == p_id).first()
        if prod:
            subtotal += (prod.price * qty)
            # Deduct inventory safely
            if prod.stock_quantity >= qty:
                prod.stock_quantity -= qty

    shipping = 0.0 if subtotal >= 999.0 else 99.0
    total = subtotal + shipping

    new_order = Order(
        order_number=order_num,
        customer_name=order_data.customer_name,
        customer_email=order_data.customer_email,
        customer_phone=order_data.customer_phone,
        shipping_address=order_data.shipping_address,
        payment_method="cod",
        payment_status="pending",
        order_status="placed",
        subtotal=subtotal,
        shipping_amount=shipping,
        total_amount=total
    )

    db.add(new_order)
    db.commit()
    db.refresh(new_order)

    return ResponseBase(
        message="Order placed successfully via Cash on Delivery",
        data={
            "order_number": new_order.order_number,
            "total_amount": new_order.total_amount,
            "status": new_order.order_status
        }
    )

