#!/usr/bin/env bash
set -euo pipefail

echo "=== 1. PHP Syntax Validation ==="
find admin api client config services -type f -name "*.php" -print0 | xargs -0 -n1 php -l
php -l health.php

echo "=== 2. JavaScript Syntax Validation ==="
if command -v node >/dev/null 2>&1; then
  find assets/js -type f -name "*.js" -print0 | xargs -0 -n1 node --check
else
  echo "Node.js not installed; skipping JS syntax check."
fi

echo "=== 3. Required Asset & Security Checks ==="
test -f assets/css/brand-system.css
test -f assets/css/dark-mode-repair.css
test -f services/PdfInvoiceService.php
test -f api/v1/orders/email-otp.php
echo "All automated checks passed."
