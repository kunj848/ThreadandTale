# Thread & Tale — Latest Verification Screenshots

All screenshots below were captured from the live running application in a desktop viewport (`1440px` width, full-page capture) using headless Google Chrome without bypassing authentication.

| Screenshot | Captured URL | Description |
| --- | --- | --- |
| `client-homepage.png` | `http://localhost:8080/s_website/client/index.php` | Live Thread & Tale Client Website homepage featuring the sticky navigation bar, live product search input, luxury hero slider, department triad, and MongoDB Atlas couture catalog. *(Also served at `http://localhost/` inside the `thread_tale_client` Docker container.)* |
| `admin-login.png` | `http://localhost:8081/admin/login.php` | Administrator Portal login page running in the `thread_tale_admin` Docker container, featuring the `Select Admin Account` dropdown (`MS. STUTI PATHAK` / `Other`), account identification preview card, conditional mandatory Role field, and 2FA OTP flow. |
| `admin-session-expired.png` | `http://localhost:8081/admin/login.php?error=session_expired` | Session-expired recovery view showing the **Session Expired — Secure Recovery** notification banner while enforcing full credential + server role + 2FA OTP verification. |

> **Note on `admin-dashboard.png`**: Not captured automatically because legitimate authentication requires the administrator password and the 6-digit single-use OTP delivered to the registered email inbox. Per security policy, authentication and OTP verification were never bypassed or mocked.
