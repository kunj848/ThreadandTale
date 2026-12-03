# Thread & Tale — Security Test Report (`SECURITY_TEST_REPORT.md`)

**Test Execution Date:** December 2, 2026  
**Test Environment:** Local XAMPP PHP 8.x (`C:\xampp\htdocs\s_website\`) — Non-Production Controlled Staging Harness (`25/25` automated assertions executed via `php.exe`).

> Zero destructive mutations were executed against live MongoDB Atlas collections or existing customer/order records.

---

## 1. Security Test Matrix

| # | Test Name | Expected Result | Actual Result | Pass / Fail | Remaining Vulnerability | Recommended Correction |
|---|---|---|---|---|---|---|
| **T-01** | XSS Attack Simulation (`e()`, `theme-luxury.js`, `main.js`) | HTML script characters escaped (`&lt;script&gt;...`) | `e('<script>alert("xss")</script>')` returned `&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;`; JS toast/search DOM uses `textContent` / `escHtml()` | **PASS** | Legacy inline event handlers (`onclick`) remain where existing UI triggers JS | Migrate remaining inline `onclick` to delegated listeners incrementally without altering UI |
| **T-02** | CSRF Attack Simulation (`client/api/wishlist.php`, `admin/product-delete.php`) | Mutating POST without valid `csrf_token` / `X-CSRF-Token` rejected with HTTP `403` | Wishlist POST with active user session & missing CSRF returned `{"success":false,"error":"Security Error: Invalid or expired CSRF token..."}` | **PASS** | — | Keep `tt_verify_csrf()` enforced on all browser POST/PUT/PATCH/DELETE handlers |
| **T-03** | NoSQL Operator Injection Testing (`tt_sanitize_input()`) | `$where`, `$ne`, `$gt`, and null bytes stripped cleanly | Input `{'email':{'$ne':''},'$where':'...'}` sanitized to `{"email":[],"nested":{"name":"Silk"}}` | **PASS** | — | — |
| **T-04** | Login Brute-Force & Backdoor Password Testing (`AuthService`, `UserAuthService`) | Hardcoded `'Admin@123456'` / `'admin123'` rejected; rate limiter tracks attempts | Hardcoded fallback removed in `services/AuthService.php`; persistent file bucket recorded `attempts=2` across requests | **PASS** | Physical `NetworkJammerService` script in local dev repo | Disable/remove OS network script on shared hosting (Hostinger blocks `exec()` safely) |
| **T-05** | OTP Brute-Force & Static Master OTP Bypass (`OtpService`) | Master code `'202688'` and unauthenticated OTP resend rejected | `OtpService::verifyOtp('202688', null)` failed (`NO_SESSION_OR_EMAIL`); `resendOtp()` blocked without prior password login | **PASS** | Existing legacy value `ADMIN_MASTER_OTP="202688"` remains unused in `.env` | Clear `ADMIN_MASTER_OTP=""` in production Hostinger `.env` |
| **T-06** | Session Fixation & Cookie Account Takeover (`UserAuthService`) | `tt_user_active_email` cookie alone must not authenticate; `session_regenerate_id(true)` runs on login | Setting `$_COOKIE['tt_user_active_email'] = 'victim@gmail.com'` returned `UserAuthService::check() === false` | **PASS** | — | Enforce `cookie_secure=1` automatically over HTTPS (Cloudflare Full Strict) |
| **T-07** | Unauthorized Admin & REST API Access Testing | Unauthenticated requests to admin/mutation APIs return `401 Unauthorized` | `categories/create.php`, `categories/update.php`, `dashboard/stats.php`, `suppliers/index.php`, `ai/ai_suite.php`, `uploads/product-images.php`, `trigger_jammer.php`, `api/send-otp.php` all returned HTTP 401 `Unauthorized` | **PASS** | — | — |
| **T-08** | IDOR & Signed Invoice Access Testing (`api/v1/orders/invoice.php`) | Tampered HMAC token / nonexistent or unowned order rejected (`403`/`404`) | `tt_verify_invoice_token()` accepted valid HMAC and rejected tampered order number; probe returned `Order not found` instead of generating mock invoice | **PASS** | Direct static files under `assets/uploads/invoices/*.pdf` may still be served directly by Apache if filename guessed | Serve all invoices through `api/v1/orders/invoice.php?order_num=...&token=...` and deny direct `/assets/uploads/invoices/*.pdf` in `.htaccess` once email links include `?token=` |
| **T-09** | File Upload & Traversal Security Testing (`SecurityService`, `serve.php`, `ImageStorageService`) | `.php` masquerading as `image/jpeg` blocked; `../../.env` blocked on `serve.php` | `SecurityService::validateFileUpload(['name'=>'shell.php'])` returned `Security Error: Executable file upload is strictly forbidden`; `serve.php` returned `Image not found` | **PASS** | Shared hosting does not include native ClamAV binary by default | Rely on strict finfo + GD `getimagesize` + WebP re-encoding / ImageKit & Cloudinary CDN storage |
| **T-10** | Open Redirect Validation (`tt_validate_redirect_url()`) | External URLs, `//evil.example`, and `javascript:` rejected to fallback | All 3 malicious URLs returned `/fallback`; same-host URL preserved | **PASS** | — | — |
| **T-11** | Password Hashing & Redacted Logging (`tt_hash_password()`, `tt_redact_sensitive_array()`) | Argon2id hashing used; `password`, `otp_code`, `mongodb_uri` masked as `[REDACTED]` | Output hash `$argon2id$v=19...`; log keys redacted to `[REDACTED]` | **PASS** | Legacy rows with pre-existing `raw_temp_pass` in DB clean out lazily on next login | Run one-time Atlas cleanup script (read/update approved maintenance window) or let lazy migration clear on login |
| **T-12** | Turnstile Fail-Closed Validation | Missing Turnstile token rejected when `TURNSTILE_SECRET_KEY` is configured | With `TURNSTILE_SECRET_KEY` set and `token=null`, `UserAuthService::verifyTurnstile(null)` returned `false` | **PASS** | — | Add live Cloudflare Turnstile site/secret keys in production `.env` |
| **T-13** | Checkout Price & Stock Enforcement Inspection (`api/v1/orders/checkout.php`) | Server ignores client-submitted price and validates real catalog price & stock | Source check verified `ProductService::getProductById()` + `$availableStock < $qty` + server-computed subtotal + idempotency key check | **PASS** | End-to-end live MongoDB Atlas order placement skipped in offline CLI sandbox | Run 1 staging checkout order test after deploying to Hostinger with Atlas online |
| **T-14** | Security Headers & CSP Inspection (`config/security.php`, `SecurityService.php`) | Unified strict CSP (`object-src 'none'`, `frame-ancestors 'self'`), `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff` | Both `config/security.php` and `SecurityService::applySecurityHeaders()` call `tt_send_security_headers()`; `crossorigin="anonymous"` added to external CDNs | **PASS** (Headers verified in PHP) | Static SRI `integrity` hashes not hardcoded offline; live HTTPS/HSTS header verified only on live HTTPS origin | Verify headers via `curl -I https://yourdomain.com` after Cloudflare + Hostinger SSL setup |

---

## 2. Verification Summary

- **PHP CLI Syntax Lint (`php -l`)**: `37/37` modified PHP files passed with zero syntax errors.
- **Automated Security Test Harness**: `25/25` security assertions passed (`SUMMARY: 25/25 security tests passed.`).
- **Pending Live Environment Checks (Run on Hostinger Production / Staging URL)**:
  1. Confirm live `https://yourdomain.com` returns `200 OK` over TLS 1.2/1.3 with `Strict-Transport-Security`.
  2. Confirm `https://yourdomain.com/.env` and `https://yourdomain.com/config/mysql.php` return `403 Forbidden`.
  3. Confirm MongoDB Atlas connection succeeds from Hostinger outbound IP after removing `0.0.0.0/0` temporary allowlist.
