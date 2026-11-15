# PAYMENT & ORDER SECURITY: THREAD & TALE

---

## 1. Zero Trust on Client Payloads
- **Rule**: Client-side prices, discounts, and payment confirmation messages are NEVER trusted.
- **Workflow**:
  1. The client sends product identifiers and quantities.
  2. The server queries authoritative database records to fetch true unit prices.
  3. Server recalculates: `Subtotal + Shipping + Tax - Server-Validated Discount = Payable Amount`.
  4. The gateway order is initialized strictly with the server-calculated amount in currency subunits (e.g. paise for INR).

---

## 2. Webhook Signature Verification
- Inbound gateway webhooks (Razorpay / Cashfree) must present a cryptographic HMAC SHA256 signature in the request headers (`X-Razorpay-Signature`).
- The backend reads the raw request payload (`php://input`) and verifies:
  ```php
  $computed = hash_hmac('sha256', $rawBody, $webhookSecret);
  if (!hash_equals($computed, $receivedSignature)) {
      http_response_code(400);
      die("Invalid Signature");
  }
  ```
- Orders only transition to `PAID` after this cryptographic verification passes.

---

## 3. Idempotency & Anti-Replay
- Every checkout transaction receives a unique `order_token`.
- Webhook processors check if the transaction ID was already settled to prevent double fulfillment or duplicate inventory deductions.

