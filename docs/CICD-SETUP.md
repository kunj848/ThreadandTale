# Thread & Tale — GitHub Branching & CI/CD Setup

## 1. Branch Strategy
- `main`: Protected production branch (deployed automatically to Hostinger).
- `develop`: Integration & staging verification branch.
- `feature/*`, `bugfix/*`, `hotfix/*`: Short-lived development branches merged via Pull Requests.

## 2. GitHub Branch Protection Rules (`main`)
In **GitHub → Settings → Branches → Add branch protection rule** (`main`):
1. Enable **Require a pull request before merging** (minimum 1 approval).
2. Enable **Require status checks to pass before merging**:
   - `php-and-js-checks` (`ci.yml`)
   - `docker-integration-test` (`ci.yml`)
   - `php-matrix` (`php-validation.yml`)
   - `security-scan` (`security.yml`)
3. Enable **Do not allow bypassing the above settings**.

## 3. Required GitHub Repository Secrets & Variables
Under **Settings → Secrets and variables → Actions**:
- **Secrets**:
  - `HOSTINGER_FTP_HOST`
  - `HOSTINGER_FTP_USER`
  - `HOSTINGER_FTP_PASSWORD`
  - `HOSTINGER_FTP_PORT` (optional, defaults to `21`)
  - `HOSTINGER_REMOTE_DIR` (e.g. `/public_html/`)
- **Variables**:
  - `LIVE_DOMAIN_URL` (e.g. `https://yourdomain.com`)
