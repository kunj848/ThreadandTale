# Thread & Tale — Cloudflare Firewall & Security Configuration (`CLOUDFLARE_SETUP.md`)

This guide documents exact Cloudflare dashboard settings compatible with **Hostinger Shared Hosting** and Thread & Tale's PHP + MongoDB Atlas architecture. No aggressive challenges are placed on normal storefront browsing or Googlebot.

---

## 1. DNS Configuration

In **Cloudflare Dashboard → DNS → Records**:
1. Point root `@` (`yourdomain.com`) `A` record to your Hostinger Shared Hosting IPv4 address → **Proxied (Orange Cloud)**.
2. Point `www` (`www.yourdomain.com`) `CNAME` record to `yourdomain.com` → **Proxied (Orange Cloud)**.
3. **Never** proxy raw mail (`mail`, MX, SPF, DKIM, DMARC) records — keep email DNS **DNS Only (Grey Cloud)** so Gmail SMTP & verification deliverability are unaffected.

---

## 2. SSL/TLS Mode & HTTPS Redirection

1. Navigate to **SSL/TLS → Overview**:
   - Set encryption mode to **Full (strict)** **ONLY after verifying** Hostinger has an active valid SSL certificate (or install a free **Cloudflare Origin CA Certificate** via Cloudflare **SSL/TLS → Origin Server → Create Certificate** and upload it in Hostinger hPanel → **SSL → Import SSL**).
2. Navigate to **SSL/TLS → Edge Certificates**:
   - **Always Use HTTPS**: `ON`
   - **Minimum TLS Version**: `TLS 1.2`
   - **Opportunistic Encryption**: `ON`
   - **TLS 1.3**: `ON`
   - **Automatic HTTPS Rewrites**: `ON`
   - **HSTS**: Enable (`max-age=31536000; includeSubDomains`) only after confirming full HTTPS works across all pages and subdomains.

---

## 3. Managed WAF, DDoS & Bot Protection

1. **DDoS**: Always enabled automatically on all Cloudflare plans (keep default high sensitivity only if under active L7 flood).
2. **Security → Bots**:
   - Enable **Bot Fight Mode** (`ON` on Free plan, or **Super Bot Fight Mode** allowing *Verified Bots* like Googlebot on Pro/Business).
3. **Security → WAF → Managed Rules**:
   - Free plan automatically applies **Cloudflare Free Managed Ruleset** (emergency RCE/Log4j/PHP injection signatures).
   - On Pro+ plans, enable **Cloudflare Managed Ruleset** + **OWASP Core Ruleset** in **Log/Block** mode (keep SQLi/XSS/PHP Upload rules `Block`, monitor false positives on admin product HTML descriptions).

---

## 4. Rate Limiting Rules (Custom WAF / Rate Limiting)

Navigate to **Security → WAF → Rate limiting rules**:

| Rule Name | URL Path Match (Expression) | Threshold & Period | Action |
|---|---|---|---|
| **Client Login Brute-Force Shield** | `(http.request.uri.path contains "/client/api/auth.php") and (http.request.method eq "POST")` | `15 requests` per `1 minute` (per IP) | **Block / Managed Challenge** (10 min) |
| **OTP Endpoint Rate Limit** | `(http.request.uri.path in {"/api/send-otp.php" "/api/verify-otp.php" "/api/v1/auth/verify-otp.php" "/api/v1/auth/resend-otp.php" "/api/v1/orders/email-otp.php"})` | `10 requests` per `1 minute` | **Block** |
| **Checkout Abuse Shield** | `(http.request.uri.path eq "/api/v1/orders/checkout.php") and (http.request.method eq "POST")` | `8 requests` per `1 minute` | **Managed Challenge / Block** |
| **Admin Portal & REST API Rate Limit** | `(http.request.uri.path starts_with "/admin") or (http.request.uri.path starts_with "/api/")` | `60 requests` per `1 minute` | **Managed Challenge** |

---

## 5. Admin Panel & Custom WAF Firewall Rules

Navigate to **Security → WAF → Custom rules**:
1. **Block Direct Access to Sensitive Files/Extensions (Defense-in-Depth over `.htaccess`)**:
   - Expression: `(http.request.uri.path matches "(?i)/(\.env|\.git|config|database|repositories|services|storage|vendor)/") or (http.request.uri.path matches "(?i)\.(bak|sql|log|ini|ps1|sh)$")`
   - Action: **Block**
2. **Admin Route Protection** (`/admin/*`):
   - Expression: `(http.request.uri.path starts_with "/admin")`
   - Recommended Action: **Managed Challenge** when `cf.threat_score gt 10`, or **Allow** only your static Office/Home IP / **Cloudflare Zero Trust Access** email OTP policy if desired.
3. **Never Block Search Engines**: Ensure rules do NOT block `cf.client.bot` (`Verified Bot`) on `/client/*` storefront pages (`index.php`, `products.php`, `category.php`, `product-details.php`).

---

## 6. Dynamic Caching Rules (`Bypass Cache` Critical Routes)

Navigate to **Caching → Cache Rules** and create a **Bypass Cache** rule so customer sessions, CSRF tokens, and personal data are NEVER cached at edge CDN nodes:

- **Expression (`Bypass Cache`)**:
  ```text
  (http.request.uri.path starts_with "/admin") or
  (http.request.uri.path starts_with "/api") or
  (http.request.uri.path starts_with "/client/api") or
  (http.request.uri.path in {"/client/login.php" "/client/logout.php" "/client/profile.php" "/client/cart.php" "/client/checkout.php" "/client/orders.php" "/client/track-order.php"}) or
  (http.cookie contains "PHPSESSID")
  ```
- **Cache eligibility**: `Bypass cache`.
- Static CSS/JS/images under `/assets/` remain cacheable (`Respect Origin` / Edge TTL 7 days).

---

## 7. Security Monitoring & Origin IP Exposure Assessment

1. **Monitoring**: Review **Security → Events** weekly for blocked WAF/Rate Limit spikes on `/api/` and `/admin/`.
2. **Origin IP Protection**: Because Hostinger Shared Hosting has a shared server IP (`cPanel/hPanel` outbound IP), avoid exposing raw Hostinger IP in DNS records, email headers where avoidable, or client JS. Enforce `.htaccess` + PHP auth checks regardless of Cloudflare proxy presence so direct-IP hits remain blocked.
