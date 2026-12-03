# Thread & Tale — Backup & Restore Strategy

## What Is Backed Up
1. **Database**: MongoDB Atlas automated Cloud Backups / Snapshots (`threadandteals`).
2. **Codebase**: GitHub repository release tags & commit history (`main`).
3. **Persistent Files**:
   - `/public_html/.env`
   - `/public_html/assets/uploads/invoices/`
   - `/public_html/assets/uploads/products/`
   - `/public_html/storage/`

## Pre-Deployment Backup Procedure
1. In **Hostinger hPanel → Files → Backups**, verify the latest daily backup or generate a manual file snapshot before major releases.
2. In **MongoDB Atlas → Backup**, confirm snapshots are active.
3. `scripts/backup-check.sh` automatically runs before every production deploy to verify `deploy-production.yml` protects `.env`, `assets/uploads/**`, and `storage/**`.
