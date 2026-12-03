# Thread & Tale — Production Rollback Procedure

If a production deployment causes an issue or fails `GET /health`:

1. **Identify Last Known Good Commit**:
   - Open **GitHub → Actions → Deploy Production to Hostinger** or `git log origin/main -n 5`.
2. **Revert Safely via Pull Request (Preferred)**:
   ```bash
   git checkout main
   git pull origin main
   git revert <bad-commit-sha>
   git push origin main
   ```
   - `deploy-production.yml` automatically redeploys the reverted code while preserving `.env`, `assets/uploads/invoices/`, and `assets/uploads/products/`.
3. **Emergency File Restore (Hostinger hPanel)**:
   - Open **Hostinger hPanel → Files → Backups → Files Backups**, select the previous timestamp, and restore `/public_html/`.
4. **Verify Recovery**:
   - Run `bash scripts/health-check.sh https://yourdomain.com` and verify `status: healthy` (HTTP `200`).
