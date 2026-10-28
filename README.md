# 💎 Thread & Tale — Haute Couture & Luxury Fashion E-Commerce Platform

> **"Fashion Stories For Every You"**  
> Complete Full-Stack Luxury Fashion E-Commerce Suite with Interactive **Three.js 3D Product Showcase**, Dual Client/Admin Portals, MongoDB Atlas Primary Cloud Database with Supabase PostgreSQL fallback, and REST API Suite.

---

## 🌟 Key Highlights & Innovations

1. **Realistic 3D Haute Couture Product Showcase (`Three.js`)**:
   - **Real Product Texture Mapping**: Displays actual catalog garments and luxury products (Silk Sarees, Sherwanis, Handbags, Watches, Jackets) mapped onto a sculptured curved haute couture display tapestry canvas.
   - **Stepped Obsidian & 24k Gold Turntable**: Multi-tier circular luxury pedestal with ground contact shadow and subtle floating elevation.
   - **Luxury Boutique Elements**: 3D Thread & Tale matte black & gold shopping bag, champagne silk jewelry gift box with metallic ribbon, and architectural halo arch.
   - **Interactive 360° Inspection**: Smooth drag-to-rotate in 360° with inertia damping, hover parallax, mouse wheel zoom in/out, and auto-spin toggle.
   - **Dynamic Texture Swapping**: Click any product in the table or grid to instantly spotlight and rotate that product in 3D.
   - **Multi-Source Studio Lighting**: Warm directional key light, golden rim backlight for edge highlights, and an orbiting fill light for realistic fabric and metallic sheen.

2. **Luxury Admin Management Suite (`admin/`)**:
   - **Dark Espresso & Polished Gold Theme**: Matches high-end bespoke fashion house aesthetics with seamless dark/light theme switching.
   - **Dual View Modes**: Switch between **Luxury Table View** and **Haute Couture 3D Grid View** with user preference remembered in `localStorage`.
   - **3D Perspective Product Thumbnails**: Floating 3D perspective tilt with gold bezel rims, ambient elevation shadow, and glass gloss reflection sweep.
   - **Real-Time Live Search & Filter**: Instantly search by product name, SKU, or category with live count updates without page reloads.
   - **Dynamic Column Sorting**: Click table headers (`Product`, `SKU`, `Category`, `Stock`, `Price`, `Status`) to sort ascending/descending.
   - **Product Quick Specs Modal**: Instant modal inspection showing high-res 3D preview, complete specifications, pricing, inventory stock, and direct action links.
   - **Full Inventory & Category Control**: Categories manager, dedicated stock tracking with low-stock threshold alerts, and orders management.

3. **Client Storefront (`client/`)**:
   - Editorial luxury hero banner with dynamic call-to-actions.
   - Curated collection sections (Women Collection, Men Collection, Accessories).
   - Interactive product cards with wishlist toggling, quick bag additions, and toast notifications.
   - Comprehensive product detail views with high-res zoom, specifications, and related items.

4. **Multi-Database & Security Architecture**:
   - **MongoDB Atlas Primary Database**: Cloud-hosted primary cluster (`threadandteals`) for instant document persistence and high availability.
   - **Supabase PostgreSQL / Local Fallback**: Prepared PDO queries with dual database redundancy.
   - **REST API Suite (`api/v1/`)**: Token-authenticated REST endpoints for products, authentication, categories, and inventory.
   - **Security Defense**: Brute-force rate limiting with cooldown timer, CSRF token validation, and secure session management.

---

## 🛠️ Technology Stack

- **Backend**: Native PHP 8.1+ (PDO, OpenSSL, cURL, JSON, GD)
- **Database**: MongoDB Atlas (`mongodb+srv://...`) + Supabase PostgreSQL fallback
- **3D Graphics Engine**: Three.js (r128) WebGL with ACES Filmic Tone Mapping and sRGB color encoding
- **Styling**: Vanilla CSS3 Custom Luxury Design System (Dark Espresso `#171109`, Warm Gold `#D4AF37`, Cream `#FAF7F2`)
- **Typography**: Google Fonts (*Playfair Display*, *Plus Jakarta Sans*, *Alex Brush*) + Font Awesome 6 Icons
- **Web Server**: Apache / XAMPP (Port 8080) or built-in PHP development server

---

## 📁 Directory Structure

