# SECURITY CONFIGURATION GUIDE: THREAD & TALE

This guide outlines setup instructions for maintaining production security standards.

---

## 1. Environment Secrets Setup
Copy the template to your production configuration:
```bash
cp .env.example .env
```
Ensure the following variables are configured with high-entropy random keys:
- `APP_KEY`: 32-character encryption key (`php -r "echo base64_encode(random_bytes(32));"`).
- `MONGODB_URI`: Secured MongoDB Atlas SRV URI with TLS forced.
- `RAZORPAY_WEBHOOK_SECRET` / `CASHFREE_SECRET_KEY`: Secret string supplied by the payment gateway dashboard.

---

## 2. Server & PHP Configuration (`php.ini`)
In production environments, ensure these directives are configured:
```ini
display_errors = Off
display_startup_errors = Off
log_errors = On
error_log = /path/to/php-error.log
session.cookie_httponly = 1
session.cookie_samesite = "Lax"
session.use_strict_mode = 1
session.use_only_cookies = 1
```

---

## 3. Directory Permissions
- `storage/logs/`: Ensure write permissions for the web server user (`chmod 0755` or `0775`).
- `.env`: Restrict read access to web server process only (`chmod 0600`).
- Prevent direct HTTP access to `.env` and `storage/` via web server configuration or root `.htaccess`:
  ```apache
  <Files ".env*">
      Require all denied
  </Files>
  <Directory "storage">
      Require all denied
  </Directory>
  ```

