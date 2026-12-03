# Thread & Tale — Complete Hosting & Domain Deployment Guide

This guide walks you step by step through deploying your **Thread & Tale** PHP + MongoDB Atlas e-commerce website to your purchased hosting and custom domain.

---

## 1. Prerequisites & Server Requirements

Verify your hosting plan supports:
- **PHP**: `8.1` or higher (recommended `8.2`)
- **Required PHP Extensions**:
  - `curl` (SMTP/API/Google OAuth/MongoDB calls)
  - `openssl` (HTTPS & Gmail TLS/SSL)
  - `gd` (PDF invoice logo & product image thumbnails)
  - `mbstring`, `json`, `fileinfo`
  - `pdo_mysql` (Secondary MySQL synchronized database `threadtale`)
  - `pdo_sqlite` (local fallback resilience)
  - `mongodb` *(if your hosting supports PECL `mongodb`; otherwise confirm your `MongoDBService.php` connection method works on the host)*
- **SSL Certificate**: Free Let's Encrypt SSL (included in cPanel / Hostinger / Plesk)

---

## 2. Connect Your Domain to Hosting (DNS Setup)

1. Log in to your **Domain Registrar** (GoDaddy, Namecheap, Hostinger, Cloudflare, etc.).
2. Open **DNS Management** for your domain (`yourdomain.com`).
3. Either:
   - **Option A (Nameservers)**: Point your domain's Nameservers to your hosting provider's nameservers (e.g., `ns1.yourhost.com`, `ns2.yourhost.com`), **OR**
   - **Option B (A Record)**: Keep registrar DNS and set:
     - `A` record for `@` → Your Hosting Server IPv4 Address
     - `CNAME` record for `www` → `yourdomain.com`
4. Wait 15–60 minutes for DNS propagation, then enable **AutoSSL / Let's Encrypt HTTPS** in your hosting panel and turn on **Force HTTPS Redirect**.

---

## 3. Prepare & Upload Project Files

### What to Upload (`public_html/` or your domain root)
Upload all contents of `C:\xampp\htdocs\s_website\` **EXCEPT** unnecessary local/dev folders:
- Upload:
  - `admin/`
  - `api/`
  - `assets/`
  - `client/`
  - `config/`
  - `database/`
  - `repositories/`
  - `services/`
  - `storage/`
  - `.htaccess`
  - `index.php` (if present in root)
- **Skip / Do NOT upload**:
  - `node_modules/`
  - `desktop-app/`
  - `scratch/`
  - `fastapi_app/` (unless hosting Python separately)
  - Local `backups/`

> **Tip**: Zip the required folders locally on Windows, upload the `.zip` via cPanel **File Manager** → `public_html/`, and click **Extract** (much faster than FTP).

---

## 4. Set Folder Permissions

Ensure the web server can write generated PDFs, uploads, and OTP/mail queue locks:
- `assets/uploads/` → `755` (or `775` if required by host)
- `assets/uploads/invoices/` → `755`
- `storage/` and `storage/mail_queue/` → `755`
- `.env` and `.env.production` → `600` or `640` (never `777`)

---

## 5. Configure `.env` / `.env.production`

In `public_html/`, create or update `.env` (see [PRODUCTION_ENV_TEMPLATE.md](./PRODUCTION_ENV_TEMPLATE.md) for the full variable list). Key updates when moving from `localhost:8080/s_website` to your domain:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

MONGODB_URI="your_mongodb_atlas_srv_uri"
MONGODB_DATABASE=threadandteals

MYSQL_SYNC_ENABLED=true
MYSQL_HOST=localhost
MYSQL_PORT=3306
MYSQL_DATABASE=your_hostinger_mysql_db
MYSQL_USERNAME=your_hostinger_mysql_user
MYSQL_PASSWORD=your_hostinger_mysql_password
MYSQL_CHARSET=utf8mb4

SMTP_HOST=smtp.gmail.com
SMTP_PORT=465
SMTP_SECURE=ssl
SMTP_USER=your_sender_gmail@gmail.com
SMTP_PASS=your_16_char_google_app_password
SMTP_FROM_EMAIL=your_sender_gmail@gmail.com
SMTP_FROM_NAME="Thread & Tale"

CHECKOUT_REQUIRE_EMAIL_OTP=true
```

> **Important**: Because `APP_URL` is changed from `http://localhost:8080/s_website` to `https://yourdomain.com`, product images in Wishlist & Invoice emails will automatically use your live HTTPS domain!

---

## 6. Whitelist Hosting IP in MongoDB Atlas

1. Log in to **MongoDB Atlas** → **Network Access**.
2. Click **Add IP Address**.
3. Add your hosting server's **Dedicated / Outbound IP** (or temporarily `0.0.0.0/0` if you are on shared hosting with rotating outbound IPs).
4. Confirm your database user credentials in `MONGODB_URI` match **Database Access**.

---

## 7. Update Google OAuth (Google Login) for Live Domain

1. Open **Google Cloud Console** → **APIs & Services** → **Credentials**.
2. Edit your **OAuth 2.0 Client ID**.
3. Under **Authorized JavaScript origins**, add:
   - `https://yourdomain.com`
   - `https://www.yourdomain.com`
4. Under **Authorized redirect URIs**, add your live login/callback URLs matching your domain.
5. Save changes (may take 5 minutes to propagate).

---

## 8. Secure Sensitive Files via `.htaccess`

Verify your root `.htaccess` blocks direct browser access to `.env`, `.env.production`, `.git`, and `storage/`:

```apache
<FilesMatch "^\.env">
    Require all denied
</FilesMatch>

Options -Indexes
```

---

## 9. Optional: Real-Time WebSocket Server (`server.js`)

Shared hosting (cPanel/Apache) runs PHP only and does **not** run persistent Node.js ports (`5000`).
- Your storefront and checkout work **100% normally without Node.js** (our unified `TTWebSocket` client gracefully stops retrying after 3 attempts and never blocks loading).
- If you host on a **VPS** or **Render/Railway**, you can run `node server.js` behind a reverse proxy (`wss://yourdomain.com/ws`) for live admin order alerts.

---

## 10. Post-Deployment Verification Checklist

After uploading and configuring `.env`:
- [ ] Visit `https://yourdomain.com/client/index.php` (HTTPS padlock active, Light/Dark Mode toggle works)
- [ ] Visit `https://yourdomain.com/client/product-details.php?slug=men-cloths` (images load, quantity starts empty)
- [ ] Test **Google Login** on `https://yourdomain.com/client/login.php`
- [ ] Test **Wishlist ❤️** add/remove + confirmation email arrives in Gmail
- [ ] Test **Checkout**: Send Email OTP → receive 6-digit OTP in Gmail → Verify → Enter 10-digit mobile + address → Place COD order
- [ ] Confirm **Invoice PDF** downloads cleanly and is emailed to the customer
- [ ] Test **Admin Panel** (`https://yourdomain.com/admin/login.php`)
- [ ] Import `database/migrations/001_create_thread_tale_mysql.sql` into Hostinger MySQL / phpMyAdmin and run `php database/synchronization/sync_all_collections.php`
- [ ] Verify **Admin Database Monitor** (`https://yourdomain.com/admin/database-monitoring.php`) shows Primary MongoDB Atlas + Secondary MySQL connected
- [ ] Confirm `https://yourdomain.com/.env` returns `403 Forbidden`
