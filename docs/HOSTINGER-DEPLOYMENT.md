# Thread & Tale — Hostinger Shared Hosting Deployment

## Why GitHub Actions FTPS Deploy (Option B) Is Used
Hostinger Shared Hosting does not run Docker or Node.js background services. Using `.github/workflows/deploy-production.yml` (`dangerous-clean-slate: false`) ensures:
1. Only CI-validated code from `main` reaches production.
2. `.env`, `assets/uploads/invoices/**`, `assets/uploads/products/**`, and `storage/**` are **strictly preserved** and never overwritten.
3. Development/CI artifacts (`docker/`, `node_modules/`, `scratch/`, `backups/`, `.github/`) are excluded from `public_html/`.

## One-Time Hostinger hPanel Setup
1. **PHP Configuration**: Set PHP version to `8.2` (or `8.1`) and verify `curl`, `openssl`, `gd`, `mbstring`, `pdo_sqlite`, `zip`, and `mongodb` extensions are enabled.
2. **SSL**: Enable Let's Encrypt SSL and **Force HTTPS** for both `yourdomain.com` and `www.yourdomain.com`.
3. **Upload `.env`**: Create `/public_html/.env` via hPanel File Manager (see `docs/ENVIRONMENT-SETUP.md`).
4. **FTP Credentials**: Copy FTPS Host, Username, and Password from **hPanel → Files → FTP Accounts** into GitHub Secrets.
5. **MongoDB Atlas**: Whitelist your Hostinger server IP in MongoDB Atlas **Network Access**.
6. **Google OAuth**: Add `https://yourdomain.com` and `https://www.yourdomain.com` in Google Cloud Console.
