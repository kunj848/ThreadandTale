# Thread & Tale — Infrastructure Architecture

## 1. Infrastructure Overview
- **Production Hosting**: Hostinger Shared Hosting (Apache + PHP 8.1/8.2, Let's Encrypt SSL)
- **Domain & DNS**: Hostinger Domain + Force HTTPS
- **Database**: MongoDB Atlas (`threadandteals`)
- **Local Development**: Windows 11 + XAMPP (Apache port `8080`, PHP `8.1.25`)
- **CI/CD & Test Runtime**: GitHub Actions + Docker (`php:8.2-apache`)
- **Production Deployment Mechanism**: Single automated pipeline via `.github/workflows/deploy-production.yml` (FTPS/SFTP sync on `main` push)

## 2. Deployment Flow
`Local Dev (XAMPP / Docker)` → `feature/*` branch → `Pull Request` → `GitHub Actions CI (PHP + JS + Security + Docker)` → `Merge to main` → `Hostinger Deployment` → `GET /health` verification.

## 3. Persistent Paths (Never Overwritten by Deployments)
- `.env` / `.env.production` (Server-only credentials)
- `assets/uploads/invoices/` (Generated tax/order PDFs)
- `assets/uploads/products/` (Product & variant images)
- `storage/mail_queue/` (Duplicate email locks & OTP rate-limit files)
