# THREAD & TALE ENTERPRISE DESKTOP SUITE — INSTALLATION & DEPLOYMENT GUIDE

## 1. Overview
The **Thread & Tale Haute Couture Admin Desktop Portal** is an enterprise-grade Windows desktop application built with Electron and packaged into an official `.EXE` NSIS Installer.

It enables global, multi-environment administration connecting directly to:
- **Production Cloud:** `https://thread-and-tale-web.onrender.com/`
- **Database:** MongoDB Atlas (`threadandteals`)
- **Localhost Development:** `http://localhost:8080/s_website/`

---

## 2. Directory Structure
```text
STUTI/SOFTWARE/DESKTOP/
├── desktop-app/              # Electron application source, package.json, icons, preload.js
├── backend-integration/      # API endpoints and middleware definitions
├── installer/                # Installer artwork, NSIS configuration
├── scripts/                  # Build and deployment automations
├── config/                   # Multi-environment configurations (local & cloud)
├── security/                 # Security policies, CSP definitions, threat analysis
├── docs/                     # Full technical documentation, installation & deployment guides
├── tests/                    # Security and integration test suites
└── releases/                 # Compiled Windows NSIS Setup .exe packages
```

---

## 3. How to Build the Windows Installer (.EXE)

Ensure you have **Node.js LTS** installed on your system.

```powershell
# Navigate to the desktop application directory
cd STUTI/SOFTWARE/DESKTOP/desktop-app

# Build the production NSIS Windows Installer
npx electron-builder --win nsis
```

The output installer will be generated inside:
`STUTI/SOFTWARE/DESKTOP/releases/` as:
**`Thread & Tale Admin Portal Setup 1.0.0.exe`**

---

## 4. Key Security Features
1. **Zero Database Credentials in Executable:** The desktop application communicates exclusively via HTTPS REST API. Database credentials remain safeguarded on the server.
2. **Context Isolation & Sandbox:** `contextIsolation: true`, `nodeIntegration: false`, and `sandbox: true` prevent arbitrary code execution.
3. **Whitelisted Navigation:** Strict navigation hooks deny unauthorized redirects to unapproved external domains.
4. **Offline Resilience:** If connection drops, the app gracefully falls back to `offline.html` offering instant reconnection options.