```
c:\xampp\htdocs\s_website\
├── admin/
│   ├── includes/
│   │   ├── auth_check.php          # Session guard & admin verification
│   │   ├── sidebar.php             # Luxury espresso & gold navigation sidebar
│   │   └── topbar.php              # Global search, theme toggle & admin profile
│   ├── dashboard.php               # Stat cards, sales analytics & inventory widgets
│   ├── login.php                   # Secure authentication with rate limiting
│   ├── logout.php                  # Safe session destruction
│   ├── products.php                # Catalog with 3D showcase, table/grid views & filters
│   ├── product-add.php             # Add new product suite
│   ├── product-edit.php            # Edit product specifications & pricing
│   ├── product-delete.php          # CSRF-protected product deletion
│   ├── categories.php              # Category management suite
│   ├── inventory.php               # Dedicated stock tracking & restock alerts
│   ├── orders.php                  # Customer order tracking
│   └── settings.php                # Database, cloud & system configurations
├── client/
│   ├── includes/
│   │   ├── header.php              # Luxury navigation bar & search modal
│   │   └── footer.php              # Brand heritage, trust badges & links
│   ├── index.php                   # Storefront homepage with editorial banners
│   ├── products.php                # Client product catalog with filters & pagination
│   ├── product-details.php         # Product showcase with specifications & reviews
│   ├── category.php                # Category landing page
│   ├── search.php                  # Live product search
│   ├── cart.php                    # Shopping bag & checkout summary
│   └── about.php                   # Brand heritage & artisanal story
├── api/
│   ├── v1/
│   │   ├── auth/login.php          # REST API authentication endpoint
│   │   └── products/               # REST API product endpoints
│   ├── login.php                   # Direct API login handler
│   └── products.php                # Direct API products handler
├── config/
│   ├── app.php                     # Global helpers, asset resolver & CSRF tokens
│   └── database.php                # Multi-driver database connection manager
├── services/
│   ├── AuthService.php             # Authentication, session & brute-force defense
│   ├── ProductService.php          # Catalog queries & inventory logic
│   ├── MongoDBService.php          # MongoDB Atlas integration & document caching
│   ├── SupabaseService.php         # Supabase REST API client
│   └── ImageStorageService.php     # WebP conversion & image handling
├── assets/
│   ├── css/
│   │   ├── style.css               # Client Haute Couture stylesheet
│   │   └── admin.css               # Admin Dark Espresso & Gold luxury design system
│   ├── js/
│   │   ├── three-catalog-mannequin.js # Photorealistic Three.js 3D Showcase engine
│   │   ├── admin.js                # Admin dashboard charts & table controls
│   │   └── main.js                 # Client store interactions & cart toasts
│   └── images/                     # High-res photography, banners & logos
├── database/
│   ├── schema.sql                  # PostgreSQL table definitions
│   └── seed.sql                    # Initial categories and products seed
├── tests/
│   ├── check_mongodb.php           # MongoDB Atlas connectivity & health test
│   ├── test_api_login.php          # REST API authentication validation
│   └── test_endpoints.php          # API endpoint verification
├── run.php                         # All-in-one platform runner & database verification
├── start.bat                       # One-click Windows launcher
├── .env.example                    # Environment template
├── .gitignore                      # Git exclusion rules
├── index.php                       # Root router directing to client storefront
└── README.md                       # Documentation
```

---

## 🚀 Quickstart & Setup Guide

### 1. Prerequisites
- **PHP 8.1+** installed (with extensions: `pdo`, `openssl`, `curl`, `json`, `gd`)
- **Apache / XAMPP** (recommended port: `8080`) or PHP built-in server
- Modern Web Browser (Chrome, Edge, Firefox, Brave) with WebGL support

### 2. Installation
1. Clone the repository into your web root (e.g. `C:\xampp\htdocs\s_website`):
   ```bash
   git clone https://github.com/TharedandTale/thread-tale.git s_website
   cd s_website
   ```

2. Copy the environment configuration:
   ```bash
   copy .env.example .env
   ```

3. Launch the platform launcher to check database connectivity:
   ```bash
   php run.php
   ```

4. Or launch with the built-in Windows launcher:
   ```cmd
   start.bat
   ```

---

## 🔐 Administrator Access & Credentials

- **Admin Login URL**: [`http://localhost:8080/s_website/admin/login.php`](http://localhost:8080/s_website/admin/login.php)
- **Default Email**: `admin@threadandtale.com`
- **Default Password**: `Admin@123456`
- **REST API Explorer**: `http://localhost:8080/s_website/api/v1/auth/explorer.php`

---

## 💎 3D Product Showcase Features

- **Live 3D Preview**: In the Admin Product Catalog (`admin/products.php`), the hero showcase renders the active product in interactive 3D.
- **Controls**:
  - `Drag`: Rotate 360° horizontally and vertically with realistic physics inertia.
  - `Scroll Wheel`: Zoom in/out to inspect garment textures.
  - `Previous / Next Buttons`: Switch between catalog products with smooth rotation transitions.
  - `Auto-Spin Toggle`: Pause or play continuous turntable rotation.
  - `Reset View`: Return camera to default optimal showcase angle.
- **Table / Grid Interaction**: Click on any product thumbnail, title, or the 3D cube action icon (`fas fa-cube`) to spotlight that product in the 3D stage.

---

## 📄 License & Credits

- **Platform**: Thread & Tale Haute Couture Luxury Suite
- **Copyright**: © 2026 Thread & Tale. All rights reserved.
