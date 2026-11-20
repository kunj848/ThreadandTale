# THREAD & TALE — PROJECT AUDIT & ARCHITECTURE REPORT
**Date:** 2026-11-19 | **Environment:** Desktop Admin Software Migration
**Target Output Directory:** `STUTI/SOFTWARE/DESKTOP/`

---

## 1. Executive Summary & Existing Project Audit

### 1.1 Project Structure & Codebase Overview
- **Location:** `C:\xampp\htdocs\s_website\` & `thread-tale-main\`
- **Language / Framework:** Pure PHP 8.2+ Architecture with Object-Oriented Services (`services/`), MVC-style API handlers (`api/`, `client/api/`), Administrative management modules (`admin/`), and Client interface (`client/`).
- **Primary Database:** **MongoDB Atlas Cloud Database** (`threadandteals`), accessed via `MongoDBService.php` with native driver connection (`mongodb+srv://...`). Local failover cache managed with SQLite PDO.
- **Authentication:** Admin multi-factor authentication (MFA):
  1. Primary Password Verification (Argon2id / Bcrypt)
  2. Single-Use 6-Digit Email OTP (Gmail SMTP / Asynchronous worker dispatch)
  3. Session fingerprinting (`HTTP_USER_AGENT` + IP hash) and regeneration.

---

## 2. Admin Module Inventory

| Module | Route / File | Operations | Database Entity |
|---|---|---|---|
| **Authentication & OTP** | `admin/login.php`, `api/login.php`, `api/verify-otp.php` | Credentials validation, OTP dispatch, session creation | `threadandteals.admins` |
| **Executive Dashboard** | `admin/dashboard.php` | Real-time KPI counts, revenue analytics, charts | Aggregated from `products`, `orders`, `users` |
| **Product Catalog** | `admin/products.php`, `admin/product-add.php`, `admin/product-edit.php` | CRUD, ImageKit upload, stock variant management | `threadandteals.products` |
| **Inventory & Stock** | `admin/inventory.php` | SKU tracking, low stock alerts, stock adjustment | `threadandteals.inventory` |
| **Order Management** | `admin/orders.php` | Order lifecycle tracking, status update, invoice export | `threadandteals.orders` |
| **Customer Accounts** | `admin/customers.php` | Client account verification, activity inspection | `threadandteals.users` |
| **Categories & Collections** | `admin/categories.php`, `api/categories.php` | Category tree, luxury taxonomy | `threadandteals.categories` |
| **AI Intelligence Copilot** | `admin/ai-copilot.php` | Business intelligence, sales trend forecasting | AI engine & MongoDB aggregations |
| **Suppliers** | `admin/suppliers.php` | Fabric suppliers and vendor management | `threadandteals.suppliers` |
| **Audit Logs** | `admin/audit-logs.php` | Security audit trail, IP tracking, login events | `threadandteals.audit_logs` |

---

## 3. Desktop Application Architecture Plan

- **Windows Desktop Executable (.EXE):** Built with Electron + Electron Builder targeting Windows x64 NSIS installer.
- **Security Envelope:**
  - `contextIsolation: true`
  - `nodeIntegration: false`
  - `sandbox: true`
  - Strict Content-Security-Policy (CSP)
  - Navigation lockdown preventing redirect to untrusted origins
- **Dual Mode Connectivity:**
  - **Local Development Mode:** `http://localhost:8080/s_website/admin/login.php`
  - **Global Production Cloud Mode:** `https://thread-and-tale-web.onrender.com/admin/login.php`
  - Automatic fallback with offline warning screen (`offline.html`) and retry ping.

