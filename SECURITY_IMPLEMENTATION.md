# Thread & Tale — Phased Security Implementation Plan (`SECURITY_IMPLEMENTATION.md`)

This document tracks the multi-layer security upgrade derived from [SECURITY_AUDIT.md](./SECURITY_AUDIT.md), designed to preserve 100% of existing Client Storefront, Checkout, API, and Admin Panel workflows while hardening every layer.

---

## Implementation Phases & Architectural Controls

### Phase 2 — Frontend Security & HTTP Defense Headers
1. **Shared CSRF Propagation**: Expose `window.TT_CSRF_TOKEN` (meta tag + global JS variable) in `client/includes/header.php` and `admin/includes/topbar.php`; attach `X-CSRF-Token` automatically via safe same-origin `fetch` wrapper in `assets/js/main.js`, `assets/js/theme-luxury.js`, and `assets/js/admin.js` (never sending secrets/tokens to external origins).
2. **XSS & Output Encoding**: Sanitize all dynamic DOM insertions in `assets/js/main.js` and `assets/js/theme-luxury.js` with `escapeHtml()` / `textContent` and audit PHP echo points with `e()`.
3. **Unified Content Security Policy (CSP) & Secure Headers**: Eliminate conflicting/wildcard `http:` CSP in `services/SecurityService.php`; enforce unified strict CSP (`default-src 'self'`, `base-uri 'self'`, `object-src 'none'`, `frame-ancestors 'self'`, `form-action 'self' https://accounts.google.com`, explicit script/style/font/img/connect allowlists), `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, and `Strict-Transport-Security` on HTTPS.
4. **Subresource Integrity (SRI)**: Add verified `integrity` + `crossorigin="anonymous"` hashes for external Font Awesome (`6.4.0`) and Leaflet (`1.9.4`) CDN assets in headers and tracking views.
5. **Safe Redirects**: Implement `tt_validate_redirect_url()` inside `config/app.php` so `redirect()` rejects external hosts and protocol-relative (`//evil.com`) open redirects.

### Phase 3 & Phase 4 — PHP Backend, Session, Auth & OTP Security
1. **Remove Backdoors & Static Bypass**:
   - Delete hardcoded password fallbacks (`Admin@123`, `Admin@123456`, `admin123`) in `services/AuthService.php`.
   - Remove hardcoded `'202688'` default and sessionless bypass in `services/OtpService.php`; verify OTP strictly against hashed OTP challenge tied to `pending_admin_auth` or explicit database record with constant-time `hash_equals` / `password_verify`.
2. **Hashed OTPs & Elimination of Plaintext Password Storage/Emailing**:
   - Store HMAC-SHA256 / `password_hash` OTP digests in `OtpService` and `UserAuthService` instead of plaintext OTP codes.
   - Remove plaintext OTP values from `error_log()` and email Subject lines.
   - Stop writing new plaintext `raw_temp_pass` values on registration/Google OAuth and stop emailing plaintext passwords (`sendCredentialsEmail` sends Client ID + Login Email only, never plaintext password).
   - Remove unauthenticated `tt_user_active_email` cookie takeover in `UserAuthService::check()`, keeping only hashed `tt_user_rm` remember-me token validation + `session_regenerate_id(true)`.
3. **Turnstile Fail-Closed & Account Enumeration Defense**:
   - Require valid Turnstile token whenever `TURNSTILE_SECRET_KEY` is non-empty.
   - Normalize generic error messages where appropriate without breaking inline checkout feedback.
4. **Input & NoSQL Sanitization**:
   - Enhance `tt_sanitize_input()`, add `tt_read_json_body($maxBytes = 1048576)` (1 MB body limit), and harden `MongoDBService` query filter checks against untrusted `$where` / `$regex` DoS / operator injection.

### Phase 5 — Admin Panel Security
1. Ensure all admin routes load `admin/includes/auth_check.php` (`SecurityService::applySecurityHeaders()`, `RBAC::checkAdminAuth()`, `AuthService::requireAdmin()`, `SecurityService::validateSession()` with 30-min idle timeout & UA fingerprint).
2. Fix `admin/orders.php` order deletion: require `RBAC::requirePermission('orders.cancel')` and verify the logged-in admin's actual password via `password_verify` (never hardcoded `'umang'`).
3. Enforce POST-only + mandatory CSRF verification on `admin/product-delete.php` and `admin/product-toggle-featured.php`.
4. Lock `admin/api/deploy_action.php` to authenticated `super_admin`/`admin` sessions + CSRF (no unauthenticated `127.0.0.1` bypass).

### Phase 6 — REST API & Upload Security
1. Add shared `tt_apply_cors()` helper in `config/security.php` enforcing explicit origin allowlist (same host, `APP_URL`, `CORS_ALLOWED_ORIGINS`, localhost dev) — replacing all `Access-Control-Allow-Origin: *` and credentialed origin reflection.
2. Add admin/API authentication (`tt_require_admin_or_api_key()`) with timing-safe `hash_equals` and zero secret leakage in error messages across all administrative REST APIs (`categories/create.php`, `categories/update.php`, `products/index.php` POST/PUT, `suppliers/index.php`, `uploads/product-images.php`, `ai/ai_suite.php`, `dashboard/stats.php`, `notify-low-stock.php`, `trigger_jammer.php`, `customers/index.php`, `auth/explorer.php`).
3. Add `tt_rate_limit()` on auth/OTP/checkout/upload/contact APIs and enforce strict 1 MB JSON body limit (`tt_read_json_body()`).
4. Harden `ImageStorageService` (strict extension + `finfo` MIME + GD `getimagesize` + dimension cap + `0755` dir + randomized filename) and `api/v1/images/serve.php` (raster MIME allowlist + `nosniff`).

### Phase 7–13 — E-Commerce, MongoDB Atlas, Cloudflare & Monitoring
1. **Checkout Pricing & Stock Integrity (`api/v1/orders/checkout.php`)**: Recompute item prices strictly from MongoDB/ProductService catalog (`sale_price` if active, else `price`), verify stock sufficiency before order creation, enforce checkout rate limiting and idempotency lock (`checkout_idempotency_key` / 15-second double-submit window).
2. **Invoice IDOR Protection (`api/v1/orders/invoice.php`)**: Enforce `$orderNum` format `^[A-Za-z0-9\-]{4,40}$`, require authenticated order owner (`user_email` / `customer_uid`), authenticated admin session, or valid short-lived HMAC `?token=` signature generated during checkout/orders rendering; disallow mock invoice generation on nonexistent orders.
3. **Apache `.htaccess` Protection**: Block direct HTTP access to `config/`, `database/`, `repositories/`, `services/`, `includes/`, `monitoring/`, `*.bak`, `*.sql`, `*.md`, `*.log`, and dev helper scripts (`verify_*.php`, `update_*.php`, `tool.js`).
4. **Security Monitoring Upgrade**: Log security events (`login_failed`, `login_success`, `otp_failed`, `unauthorized_api`, `malicious_upload`, `rate_limit`, `privilege_escalation`) cleanly without passwords/OTPs/session IDs/URIs, and surface summary insights in `admin/audit-logs.php` / `admin/database-monitoring.php`.
5. **Cloudflare, MongoDB Atlas & Hostinger Guides + Security Test Report**: Produce verified documentation (`CLOUDFLARE_SETUP.md`, `MONGODB_SECURITY.md`, `HOSTINGER_DEPLOYMENT.md`, `SECURITY_TEST_REPORT.md`, `SECURITY_CHANGELOG.md`).
