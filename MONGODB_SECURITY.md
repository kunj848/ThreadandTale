# Thread & Tale — MongoDB Atlas Security Guide (`MONGODB_SECURITY.md`)

**Primary Cluster Database:** `threadandteals` (MongoDB Atlas)  
**Policy:** Existing collections (`users`, `admins`, `admin_otps`, `products`, `categories`, `orders`, `wishlists`, `shipment_tracking`, etc.) and existing production documents are preserved untouched.

---

## 1. Dedicated Least-Privilege Application User

In **MongoDB Atlas → Security → Database Access**:
1. Create a dedicated production user (e.g., `tt_app_prod`) rather than using an organization owner or `atlasAdmin` superuser.
2. Assign **Built-in Role**: `readWrite` scoped **strictly** to the single database `threadandteals` (never grant `dbAdminAnyDatabase`, `readWriteAnyDatabase`, or `atlasAdmin` to the runtime PHP `.env` user).
3. **Credential Rotation (Recommended Action)**:
   - Update the application user's password to a 24+ character random alphanumeric/symbol string (URL-encoded properly in `MONGODB_URI` if containing special characters).
   - Store the rotated connection string **exclusively** in Hostinger's `.env` file (`chmod 600`), never inside JavaScript, Git commits, or PHP source code.

---

## 2. TLS Encryption & Connection Verification

- Keep `mongodb+srv://` SRV connection string (`tls=true` / SSL enforced by Atlas automatically across all driver connections).
- Confirm `config/mongodb.php` reads strictly from `.env` (`MONGODB_URI`, `MONGODB_DATABASE`) and `MongoDBService` never echoes `MONGODB_URI`, usernames, or passwords on connection failure.
- Confirm `DatabaseSyncService::redactMessage()` masks any `mongodb+srv://...` strings before logging or displaying status in `admin/database-monitoring.php`.

---

## 3. IP Access List Strategy (Hostinger Compatibility)

> **CRITICAL COMPATIBILITY CHECK:** Hostinger Shared Hosting plans sometimes use a dedicated shared server outbound IP *or* a small pool of rotating outbound NAT IPs depending on cluster node. Never remove `0.0.0.0/0` until confirming outbound connectivity from Hostinger PHP!

1. **Step 1 (Initial Migration)**: Add Hostinger server IP(s) + keep temporary `0.0.0.0/0` during initial smoke verification.
2. **Step 2 (Detect Actual Outbound IP from Hostinger)**:
   - Run an authenticated admin PHP check or inspect Hostinger hPanel → **Plan Details → IP Address** and verify MongoDB Atlas connection succeeds cleanly from `admin/database-monitoring.php`.
3. **Step 3 (Lock Down IP Access List)**:
   - Once Hostinger outbound IP(s) are confirmed stable across requests, **remove `0.0.0.0/0`** in **Atlas → Network Access** and keep ONLY your verified Hostinger outbound IP(s) + admin/staging workstation IPs.

---

## 4. Application-Layer NoSQL Injection & Error Handling Defenses

- **Operator Stripping**: `tt_sanitize_input()` in `config/security.php` recursively removes `$`-prefixed keys (`$where`, `$ne`, `$gt`, `$regex`, etc.) and null bytes from incoming JSON/POST/GET payloads before passing values into MongoDB filters.
- **No Raw Exceptions Returned to Clients**: Database errors are logged server-side (`error_log`) and redacted (`redactMessage()`); client API responses never disclose Atlas shard hostnames, credentials, or stack traces.

---

## 5. Backup & Monitoring Verification

1. **Atlas Continuous / Cloud Backups**: Verify **MongoDB Atlas → Backup** snapshots (or automated daily `mongodump` / Atlas M10+ Cloud Backups) are active before major deployments.
2. **Secondary MySQL Mirror (`threadtale`)**: Every write executed through `MongoDBService` is mirrored safely to `threadtale` via `DatabaseSyncService` without affecting primary MongoDB operations.
3. **Monitoring**: Use `admin/database-monitoring.php` (authenticated admin only) and **MongoDB Atlas → Metrics & Alerts** (enable alerts for high connection count, failed auth spikes, and disk utilization > 80%).
