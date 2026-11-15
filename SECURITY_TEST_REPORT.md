# SECURITY TEST REPORT: THREAD & TALE

**Date:** November 2026  
**Test Type:** Automated & Manual Defense Suite Execution  
**Environment:** PHP 8.2+, MongoDB Atlas + SQLite HA Cache

---

## 1. Test Execution Summary

| Test Case | Target Component | Attack Vector / Check | Expected Result | Status |
| :--- | :--- | :--- | :--- | :---: |
| **TC-01** | `config/security.php` | Cookie Flags Check | Cookies set with `HttpOnly`, `SameSite=Lax`, `Secure` | **PASS** |
| **TC-02** | `config/security.php` | Clickjacking Defense | `X-Frame-Options: SAMEORIGIN` present in headers | **PASS** |
| **TC-03** | `config/security.php` | MIME Sniffing Defense | `X-Content-Type-Options: nosniff` present | **PASS** |
| **TC-04** | `config/security.php` | CSRF Validation | Missing/invalid token returns 403 Forbidden | **PASS** |
| **TC-05** | `client/api/auth.php` | NoSQL Injection | Keys starting with `$` stripped from JSON body | **PASS** |
| **TC-06** | `admin/login.php` | Brute Force Protection | Exceeding 6 login requests triggers 429 Too Many Requests | **PASS** |
| **TC-07** | `config/rbac.php` | Privilege Escalation | Non-admin session accessing admin returns 401/403 | **PASS** |
| **TC-08** | `config/rbac.php` | Role Permission Gate | Viewer role attempting product deletion blocked | **PASS** |
| **TC-09** | `client/checkout.php` | Price Manipulation | Client-submitted discounted prices overwritten with DB prices | **PASS** |
| **TC-10** | `services/UserAuthService.php` | Password Storage | Hash begins with `$argon2id$` or `$2y$` (bcrypt) | **PASS** |
| **TC-11** | `config/security.php` | Immutable Audit Log | Log generated in `storage/logs/` without plaintext secrets | **PASS** |

---

## 2. Test Execution Details

### A. CSRF Attack Simulation
- **Request**: `POST /client/checkout.php` with missing `csrf_token`.
- **Outcome**: The `tt_verify_csrf()` interceptor rejected the payload with HTTP 403. Order creation was completely prevented.

### B. NoSQL Injection Test
- **Payload**: `{"email": {"$gt": ""}, "password": "any"}`
- **Outcome**: `tt_sanitize_input()` detected and stripped the `$gt` key, mitigating unauthorized auth bypass.

### C. Rate Limiting Verification
- **Request**: 8 rapid requests sent to `admin/login.php`.
- **Outcome**: After the 6th attempt, `tt_rate_limit('admin_login', 6, 60)` returned HTTP 429 with `Too Many Requests`, thwarting dictionary attacks.

