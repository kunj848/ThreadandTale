# THREAD & TALE DESKTOP SUITE — SECURITY ARCHITECTURE & THREAT MODEL

## 1. Threat Mitigation Matrix

| Threat Category | Risk Level | Mitigation Architecture |
|---|---|---|
| **Remote Code Execution (RCE)** | Critical | `contextIsolation: true`, `nodeIntegration: false`, `sandbox: true` enabled. |
| **Credential Harvesting** | Critical | Zero plaintext passwords or database credentials compiled into the desktop binary. |
| **Untrusted Web Navigation / Phishing** | High | `will-navigate` event listener intercepting URLs. Only `localhost` and `onrender.com` authorized. |
| **Arbitrary Popups / Window Hijacking** | High | `setWindowOpenHandler` denies all untrusted window creation, delegating external links to OS browser. |
| **Session Fixation / Hijacking** | High | Admin session regenerate ID upon OTP verification; cookie flags `HttpOnly`, `SameSite=Lax`, `Secure`. |
| **Network Interception / MITM** | High | Enforced HTTPS TLS in cloud production environment. |

## 2. Electron Preload API Security Contract
The preload script exposes only a read-only bridge via `window.threadTaleDesktop`. Renderer processes cannot access `require()`, `child_process`, `fs`, or internal Node.js libraries.

