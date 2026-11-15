# ADMIN ROLE-BASED ACCESS CONTROL (RBAC) GUIDE: THREAD & TALE

**Implementation File:** `config/rbac.php`

---

## 1. Supported Roles & Access Matrix

| Role | Dashboard | Products (Create/Edit) | Orders (Process/Cancel) | Refunds (Approve) | Customers | System Settings |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **super_admin** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **admin** | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ |
| **product_manager**| ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **order_manager** | ✅ | ❌ | ✅ | ❌ | ✅ (Read) | ❌ |
| **payment_manager**| ✅ | ❌ | ✅ (Read) | ✅ | ❌ | ❌ |
| **customer_support**| ✅ | ❌ | ✅ (Read) | ❌ | ✅ (Read) | ❌ |
| **viewer** | ✅ | ✅ (Read) | ✅ (Read) | ❌ | ❌ | ❌ |

---

## 2. Enforcing RBAC in Admin Controllers
To gate any protected action or page:
```php
require_once dirname(__DIR__) . '/config/rbac.php';

// Enforces authentication and specific action permission
RBAC::requirePermission('products.create');
```

If the authenticated session lacks the assigned role permission:
- Standard web requests receive a luxury `403 Access Denied` branded screen.
- API requests receive a `403 Forbidden` JSON payload with audit logging of the attempt.

