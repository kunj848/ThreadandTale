# 💎 Thread & Tale — Haute Couture & Luxury Fashion E-Commerce Platform

> **"Fashion Stories For Every You"**  
> Complete Full-Stack Luxury Fashion E-Commerce & Management Suite powered by **MongoDB Atlas Primary Cloud Database**, **Three.js 3D Interactive Silk Canvas**, Automated Stock Audit **PDF Reporting via Gmail SMTP**, Cloudinary CDN Media Storage, and Enterprise REST API Suite.

---

## 📸 Platform Visual Showcase & Screenshots

### 1. Executive Dashboard & Live Sales Analytics
Interactive 3D golden silk canvas powered by Three.js with real-time KPI metrics (Total Products, Low Stock Alerts, Total Orders, Total Revenue) and dynamic Weekly, Monthly, and Yearly sales charts.
![Executive Dashboard & Sales Analytics](docs/screenshots/dashboard_analytics.jpg)

---

### 2. Luxury Product Catalog Management
Curated haute couture catalog showcasing products with dynamic status badges, category filters, real-time live search, luxury animated welcome banner, and 3D perspective thumbnail cards.
![Product Catalog Management](docs/screenshots/product_catalog.jpg)

---

### 3. Inventory & Real-Time Stock Tracking
Dedicated stock control with instant Quick Restock, alert threshold monitoring, and automatic generation & email dispatch of official Stock Summary PDF reports to the administrator.
![Inventory & Real-Time Stock Tracking](docs/screenshots/inventory_tracking.jpg)

---

### 4. Categories Management & Cloudinary Asset Storage
Dynamic couture category creation with auto-generated category prefixes, hierarchical parenting, and automated image synchronization to Cloudinary Media CDN.
![Categories Management & Cloudinary CDN](docs/screenshots/categories_management.jpg)

---

### 5. Secure Administrator Authentication Portal
Glassmorphic luxury login portal with two-factor email OTP authentication, IP tracking, and brute-force defense rate-limiting.
![Administrator Login Portal](docs/screenshots/admin_login.jpg)

---

## 🌟 Key Highlights & Architectural Features

### 1. ☁️ MongoDB Atlas Cloud Architecture (`threadandteals`)
- **Primary Database**: Live cluster `threadandteals.j3zoqcj.mongodb.net` managing all products, categories, orders, admin authentication, OTPs, and stock audit logs.
- **Purely Dynamic Data**: Zero hardcoded or static fallback numbers—every metric on the Dashboard, Product Catalog, and Inventory is calculated directly from live database collections.
- **Dedicated Stock Schema (`inventory_logs`)**:
  - `product_id`, `product_name`, `sku`, `change_type` (`restock` / `sale` / `adjustment`)
  - `quantity_before`, `quantity_change`, `quantity_after`
  - `threshold_snapshot`, `status_snapshot` (`in_stock`, `low_stock`, `out_of_stock`)
  - `created_by` (`MS. STUTI PATHAK`), `created_at` timestamp

### 2. 📄 Automated Stock Summary PDF Generation & Email Dispatch
- **Pure PHP PDF-1.4 Generator Engine**: Zero external composer dependencies; generates high-fidelity, luxury-branded PDF audit documents.
- **Automatic Dispatch on Restock**: Whenever stock is adjusted or replenished in the Admin Portal, an official PDF audit summary is generated and emailed as an attachment to `threadtale280@gmail.com` via RFC 5321 Gmail SMTP SSL client.
- **Local Archival**: Automatically stores archival copies in `storage/reports/`.

### 3. 🎨 Haute Couture Three.js 3D & Design System
- **Interactive 3D Golden Silk Canvas**: Dynamic particle ribbons and wave mechanics simulating real silk fabric in WebGL.
- **Luxury Theme System**: Handcrafted Dark Espresso (`#171109`), Champagne Gold (`#C5A059`), and Soft Cream (`#FAF8F5`) aesthetics with Google Fonts (*Playfair Display*, *Plus Jakarta Sans*, *Alex Brush*).

### 4. ☁️ Cloudinary Cloud Asset Storage
- Direct image asset upload and CDN delivery (`dcltmwvfl`) for product photographs and category promotional banners with folder partitioning (`thread_and_tale/categories`, `thread_and_tale/products`).

---

## 🛠️ Technology Stack

| Layer | Technology | Details |
|---|---|---|
| **Backend** | Native PHP 8.1+ | MVC architecture, pure PHP SMTP client, pure PDF-1.4 engine |
| **Primary Cloud Database** | MongoDB Atlas | Cluster `threadandteals` (`mongodb` native driver) |
| **Secondary Resilience** | PostgreSQL / PDO | Prepared statements with auto-failover |
| **3D Graphics Engine** | Three.js (r128) | WebGL golden silk particle canvas |
| **Data Visualizations** | Chart.js 4.4+ | Interactive revenue & orders performance trends |
| **Cloud Media Storage** | Cloudinary API | Auto-upload, signed presets & transformation delivery |
| **Mailing Service** | Gmail SMTP (SSL: 465) | 2FA verification codes, stock update PDF attachments |
| **Frontend Styling** | Vanilla CSS3 | Luxury glassmorphism design system & responsive layout |

