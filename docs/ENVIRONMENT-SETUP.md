# Thread & Tale — Environment Configuration

Never commit `.env`, `.env.production`, or `.env.local` to Git (enforced by `.gitignore` and `.github/workflows/security.yml`).

| Environment | Location | Database |
|---|---|---|
| Development | Local Windows XAMPP (`.env`) | MongoDB Atlas (dev/test) |
| Testing | GitHub Actions / Docker (`.env.example` + env vars) | Isolated test config |
| Production | Hostinger `/public_html/.env` (chmod `600`) | MongoDB Atlas (`threadandteals`) |

See `PRODUCTION_ENV_TEMPLATE.md` for the complete list of required variables (`APP_URL`, `MONGODB_URI`, `SMTP_*`, `GOOGLE_CLIENT_ID`, `CHECKOUT_REQUIRE_EMAIL_OTP`).
