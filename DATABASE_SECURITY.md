# DATABASE SECURITY & DATA INTEGRITY: THREAD & TALE

**Database Engine:** MongoDB Atlas (Primary) + SQLite PDO (Local HA Mirror)

---

## 1. Connection Security
- **Strict Environment Separation**: Credentials are never hardcoded. All database parameters are loaded via environment variables (`MONGODB_URI`, `MONGODB_DATABASE`).
- **TLS/SSL Encryption**: All traffic to MongoDB Atlas is forced through TLS 1.3 encryption.
- **Least-Privilege Principle**: Dedicated application user with read/write access limited strictly to the `thread_and_tale` database namespace.

---

## 2. NoSQL Injection Defense
- Unsanitized JSON payloads from clients often attempt operator injection (`$gt`, `$where`, `$ne`, `$regex`).
- **Defense Implemented**: The `tt_sanitize_input()` middleware in `config/security.php` recursively parses all input arrays and strips any keys starting with `$` before queries reach `MongoDBService.php` or `Database.php`.

---

## 3. Data Integrity & Backwards Compatibility
- All collections (`products`, `orders`, `users`, `categories`, `audit_logs`) maintain backwards-compatible schemas.
- Non-destructive updates: Missing fields have sensible server-side defaults to prevent exceptions on legacy records.
- Transactional consistency on stock decrements during checkout to prevent race conditions or overselling.

