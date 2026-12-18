# Invoicify

Client invoicing and payment monitoring system with email notifications for **Love Realty** (Tagum City, Davao del Norte).
Built for IT14/L Laboratory Exam 2 (MVP).

Love Realty sells properties on installment plans. Invoicify turns each plan into a monthly invoice schedule, tracks
what every client has paid, adds a late fee when a payment is missed, and emails clients their reminders, overdue
notices and receipts.

**Team Invoicify:** Kierk Louis Juan · Ziyad Amin · Jhon Allen Latoza · Klien Libre

**Stack:** Laravel 12 (PHP 8.3) API · React + Vite web app · MySQL 8 · Docker Compose · PHPUnit · GitHub Actions

---

## Main flow

1. **Import.** Staff uploads Love Realty's clients, properties and installment plans from an Excel/CSV file.
   Good rows are imported; bad rows are listed with their row number and the reason.
2. **Schedule.** The system creates one invoice per month for each plan and works out each client's balance.
3. **Payment.** Staff records a payment (cash, bank transfer or check). It is applied to the oldest unpaid invoice
   first, and each invoice becomes Paid, Due Soon, Overdue or Upcoming.
4. **Notify.** The system emails the client a receipt, a due-soon reminder or an overdue notice. The Owner and the
   Client can see the result in their own pages.

## User roles

| Role | Can do | Cannot do |
|---|---|---|
| **Owner** | Everything staff can, plus manage staff logins, reports and Excel export, permanently delete archived clients | |
| **Staff** (Administrative Staff) | Clients, import, record payments, invoices, notifications | Staff page, reports, permanent delete |
| **Client** | View their own invoices, payments, property and notifications in the portal | Any internal page or another client's data |

Access is enforced on the server (every API route checks the role), not only by hiding buttons.
Typing an internal URL as a client, or an owner-only URL as staff, is refused.

---

## Run it (Docker, works on a clean computer)

Requires only Docker Desktop.

```bash
docker compose up --build
```

| Service | URL |
|---|---|
| Web app (React) | http://localhost:5173 |
| API (Laravel) | http://localhost:8000 |
| MySQL | localhost:3307 (user `invoicify`, password `invoicify_secret`) |

On first start the API container waits for MySQL, creates all tables (`php artisan migrate`) and loads the Love Realty
demo data. Later starts keep your data in the `invoicify_db` volume.

**Demo logins** (password `password123` for all):

| Role | Email |
|---|---|
| Owner | `owner@loverealty.com` |
| Staff | `staff@loverealty.com` |
| Client | `maria.santos@example.com` |

```bash
docker compose down        # stop
docker compose down -v     # stop and wipe the database (fresh demo data on next start)
```

Settings have working defaults. Copy `.env.example` to `.env` to change them. Set `SEED_DEMO=false` for an empty install.

**No internet?** The system still runs from the local MySQL container, once the images have been built or pulled.
Only the map tiles and address search need internet.

### Without Docker (optional)

Needs PHP 8.2+, Composer, Node.js LTS and MySQL.

```bash
# Terminal 1: API
cd invoicify-api
cp .env.example .env            # then set your DB_* values and run: php artisan key:generate
composer install
php artisan migrate:fresh --seed --seeder=DemoSeeder
php artisan serve               # http://localhost:8000

# Terminal 2: web app
cd frontend
npm install
npm run dev                     # http://localhost:5173
```

---

## Business rules

The client's rules are written in full in [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md). In short:

- **Installments:** monthly amount x term (months), one invoice per month on the same day of the month.
- **Status** (worked out from the due date, never stored): Paid, Overdue (due date before today),
  Due Soon (due today up to 7 days ahead), Upcoming (more than 7 days ahead).
- **Payments:** applied to the oldest unpaid invoice first; a payment cannot be more than the total outstanding balance
  (installments + late fees).
- **Late fee:** if an invoice is still unpaid **more than 5 days** after its due date, a one-time fee of **5%** of
  the installment is added. The last day of the grace period is still free. Charged once per invoice.
  (`INVOICIFY_LATE_FEE_PERCENT`, `INVOICIFY_LATE_FEE_GRACE_DAYS`)
- **Import:** every row is checked on its own; bad rows are skipped and reported, and if no row is valid nothing is imported.

### Three boundary cases (each has an automated test)

| # | Input | Expected result | Test |
|---|---|---|---|
| 1 | Invoice of ₱1,000 due 2027-02-01. Payment on **2027-02-06** (due + 5 days) vs **2027-02-07** | 02-06: Paid, no fee. 02-07: ₱50.00 late fee added, status Overdue | `LateFeeTest` |
| 2 | Client owes exactly ₱3,000. Payment of **₱3,000.00** vs **₱3,000.01** | ₱3,000.00 accepted. ₱3,000.01 rejected: "Amount exceeds the outstanding balance" | `BusinessRuleBoundaryTest` |
| 3 | Invoice due **today** vs **yesterday**; due in **7** days vs **8** days | today: Due Soon. yesterday: Overdue. 7 days: Due Soon. 8 days: Upcoming | `BusinessRuleBoundaryTest` |

---

## Import file format

Upload an `.xlsx`, `.xls` or `.csv` from **Clients > Import Spreadsheet** (the page also has a template download).
Sample files are in [`docs/samples/`](docs/samples/): `sample_clients_clean.csv` (all rows valid) and
`sample_clients_messy_test.csv` (practice file with deliberate bad rows).

Columns: `First Name, Last Name, Middle Name (optional), Email, Phone, Property Name, Property Type, Total Price, Monthly Amount, Term Months, First Due Date`

---

## Tests and CI

- Tests are PHPUnit feature tests in `invoicify-api/tests/Feature/`: late fee, payment allocation, status boundaries,
  import (including the messy-file case), role boundaries and accounts.
- **GitHub Actions** (`.github/workflows/ci.yml`) runs `php artisan test` on every push and pull request.
- To run them locally: `cd invoicify-api && php artisan test`.
  Run this on your own machine, not inside the running `api` container, so the tests cannot touch the demo database.

## Project structure

```
invoicify-api/    Laravel API (models, controllers, services, migrations, tests)
frontend/         React + Vite web app
docs/             Business rules, MVP Scope Sheet, sample import files
docker-compose.yml, .github/workflows/ci.yml
```

## Git workflow

Features are built on separate branches and merged to `main` through pull requests with at least one teammate review.
User stories are GitHub Issues tracked on the project board.

## Git workflow

- Work on a branch named `feature/<name>`, never directly on `main`.
- Open a pull request into `main`.
- A teammate reviews it with a comment before it is merged.
