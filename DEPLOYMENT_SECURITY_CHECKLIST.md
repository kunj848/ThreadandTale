# DEPLOYMENT & PRODUCTION SECURITY CHECKLIST: THREAD & TALE

---

## 1. Pre-Flight Verification
- [x] **Secure Cookies**: `session.cookie_httponly = 1`, `session.cookie_samesite = 'Lax'`, and dynamic `session.cookie_secure = 1`.
- [x] **Headers**: Content Security Policy (CSP), Strict-Transport-Security (HSTS), X-Frame-Options (SAMEORIGIN), X-Content-Type-Options (nosniff).
- [x] **CSRF Protection**: Tokens verified on state-changing requests.
- [x] **Rate Limiting**: Enabled on login, OTP, and checkout endpoints.
- [x] **NoSQL Injection Guard**: Global stripping of `$` query operators.
- [x] **Password Storage**: Argon2id primary with bcrypt fallback.
- [x] **RBAC Matrix**: Enforced on admin controllers via `config/rbac.php`.
- [x] **Error Output**: `display_errors = 0` and `log_errors = 1` in production.

---

## 2. Environment Variables (.env)
Never commit secrets or live API keys to version control. Maintain `.env.example` as a template and provide live keys through the host's secret manager (e.g., Render Environment Variables dashboard).

