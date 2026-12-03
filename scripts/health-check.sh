#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-http://localhost:8080/s_website}"
BASE_URL="${BASE_URL%/}"

echo "Checking Health Endpoint: ${BASE_URL}/health.php"
HTTP_CODE=$(curl -sS -o /tmp/tt_health.json -w "%{http_code}" "${BASE_URL}/health.php")
cat /tmp/tt_health.json
echo ""

if [ "$HTTP_CODE" -ne 200 ] && [ "$HTTP_CODE" -ne 503 ]; then
  echo "ERROR: Unexpected HTTP status $HTTP_CODE"
  exit 1
fi

echo "Checking Storefront Homepage: ${BASE_URL}/client/index.php"
HOME_CODE=$(curl -sS -o /dev/null -w "%{http_code}" "${BASE_URL}/client/index.php")
if [ "$HOME_CODE" -ne 200 ]; then
  echo "ERROR: Homepage returned HTTP $HOME_CODE"
  exit 1
fi
echo "Health check completed cleanly."
