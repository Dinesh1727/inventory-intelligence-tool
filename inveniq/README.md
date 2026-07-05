# InvenIQ — Smart Inventory. Smarter Decisions.

AI-powered Inventory Intelligence Tool built with **core PHP + MySQL + Bootstrap 5 + Chart.js**.
No frameworks. Runs on XAMPP.

---

## 1. Requirements
- XAMPP (PHP 7.4+ / 8.x, MySQL 5.7+ / MariaDB)
- Browser (Chrome / Edge / Firefox)

## 2. Installation (XAMPP)

1. **Copy project** to your XAMPP htdocs:
   ```
   C:\xampp\htdocs\inveniq\
   ```
2. **Start Apache + MySQL** from the XAMPP control panel.
3. **Create the database**:
   - Open: http://localhost/phpmyadmin
   - Click **New** → name it `inveniq_db` → Create.
   - Select `inveniq_db` → **Import** → choose `database/inveniq_db.sql` → Go.
4. **Configure DB credentials** (only if your MySQL password is not blank):
   - Edit `config/database.php` and set `DB_USER`, `DB_PASS`.
5. **Open the app**:
   ```
   http://localhost/inveniq/
   ```
6. **Login** with the seeded admin:
   - Email: `admin@inveniq.local`
   - Password: `admin123`

## 3. Folder Structure
```
inveniq/
├── api/                  # JSON endpoints (autocomplete, chart data)
├── assets/               # css, js, images
├── config/               # database + app config
├── database/             # SQL schema + seed data
├── includes/             # header, sidebar, footer, auth helpers
├── modules/              # auth, dashboard, products, inventory, reports, ai, ...
├── reports/              # generated PDF/CSV exports
├── uploads/              # product images
├── index.php             # entry (redirects to dashboard / login)
└── README.md
```

## 4. Key Features
- Admin auth with `password_hash` / `password_verify` + role-based access
- Dashboard: KPIs, monthly sales chart, AI recommendations, inventory health score
- Product CRUD with image upload, SKU/barcode, categories, suppliers
- Inventory tracking: IN / OUT transactions, movement history, warehouse sections
- **AI Smart Insights** (pure PHP business logic):
  - Fast movers, dead stock, overstock risk, shortage risk
  - Suggested reorder qty (avg daily sales × lead time + safety stock)
  - Inventory turnover ratio + AI confidence %
- Reports: Sales, Inventory, Profit — export to **CSV** and **PDF (print-ready)**
- Notifications: low-stock, overstock, expiry — dashboard popup
- Security: PDO prepared statements, CSRF token, input sanitization, session hardening

## 5. Default Pages
| URL | Description |
| --- | --- |
| `/inveniq/` | Login |
| `/inveniq/modules/dashboard/` | Dashboard |
| `/inveniq/modules/products/` | Product management |
| `/inveniq/modules/inventory/` | Stock movements |
| `/inveniq/modules/ai/` | AI insights |
| `/inveniq/modules/reports/` | Reports + export |

## 6. Dummy Data
The SQL file seeds:
- 1 admin + 1 manager
- 6 categories, 4 suppliers, ~15 products
- 6 months of sales + inventory transactions
- Sample AI predictions + notifications

## 7. Viva Talking Points
- MVC-ish layered structure (config → includes → modules)
- Prepared statements (no string concatenation in SQL)
- AI logic implemented as deterministic statistical rules:
  - **Reorder qty** = `ceil(avg_daily_sales * lead_time_days) + safety_stock - current_stock`
  - **Demand forecast** = 3-month moving average × trend factor
  - **Confidence %** = `min(100, sample_size * 10)`
- Inventory health score blends stockout risk, overstock risk, turnover
