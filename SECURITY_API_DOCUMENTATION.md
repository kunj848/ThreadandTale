# SECURITY API DOCUMENTATION: THREAD & TALE

All API endpoints must conform to strict security headers, CSRF validation on mutating actions, rate limiting, and NoSQL input sanitization.

---

## 1. Authentication Endpoints (`/client/api/auth.php`)

### `GET /client/api/auth.php?action=check_status`
- **Description**: Returns authentication state of the current customer session.
- **Headers Required**: Cookie containing `PHPSESSID`.
- **Response**:
  ```json
  {
    "success": true,
    "is_logged_in": true,
    "user": {
      "id": 1,
      "username": "customer_username",
      "email": "customer@example.com"
    }
  }
  ```

### `POST /client/api/auth.php?action=login`
- **Description**: Authenticates customer with password verification and rate limiting.
- **Rate Limit**: 5 attempts per 15 minutes per IP/Email.
- **Request Body**:
  ```json
  {
    "email": "customer@example.com",
    "password": "StrongPassword123!",
    "csrf_token": "a1b2c3..."
  }
  ```
- **Responses**:
  - `200 OK`: Authenticated, session regenerated.
  - `401 Unauthorized`: Invalid credentials.
  - `429 Too Many Requests`: Account locked temporarily.

### `POST /client/api/auth.php?action=verify_otp`
- **Description**: Verifies 6-digit login or registration OTP.
- **Request Body**:
  ```json
  {
    "otp_code": "123456",
    "csrf_token": "a1b2c3..."
  }
  ```
- **Rules**: Max 3 verification attempts, 5-minute expiry.

---

## 2. Wishlist & Cart APIs

### `POST /client/api/wishlist.php`
- **Description**: Securely adds or removes an item from customer wishlist with server-side sanitized inputs.
- **Authorization**: Customer session required (`UserAuthService::check()`).
- **Request Body**:
  ```json
  {
    "action": "add",
    "product_id": 12,
    "csrf_token": "a1b2c3..."
  }
  ```

---

## 3. Payment Webhook API (`/api/v1/payments/webhook.php`)

### `POST /api/v1/payments/webhook.php`
- **Description**: Gateway webhook handler for Razorpay / Cashfree order payment reconciliation.
- **Headers Required**: `X-Razorpay-Signature: <hmac_hex>`
- **Verification Rule**: Raw request body (`php://input`) validated against `RAZORPAY_WEBHOOK_SECRET`.
- **Responses**:
  - `200 OK`: Signature valid, order status transitioned to `PAID`.
  - `400 Bad Request`: Signature mismatch, security event logged.

