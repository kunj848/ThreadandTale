# SECURITY ARCHITECTURE: THREAD & TALE

**Version:** 2.0 Production  
**Scope:** Client-Side & Admin E-Commerce Security Architecture

---

## 1. High-Level Defense Architecture

```
[ Incoming HTTP/S Request ]
            │
            ▼
[ Network Perimeter (HTTPS / TLS 1.3, DDoS / Cloudflare Shield) ]
            │
            ▼
[ Security Kernel: config/security.php ]
  ├── Strict Cookie Defense (HttpOnly, SameSite=Lax, Secure over HTTPS)
  ├── Security Headers (CSP, HSTS, X-Frame-Options, X-Content-Type-Options)
  ├── Global Rate Limiting Engine (tt_rate_limit)
  └── NoSQL & Parameter Input Sanitizer (tt_sanitize_input)
            │
            ▼
[ Session Integrity & Fixation Defense ]
  ├── 120-minute idle session destruction
  └── 30-minute automatic session ID regeneration (session_regenerate_id)
            │
            ▼
[ Authorization & Access Control Gate ]
  ├── Client: UserAuthService (Argon2id, OTP TTL, Account Lockout)
  └── Admin: config/rbac.php (Role Permissions: super_admin, admin, etc.)
            │
            ▼
[ Authoritative Business Layer ]
  ├── Server-Side Cart Recalculation (Prices loaded directly from DB)
  ├── Webhook HMAC-SHA256 Signature Verification (Razorpay / Cashfree)
  └── Immutable JSON Security Audit Logs (storage/logs/)
```

---

## 2. Authentication & Credential Storage
- **Password Hashing**: `PASSWORD_ARGON2ID` (primary) with `PASSWORD_BCRYPT` (cost 12) fallback. Plaintext passwords are never accepted or stored.
- **OTP Security**: 6-digit numeric OTPs generated with `random_int(100000, 999999)`, stored strictly as cryptographic SHA-256 hashes with salt, 5-minute strict TTL, and maximum 3 retry attempts.

---

## 3. Threat Mitigation Matrix

| Threat (OWASP Top 10) | Mitigation Strategy Implemented |
| :--- | :--- |
| **A01: Broken Access Control** | Central RBAC (`config/rbac.php`) gating pages and APIs; IDOR checks on orders and profiles. |
| **A02: Cryptographic Failures** | Argon2id password hashing, forced TLS, sensitive parameter redaction in logs. |
| **A03: Injection (NoSQL / SQL)** | PDO prepared queries with bound parameters; recursive sanitization stripping `$` operators. |
| **A04: Insecure Design** | Server-calculated checkout totals; order states gated by verified gateway webhooks. |
| **A05: Security Misconfiguration** | Central security headers, debug disabled in production, secure session cookies. |
| **A07: Identification & Auth** | Rate limiting, brute-force lockout, session regeneration on privilege escalation. |
| **A08: Software & Data Integrity** | Webhook HMAC-SHA256 cryptographic signature validation on raw payloads. |

