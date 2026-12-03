# Thread & Tale — Hostinger Shared Hosting Deployment Guide (`HOSTINGER_DEPLOYMENT.md`)

Complete deployment guide assuming **Hostinger hPanel File Manager / Git integration only** (no SSH/root access required).

---

## 1. Pre-Deployment Verification Checklist (Hostinger hPanel)

1. **PHP Version**: Set **PHP 8.1 or 8.2** in Hostinger **hPanel → Advanced → PHP Configuration**.
2. **Required PHP Extensions** (verify checked in **PHP Extensions**):
   - `mongodb` (required for `MongoDB\Driver\Manager` to connect to MongoDB Atlas)
   - `pdo_mysql` & `mysqli` (required for secondary `threadtale` MySQL mirror)
   - `pdo_sqlite` (local fallback resilience)
   - `curl`, `openssl`, `gd`, `mbstring`, `json`, `fileinfo`
3. **Composer Dependencies**:
   - Check `composer.json` / `vendor/` status locally (`composer install --no-dev --optimize-autoloader`). Since Shared Hosting may not provide shell Composer access, upload the verified `vendor/` folder directly inside your deployment archive if used.

---

## 2. Public / Private Directory Structure & Upload Rules

On Hostinger Shared Hosting, your web domain root is `domains/yourdomain.com/public_html/`.
1. Package project cleanly **excluding** local/dev/sensitive folders:
   - **Upload**: `admin/`, `api/`, `assets/`, `client/`, `config/`, `database/`, `includes/`, `repositories/`, `services/`, `storage/`, `vendor/` (if present), `.htaccess`, `health.php`, `index.php` (if present).
   - **Do NOT Upload**: `.git/`, `node_modules/`, `backups/`, `desktop-app/`, `tests/`, `*.bak`, local `.env` (create `.env` directly on server), `verify_all.php`, `update_*.php`, `tool.js`.
2. **Protected Subdirectories**: Updated `.htaccess` blocks direct browser access to `.env*`, `.git`, `config/`, `database/`, `repositories/`, `services/`, `includes/`, `monitoring/`, `storage/`, `ai_services/`, `*.bak`, `*.sql`, `*.log`, `*.md`.

---

## 3. Environment Configuration (`.env`) on Hostinger

In **hPanel → Files → File Manager**, open `public_html/`, create `.env` based on [PRODUCTION_ENV_TEMPLATE.md](./PRODUCTION_ENV_TEMPLATE.md), and configure:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://yourdomain.com`
- `MONGODB_URI=...` *(use rotated least-privilege Atlas user)*
- `MONGODB_DATABASE=threadandteals`
- `MYSQL_SYNC_ENABLED=true`
- `MYSQL_HOST=localhost`, `MYSQL_DATABASE=<hostinger_db_name>`, `MYSQL_USERNAME=<hostinger_db_user>`, `MYSQL_PASSWORD=<hostinger_db_pass>`
- `CSRF_SECRET=<generate strong 64-char random hex>`
- `API_KEY=<generate strong random API key>`
- `API_AUTH_REQUIRED=true`
- `ADMIN_MASTER_OTP=""` *(leave blank; master bypass is disabled in code)*
- `TURNSTILE_SITE_KEY=...` and `TURNSTILE_SECRET_KEY=...`
- `CORS_ALLOWED_ORIGINS=https://yourdomain.com,https://www.yourdomain.com`

---

## 4. Secure File Permissions (Hostinger File Manager)

Set permissions via **File Manager → Permissions**:
- `.env` and `.env.production`: **`0600`** or **`0640`** (never `0644` or `0777`)
- PHP files (`*.php`): **`0644`**
- Standard directories (`admin/`, `client/`, `api/`, `config/`, `services/`): **`0755`**
- Writable directories (`assets/uploads/`, `assets/uploads/invoices/`, `storage/`, `storage/logs/`, `storage/mail_queue/`): **`0755`**

---

## 5. Secondary MySQL (`threadtale`) Import via phpMyAdmin (No SSH Needed)

1. In **Hostinger hPanel → Databases → Management**, create a MySQL database + user (copy DB name, username, password into `.env`).
2. Open **phpMyAdmin** for that database → **Import** → select `database/migrations/001_create_thread_tale_mysql.sql` *(remove `CREATE DATABASE` / `USE` lines if Hostinger phpMyAdmin restricts DB creation and import directly into your selected Hostinger database)*.
3. Trigger/verify initial parity and monitor via `https://yourdomain.com/admin/database-monitoring.php` after signing in.

---

## 6. HTTPS, Cloudflare DNS & MongoDB Atlas Verification

1. Enable **Hostinger Free SSL (Let's Encrypt)** or install **Cloudflare Origin CA Certificate** in hPanel SSL settings.
2. Follow [CLOUDFLARE_SETUP.md](./CLOUDFLARE_SETUP.md) for proxied DNS, `Full (strict)` SSL/TLS, WAF rules, and cache bypass rules.
3. Follow [MONGODB_SECURITY.md](./MONGODB_SECURITY.md) to verify Atlas connectivity from Hostinger before tightening the Atlas IP Access List.

---

## 7. Backup, Rollback & Post-Deployment Verification

### Backup & Rollback
- Before replacing files on Hostinger, select existing `public_html/` contents in File Manager → **Archive** as `backup_YYYYMMDD.zip` (move outside `public_html/` into your home folder `/home/<user>/backups/`).
- Roll back instantly by extracting that backup archive + restoring MySQL/MongoDB snapshots if needed.

### Production Smoke Verification
- [ ] `https://yourdomain.com/` loads cleanly over HTTPS with CSP & security headers (`curl -I` / DevTools Network tab).
- [ ] `https://yourdomain.com/.env` and `/config/mysql.php` and `/database/migrations/001_create_thread_tale_mysql.sql` return **403 Forbidden**.
- [ ] Client login, registration, Google OAuth, wishlist, cart, Email OTP checkout, and `My Orders` invoice download work smoothly.
- [ ] Admin login (`/admin/login.php`) + 2FA Email OTP + Dashboard + Database Monitor (`/admin/database-monitoring.php`) operate normally.
