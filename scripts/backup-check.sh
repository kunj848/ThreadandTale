#!/usr/bin/env bash
set -euo pipefail

echo "=== Pre-Deployment Backup & Persistent Data Safety Check ==="
if grep -q "dangerous-clean-slate: true" .github/workflows/deploy-production.yml; then
  echo "ERROR: dangerous-clean-slate must NEVER be true on Hostinger Shared Hosting!"
  exit 1
fi

for protected in ".env" "assets/uploads/invoices/**" "assets/uploads/products/**" "storage/**"; do
  if ! grep -qF "$protected" .github/workflows/deploy-production.yml; then
    echo "ERROR: Protected path '$protected' missing from deploy-production.yml exclusions!"
    exit 1
  fi
done

echo "Verified: Persistent uploads, invoices, storage, and .env are safely excluded from overwrite."