---

## 📁 Directory Structure

```
thread-tale/
├── admin/
│   ├── includes/
│   │   ├── auth_check.php          # Session security & authentication guard
│   │   ├── sidebar.php             # Luxury espresso & gold navigation sidebar
│   │   └── topbar.php              # Administrator profile & navigation
│   ├── categories.php              # Category management with Cloudinary upload
│   ├── dashboard.php               # 3D silk canvas, sales analytics & KPI cards
│   ├── inventory.php               # Real-time stock tracking & quick restock
│   ├── login.php                   # Luxury glassmorphic login portal with 2FA
│   ├── logout.php                  # Safe session destruction
│   ├── products.php                # Catalog with animated welcome banner & filters
│   ├── product-add.php             # Multi-step product creation with SKU generator
│   └── product-edit.php            # Edit product specifications & pricing
├── api/v1/
│   ├── auth/                       # REST login, OTP request & verify endpoints
│   ├── categories/                 # Category REST API endpoints
│   ├── products/                   # Products catalog & inventory REST APIs
│   └── sku/                        # Algorithmic SKU verification & generation
├── assets/
│   ├── css/admin.css               # Luxury management design system
│   ├── images/                     # Logos, brand badges & placeholders
│   └── uploads/                    # Local storage fallback directory
├── config/
│   ├── app.php                     # Global environment helper & configuration
│   ├── database.php                # Database connection manager
│   └── mail.php                    # SMTP configuration (Gmail SSL/TLS)
├── database/
│   ├── schema.sql                  # PostgreSQL & MongoDB Atlas schema definitions
│   └── seed.sql                    # Initial configuration seeds
├── docs/
│   └── screenshots/                # Showcase imagery embedded in README
├── services/
│   ├── AuthService.php             # Admin authentication & session security
│   ├── CloudinaryService.php       # Cloudinary cloud media upload & management
│   ├── ImageStorageService.php     # Resilient dual image storage handler
│   ├── MailService.php             # Native SMTP socket mailer with attachments
│   ├── MongoDBService.php          # Native MongoDB Atlas driver integration
│   ├── OtpService.php              # 2FA OTP generation, hashing & email delivery
│   ├── ProductService.php          # Dynamic catalog, inventory & sales analytics
│   ├── SkuService.php              # Category-specific algorithmic SKU engine
│   └── StockPdfService.php         # Stock summary PDF generator & mailer
└── storage/
    └── reports/                    # Archival storage for generated audit PDFs
```

---

## 🚀 Quick Setup & Installation

### 1. Clone the Repository
```bash
git clone https://github.com/TharedandTale/thread-tale.git
cd thread-tale
```

### 2. Configure Environment Variables
Copy `.env.example` to `.env` and fill in your MongoDB Atlas and SMTP credentials:
```env
APP_NAME="Thread & Tale"
APP_ENV="development"
APP_DEBUG=true
APP_URL="http://localhost:8080/s_website"

# Primary Database: MongoDB Atlas
DB_PRIMARY="mongodb"
MONGODB_URI="mongodb+srv://<username>:<password>@threadandteals.j3zoqcj.mongodb.net/?retryWrites=true&w=majority"
MONGODB_DATABASE="threadandteals"

# SMTP Mailer (Gmail App Password)
SMTP_HOST="smtp.gmail.com"
SMTP_PORT=465
SMTP_SECURE="ssl"
SMTP_USER="threadtale280@gmail.com"
SMTP_PASS="your_gmail_app_password"
ADMIN_REGISTERED_EMAIL="threadtale280@gmail.com"

# Cloudinary Storage
CLOUDINARY_CLOUD_NAME="dcltmwvfl"
CLOUDINARY_API_KEY="your_api_key"
CLOUDINARY_API_SECRET="your_api_secret"
```

### 3. Start Local Web Server
If using XAMPP:
- Place the folder inside `c:\xampp\htdocs\s_website`
- Start Apache in the XAMPP Control Panel
- Open your browser at:
  - Administrator Portal: `http://localhost:8080/s_website/admin/login.php`
  - Dashboard: `http://localhost:8080/s_website/admin/dashboard.php`
  - Inventory: `http://localhost:8080/s_website/admin/inventory.php`

Or run with PHP's built-in server:
```bash
php -S localhost:8080
```

---

## 👥 Administrator Credentials

- **Admin Name**: `MS. STUTI PATHAK`
- **Email**: `admin@threadandtale.com` / `threadtale280@gmail.com`
- **Default Password**: `Admin@123456`
- **OTP Verification**: Sent live to registered email on sign-in

---

## 📜 License
Proprietary luxury design and software engineering crafted for **Thread & Tale Luxury Fashion House**. All rights reserved © 2026.
