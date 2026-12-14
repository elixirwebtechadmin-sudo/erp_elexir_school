# Elexirweb Tech School ERP: Super Admin (CodeIgniter 4)

The super admin panel for the Elexirweb multi-school ERP, built on **CodeIgniter 4.7** with **MySQL 8 / MariaDB 10.6+**.
The Elexirweb team (super admin, accounts, BDE, telecaller, support) uses it to onboard schools, run billing, and track sales leads.

## What's inside

| Module | What it does |
|---|---|
| **Overview** | Active schools, students, billed and overdue amounts, collections chart, lead pipeline, next and overdue receipts |
| **Schools** | Onboard a school with code, web name, logo, brand colour, package, billing cycle, session start month and its first **school admin login**. Each school page shows billing, receipts, the next receipts, admins, Default/Custom module pages and history. Suspend or activate a school. Edit billing (applies from the next receipt). |
| **Sessions** | Add sessions (2026-2027 …), choose the current one, and see each school's 12-month dates per session |
| **Subscriptions & Receipts** | Receipts created automatically on each school's billing dates (monthly / quarterly / half-yearly / yearly, with pro-rata receipts for part cycles), 18% GST, record payments (one or in bulk), printable receipt / PDF |
| **Students** | Search every school by name, admission no., permanent ID (`EWT000123`) or yearly ID (`SPS2627-0142`); a page for each student with every year, parents and siblings |
| **Packages & Billing** | Fixed-price or per-student packages, allowed cycles with a % discount or extra for each, price calculator, schools by package |
| **Leads** | BDE / telecaller pipeline (New → Won/Lost), follow-ups, notes, and **Onboard as school**, which pre-fills the school form and marks the lead Won |
| **Module types** | Add module types and set each school to the **default** page (`modules/{module}/`) or its **custom** one (`schools/{web-name}/{module}/`) |
| **Users & Roles** | Platform team accounts, role permission matrix (view / create / edit / delete per module), school admins list |

How users connect: **super admin → school admin → parents**. Platform users have `users.school_id = NULL`. School admins are created with each school (`users.school_id`). Parents are `guardians` linked to children through `student_guardians`, with an optional parent login. `created_by` records who created whom.

## Requirements

- PHP 8.2+ with `intl`, `mbstring`, `mysqli`, `json`
- Composer
- MySQL 8 or MariaDB 10.6+

## Setup

```bash
git clone https://github.com/elixirwebtechadmin-sudo/erp_elexir_school.git
cd erp_elexir_school
composer install

cp env .env                 # then edit .env (see below)
php spark migrate           # creates all ERP tables
php spark db:seed StarterSeeder   # packages, modules, roles, first super admin
# or, to try it with sample data:
php spark db:seed DemoSeeder      # starter data + 10 schools, receipts, leads, students

php spark serve             # http://localhost:8080
```

`.env` settings:

```ini
CI_ENVIRONMENT = development        # production on the live server
app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = elexir_erp
database.default.username = root
database.default.password = secret
database.default.DBDriver = MySQLi

# First super admin, used by StarterSeeder
SA_EMAIL = admin@elexirweb.tech
SA_PASSWORD = "choose-a-strong-password"

# Printed on receipts (optional)
company.gstin = 27ABCDE1234F1Z5
company.paymentNote = "Bank: … · A/c … · IFSC … · UPI …"
```

**Sign in:** `/login` with `SA_EMAIL` / `SA_PASSWORD` (default `admin@elexirweb.tech` / `Admin@123`, so **change it**).
With the demo data, the team accounts are `aditi@` (Accounts), `rohit@` and `neha@` (BDE), `imran@` (Telecaller) and `kavya@elexirweb.tech` (Support), all with password `Demo@123`.

### Web server

Point the document root at **`public/`** (`public/.htaccess` is included for Apache). For Nginx:

```nginx
root /var/www/erp_elexir_school/public;
location / { try_files $uri $uri/ /index.php$is_args$args; }
```

Make `writable/` and `public/uploads/` writable by the web server.

### Daily receipts (cron)

Receipts are also created when someone first opens the panel each day, but add a cron job so they are created even when no one signs in:

```cron
0 6 * * * cd /var/www/erp_elexir_school && php spark receipts:generate >> writable/logs/receipts.log 2>&1
```

`php spark receipts:generate --date 2027-04-01` shows what would be created on a given day. It does create those receipts, so use it on a test database.

## Billing rules

- Each school's session runs 12 months from its **start month** (e.g. April → March), and is split by its **billing cycle**: 12 monthly, 4 quarterly, 2 half-yearly or 1 yearly receipt.
- A receipt is created on the first day of each cycle and is due 15 days later.
- A school joining mid-cycle, or changing its start month or cycle, gets a **pro-rata / adjustment** receipt, so no month is billed twice or skipped.
- `amount = yearly price × months ÷ 12 × (1 + cycle adjustment %)`, plus 18% GST.
- Yearly price = package price (fixed), or rate × students (per student, never below the package minimum). Students are the agreed number, or the number **enrolled** in that session.
- Suspended schools are not billed. When a school is activated again, receipts for the missed period are created.
- Each receipt stores how its amount was worked out, so changing a package never changes old receipts.

The engine is in `app/Libraries/Billing.php`.

## Security

- CSRF protection on every form (`app/Config/Filters.php`), passwords hashed with `password_hash`
- Sign-in is throttled (10 attempts a minute per IP); only active platform users can sign in
- Every page checks the role's **view** permission (`saauth:{module}` filter); create / edit / delete are checked in the controllers
- Role and status are re-checked every 5 minutes, so deactivated users are signed out and permission changes reach signed-in users
- BDE and telecaller users only see their own leads (any role with **delete** on Leads sees all)

## Project layout

```
app/
  Config/Routes.php            all routes (/login, /super-admin/…)
  Config/Company.php           details printed on receipts
  Controllers/Auth.php         sign in / out
  Controllers/SuperAdmin/      Dashboard, Schools, Sessions, Receipts, Students, Packages, Leads, Modules, Users
  Filters/SuperAdminAuth.php   login + permission filter
  Libraries/Billing.php        receipt engine
  Commands/GenerateReceipts.php   php spark receipts:generate
  Database/Sql/schema.sql      the full ERP schema (31 tables)
  Database/Migrations/         runs schema.sql
  Database/Seeds/              StarterSeeder, DemoSeeder
  Helpers/sa_helper.php        can(), inr(), icons, dates
  Views/sa/                    layout and pages
public/assets/                 Elexirweb theme, UI library (notify, confirm, DataTable), super admin CSS
```

The HTML prototypes for the school admin dashboard and parent portal are in [elexirweb-erp](https://github.com/elixirwebtechadmin-sudo/elexirweb-erp).
