# POS & Inventory Management System

A complete, production-oriented Point of Sale (POS) and inventory management application built with **Laravel 12**, **MySQL**, **Blade**, **Bootstrap 5**, **Alpine.js**, **Chart.js**, and **Vite**.

It covers retail sales, purchasing, multi-warehouse inventory, customer/supplier ledgers, cash registers, expenses, incomes, accounting-style reports, role-based access control (RBAC), activity logging, and thermal receipt / A4 invoice printing.

---

## Table of Contents

1. [Feature Overview](#feature-overview)
2. [Tech Stack](#tech-stack)
3. [Requirements](#requirements)
4. [Installation (Windows / WAMP)](#installation-windows--wamp)
5. [Alternative Installation (Laravel Artisan Server)](#alternative-installation-laravel-artisan-server)
6. [Default Accounts](#default-accounts)
7. [Roles & Permissions](#roles--permissions)
8. [Application URLs](#application-urls)
9. [Key Business Rules](#key-business-rules)
10. [Project Structure](#project-structure)
11. [Testing](#testing)
12. [Database Backup & Restore](#database-backup--restore)
13. [Configuration Reference](#configuration-reference)
14. [Security Notes](#security-notes)
15. [Troubleshooting](#troubleshooting)

---

## Feature Overview

### Dashboard
- Live KPIs from the database: today's sales, revenue, profit, purchases, dues, expenses, low-stock counts.
- Sales trend chart, top products, recent sales, low-stock alerts.
- Cash register status and low-stock notifications in the top bar.

### Catalog
- Categories with sub-categories.
- Brands, units, and product types.
- Products with SKU, barcode (EAN/UPC/Code128), QR code, images, purchase/selling/wholesale price, tax rate, minimum stock, expiry date, and status.
- CSV import and export for products.
- Barcode/QR label generation (printable).

### POS Terminal
- Fast product grid, category filter, search, and barcode/SKU scanning.
- Barcode scanner input auto-adds products and increments quantity.
- Cart with per-line quantity, price, and discount editing.
- Order-level fixed or percentage discount, tax, and shipping.
- Multi-method split payments (cash, card, mobile banking, bank transfer).
- Cash change calculation and due (credit) sales.
- Hold / resume / delete parked sales per cashier.
- Quick-add customer from the POS screen.
- Thermal receipt popup (58 mm / 80 mm) plus A4 invoice.
- Keyboard shortcuts: `F2` focus search, `F4` hold, `F8` checkout, `Esc` close dialogs.
- Duplicate-submission protection via a one-time `client_token`.

### Sales
- Filterable sales list (date range, customer, warehouse, payment status, status).
- Sale detail with items, payments, profit, and status timeline.
- Collect payment against outstanding due.
- Cancel sale (restores stock and reverses customer balance).
- Sales returns/refunds with per-item return quantities, reason, and refund method.
- Restores stock and reduces customer due/balance automatically.
- Thermal receipt and A4 invoice views, print and PDF export.

### Purchases
- Purchase entry with multiple products, unit cost, item discount/tax.
- Partial or full payment to supplier; auto updates supplier balance and ledger.
- Purchase detail, list filters, and CSV export.
- Purchase returns that reduce stock and offset supplier payable.
- Purchase payments recorded against the supplier ledger.

### Inventory
- Multi-warehouse stock with per-warehouse quantities.
- Stock movements audit trail (purchase, sale, return, adjustment, transfer, opening).
- Manual stock adjustments with reason.
- Stock transfer between warehouses (pending → approved), with stock movement records.
- Low-stock and out-of-stock filtering.
- Warehouse management with a default warehouse.

### Parties
- Customers: retail/wholesale/walk-in, opening balance, ledger, purchase totals.
- Suppliers: company details, ledger, payable totals.
- Customer and supplier transaction histories.
- Receivable/payable visibility on dashboards and reports.

### Cash & Accounting
- Cash register open/close per user and warehouse.
- Cash in/out movements (expense, income, adjustment).
- Expense categories and expenses.
- Other incomes.
- Payment methods management.
- Customer/supplier ledger transactions.

### Reports
Seven report types with date/warehouse filters, CSV/PDF export, and print:
- Sales summary + daily sales chart + top product performance
- Product sales (quantity, revenue, cost, profit)
- Purchase report
- Stock / inventory valuation (cost and retail value)
- Expense report
- Customer dues and supplier payables
- Tax summary

### Administration
- Users with role assignment, status, and password management.
- Roles and fine-grained permissions (Spatie Laravel Permission).
- Application settings grouped by General, Invoice, Tax, POS, Notification, Security.
- Activity log for create/update/delete/login/logout events.
- Global search across products, sales, customers, suppliers, purchases.
- Profile management with password change.
- Responsive Bootstrap 5 UI with a collapsible sidebar and dark-friendly components.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12.75 |
| Language | PHP 8.2+ |
| Database | MySQL 8/9 (SQLite supported for tests) |
| Frontend | Blade, Bootstrap 5.3, Bootstrap Icons, Alpine.js 3 |
| Build | Vite 7 |
| Charts | Chart.js 4 |
| Selects | Tom Select |
| PDF | barryvdh/laravel-dompdf 3 |
| Barcode | picqer/php-barcode-generator 3 |
| QR Code | endroid/qr-code 6 |
| RBAC | spatie/laravel-permission 6 |
| Tests | PHPUnit 11 |

---

## Requirements

- PHP **8.2+** with extensions: `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` (for images/QR).
- Composer 2.
- Node.js 18+ and npm.
- MySQL 8+ (or MariaDB 10.4+).
- On Windows: WAMP/XAMPP with Apache + MySQL running.

---

## Installation (Windows / WAMP)

The project is already configured for:

- Project folder: `C:\Users\engin\Downloads\pos-ai`
- Web alias: `C:\wamp64\www\pos-system` → project folder (directory junction)
- URL: `http://localhost/pos-system/public`
- Database: `pos_system` (MySQL, user `root`, empty password by default)

### 1. Get the code

Place the project anywhere, e.g. `C:\Users\engin\Downloads\pos-ai`.

### 2. Create the database

Using phpMyAdmin or the MySQL CLI:

```sql
CREATE DATABASE pos_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Configure `.env`

Copy `.env.example` to `.env` if needed, then set:

```dotenv
APP_NAME="POS System"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/pos-system/public

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pos_system
DB_USERNAME=root
DB_PASSWORD=

FILESYSTEM_DISK=public
```

> **Important:** `APP_URL` must include the `/pos-system/public` sub-path when served through WAMP.

### 4. Install dependencies

```powershell
composer install
npm install
npm run build
```

### 5. Generate key and migrate

```powershell
php artisan key:generate
php artisan migrate:fresh --seed --force
```

This creates all tables and seeds:

- Roles and permissions
- Default settings
- Default warehouse, categories, brands, units, product types, payment methods
- Default users (see below)
- Demo products, customers, and one supplier so the POS is usable immediately

### 6. Link storage

```powershell
php artisan storage:link
```

### 7. Expose the app through WAMP

Run once in an **Administrator** command prompt:

```cmd
mklink /J "C:\wamp64\www\pos-system" "C:\Users\engin\Downloads\pos-ai"
```

Then open **http://localhost/pos-system/public**.

> If Apache blocks the junction, add an alias in `httpd-vhosts.conf` or use `php artisan serve` instead (see below).

### 8. Start Apache/MySQL

Ensure the WAMP tray icon is green (Apache and MySQL services running).

---

## Alternative Installation (Laravel Artisan Server)

If you do not want to use WAMP's Apache:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Then set `APP_URL=http://127.0.0.1:8000` in `.env` and open that URL.

---

## Default Accounts

All seeded accounts use the password **`Admin@12345`** unless you set `SEED_ADMIN_PASSWORD` before seeding.

| Role | Name | Email | Username |
|---|---|---|---|
| Super Admin | Super Admin | `admin@pos.test` | `admin` |
| Admin | Administrator | `administrator@pos.test` | `administrator` |
| Manager | Store Manager | `manager@pos.test` | `manager` |
| Cashier | Front Cashier | `cashier@pos.test` | `cashier` |
| Inventory Manager | Inventory Manager | `inventory@pos.test` | `inventory` |
| Accountant | Accountant | `accountant@pos.test` | `accountant` |

> 🔐 **Change these passwords immediately in any real deployment.**

To use a different seed password:

```powershell
$env:SEED_ADMIN_PASSWORD="YourStrongPassword"
php artisan migrate:fresh --seed --force
```

---

## Roles & Permissions

| Role | Typical access |
|---|---|
| **Super Admin** | Everything, bypasses permission checks |
| **Admin** | Full store administration except destructive system-level actions |
| **Manager** | Sales, purchases, inventory, customers, suppliers, reports |
| **Cashier** | POS, own sales, customers, basic dashboard |
| **Inventory Manager** | Products, stock, warehouses, transfers, purchases |
| **Accountant** | Expenses, incomes, ledgers, accounting reports, cash registers |

Permissions are fine-grained (e.g. `sales.view`, `sales.create`, `sales.cancel`, `sales.return`, `products.import`, `reports.export`, `settings.update`, `users.manage`, `roles.manage`, `activity-logs.view`). Each route action is protected by a permission middleware, and each Blade action button is hidden when the user lacks the permission.

When you create a new role in **Administration → Roles**, assign only the permissions that role needs. Super Admin always has full access.

---

## Application URLs

| Area | URL |
|---|---|
| Login | `/login` |
| Dashboard | `/dashboard` |
| POS | `/pos` |
| Sales | `/sales` |
| Purchases | `/purchases` |
| Products | `/products` |
| Inventory | `/inventory` |
| Warehouses | `/warehouses` |
| Stock Transfers | `/stock-transfers` |
| Customers | `/customers` |
| Suppliers | `/suppliers` |
| Expenses | `/expenses` |
| Incomes | `/incomes` |
| Cash Registers | `/cash-registers` |
| Reports | `/reports` |
| Settings | `/settings` |
| Users | `/users` |
| Roles | `/roles` |
| Activity Logs | `/activity-logs` |

With WAMP, prefix each with `http://localhost/pos-system/public`.

---

## Key Business Rules

- **Stock can never go negative.** Sales validate available stock inside a database transaction and raise a validation error before committing.
- **Stock is reduced on sale** and **restored on sale cancellation and sale return**.
- **Purchases increase stock** and update the supplier's payable ledger.
- **Purchase returns reduce stock** and offset the supplier payable.
- **Unique invoice numbers** are generated race-safely (daily sequence, e.g. `INV-260204-0001`), backed by a `number_sequences` table with row locking.
- **All financial writes run in DB transactions** (`DB::transaction`), so partial failures roll back cleanly.
- **Duplicate submissions are rejected** through a unique `client_token` on sales, purchases, and expenses.
- **Credit sales require a customer.** A sale with a remaining due and no customer is rejected.
- **Profit uses actual purchase cost** recorded on the sale item (`cost_total`), not the current catalog price.
- **History is preserved.** Cancelling a sale does not delete it; payments remain for audit, and the status changes to `cancelled`.
- **Overpayment is recorded as change**, and `paid_amount` is capped at the grand total.
- **Sale cancellation only restores stock for items not already returned**, avoiding double restoration.
- **Activity logging** records important create/update/delete/login/logout events.

---

## Project Structure

```
app/
├── Http/
│   ├── Controllers/        # Thin controllers per module
│   ├── Middleware/         # Active user, security headers, timezone
│   └── Requests/           # Form Requests (login, user, product)
├── Models/                 # Eloquent models with relations and casts
├── Providers/              # AppServiceProvider (gate, view composers)
├── Services/               # Business logic (sale, purchase, returns, stock, cash, reports)
└── Support/                # DocumentNumber generator, helpers
database/
├── migrations/             # All schema migrations
└── seeders/                # Roles/permissions, settings, core, admin, demo data
resources/
├── css/app.css             # Bootstrap theme, POS, receipt, print styles
├── js/app.js               # Bootstrap, Alpine, Chart.js, Tom Select bootstrap
└── views/                  # Blade views grouped by module + components/layouts
routes/web.php              # All web routes with permission middleware
tests/Feature/              # Business-flow and CRUD feature tests
```

### Key services

| Service | Responsibility |
|---|---|
| `SaleService` | Create/cancel sales, totals, stock, ledger, payments |
| `SaleReturnService` | Validate returns, restore stock, refund/offset dues |
| `PurchaseService` | Receive purchases, stock, supplier ledger, payments |
| `PurchaseReturnService` | Validate returns, reduce stock, offset payables |
| `StockService` | Increase/decrease/adjust stock with movement audit |
| `CashRegisterService` | Open/close registers, cash in/out |
| `DocumentNumber` | Race-safe daily document numbers |
| `DashboardService` | Dashboard KPIs and chart data |
| `ReportService` | Report queries and aggregates |

---

## Testing

The suite uses SQLite in-memory (`phpunit.xml`) so it never touches your MySQL data.

```powershell
php artisan test
```

Coverage includes:

- Authentication and guest redirection
- All 42+ authenticated pages render successfully
- Sale totals (subtotal, tax, discount, profit, change)
- Stock reduction on sale and restoration on cancel/return
- Duplicate client-token rejection
- Credit sale validation and customer balance updates
- Sale returns (partial quantities, over-return rejection, due offset)
- Purchase stock increase, supplier ledger, partial payment
- Purchase return stock reduction and payable offset
- POS checkout JSON endpoint (success, unknown product, guest auth)
- Admin CRUD: categories, expense categories, payment methods, warehouses, expenses, incomes, users, roles

Run a specific suite:

```powershell
php artisan test --filter=SaleFlowTest
php artisan test --filter=PurchaseFlowTest
php artisan test --filter=PosCheckoutTest
php artisan test --filter=AdminCrudTest
php artisan test --filter=SmokeTest
```

---

## Database Backup & Restore

### Backup (MySQL / WAMP)

Using the WAMP MySQL binary:

```powershell
& "C:\wamp64\bin\mysql\mysql9.1.0\bin\mysqldump.exe" `
  -u root `
  --routines --triggers --single-transaction `
  pos_system > "C:\backups\pos_system_$(Get-Date -Format yyyyMMdd_HHmmss).sql"
```

If `mysqldump` is on your PATH:

```powershell
mysqldump -u root --routines --triggers --single-transaction pos_system > pos_system.sql
```

### Restore

```powershell
& "C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root pos_system < "C:\backups\pos_system_20260101_120000.sql"
```

### Restore into a fresh database

```sql
CREATE DATABASE pos_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then run the `mysql ... pos_system < backup.sql` command above.

### Included backup

A pristine backup of the freshly seeded database is included at:

```
database/backups/pos_system_seed_20261204.sql
```

Restore it after creating an empty `pos_system` database:

```powershell
& "C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root pos_system < "database\backups\pos_system_seed_20261204.sql"
```

### Application backup checklist

Back up these together for a complete restore:

1. MySQL database (`pos_system`)
2. `.env` (contains app key and DB credentials)
3. `storage/app/public` (product images, logos)
4. `public/build` (compiled assets) — can also be rebuilt with `npm run build`

### Automated daily backup (optional)

Create `backup-pos.bat`:

```bat
@echo off
set STAMP=%date:~10,4%%date:~4,2%%date:~7,2%_%time:~0,2%%time:~3,2%
"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysqldump.exe" -u root --routines --triggers --single-transaction pos_system > "C:\backups\pos_system_%STAMP%.sql"
```

Schedule it with Windows **Task Scheduler**.

---

## Configuration Reference

Settings are managed under **Administration → Settings** and stored in the `settings` table.

| Group | Keys |
|---|---|
| General | `company_name`, `company_email`, `company_phone`, `company_address`, `company_website`, `company_logo`, `app_name`, `currency`, `currency_symbol`, `currency_position`, `timezone`, `date_format` |
| Invoice | `invoice_prefix`, `purchase_prefix`, `invoice_footer` |
| Tax | `tax_rate` |
| POS | `default_payment_method`, `receipt_size`, `pos_show_product_images`, `pos_keyboard_shortcuts`, `receipt_show_logo` |
| Notification | `low_stock_notify` |
| Security | `session_timeout` |

Supported currencies: **BDT (৳)**, USD ($), EUR (€), GBP (£), INR (₹).

Receipt width supports **58 mm** and **80 mm** thermal printers.

---

## Security Notes

- CSRF protection is enabled on all state-changing forms.
- All user input is validated with Laravel validation / Form Requests.
- Eloquent parameter binding prevents SQL injection.
- Blade auto-escaping prevents XSS; raw HTML is not rendered from user input.
- Passwords are hashed with bcrypt.
- Login is rate-limited; inactive users are blocked by `EnsureUserIsActive` middleware.
- Sensitive routes are protected by `auth` + Spatie permission middleware.
- Security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, etc.) are added by `SecurityHeaders` middleware.
- File uploads validate MIME type, extension, and size.
- Mass assignment is guarded by explicit `$fillable` arrays on every model.
- Audit logging records key actions with user, IP, and user agent.
- Never commit `.env` or database dumps to version control.

Before going live:

1. Set `APP_ENV=production` and `APP_DEBUG=false`.
2. Change all default passwords.
3. Set a strong `APP_KEY` (`php artisan key:generate`).
4. Point `APP_URL` to the real domain and enable HTTPS.
5. Restrict MySQL to localhost and use a dedicated DB user (not root).
6. Schedule backups and test a restore.

---

## Troubleshooting

| Symptom | Fix |
|---|---|
| 404 on every route under WAMP | Ensure the junction/alias points to the project root and `APP_URL` includes `/pos-system/public`. |
| Vite manifest not found | Run `npm run build` (or `npm run dev` during development). |
| Images not showing | Run `php artisan storage:link` and confirm `FILESYSTEM_DISK=public`. |
| `Specified key was too long` | `Schema::defaultStringLength(191)` is already set; re-run migrations on a clean DB. |
| Login redirects back with errors | Confirm the user `status` is `active` and the password matches the seeded value. |
| Barcode/QR not rendering | Enable the PHP `gd` extension in WAMP. |
| PDF export error | Ensure `barryvdh/laravel-dompdf` is installed and `storage/` is writable. |
| Tests fail with 404 | Keep `APP_URL=http://localhost` in `phpunit.xml` (test requests are not sub-path aware). |
| Permission denied on a page | Check the role's permissions under **Roles**, or log in as Super Admin. |

---

## License

This project is provided for your internal/commercial use. Third-party packages retain their own licenses (Laravel MIT, Bootstrap MIT, Spatie MIT, DomPDF LGPL, etc.).

---

## Support Checklist Before Handover

- [ ] `php artisan migrate:fresh --seed --force` completes without errors.
- [ ] `php artisan test` is green.
- [ ] `php artisan storage:link` executed.
- [ ] `npm run build` produced `public/build/manifest.json`.
- [ ] WAMP junction created and login page loads at `http://localhost/pos-system/public`.
- [ ] Default admin password changed.
- [ ] Database backup taken.
