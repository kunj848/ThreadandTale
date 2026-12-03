# Thread & Tale — Docker Local & CI Testing Setup

> **Important**: Docker is used strictly for **local development parity and GitHub Actions CI testing**. Hostinger Shared Hosting runs native Apache + PHP (`public_html/`), not Docker containers.

## Run Locally with Docker Compose
```bash
docker compose -f docker/docker-compose.yml up --build
```
- Storefront URL: `http://localhost:8088/client/index.php`
- Health Endpoint: `http://localhost:8088/health.php`

## Security Guarantees
- `.dockerignore` prevents `.env*`, `assets/uploads/`, `storage/`, and `.git/` from ever being baked into images.
- Connects to a separate testing configuration (`APP_ENV=testing`) and never bundles production MongoDB credentials.
