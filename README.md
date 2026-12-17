# BizLedger

Multi-tenant invoicing for small businesses in Pakistan. A Super Admin manages companies; each company manages its own products, customers, invoices, payments and branding.

- Laravel 13, PHP 8.3 or newer, MySQL 8
- Sneat free Bootstrap 5 theme (MIT licence, see `public/assets/SNEAT-LICENSE.md`)
- Laravel Fortify for login and password reset
- `barryvdh/laravel-dompdf` for PDFs. It is pure PHP, so the server needs no extra software. Required PHP extensions: `bcmath`, `gd`, `mbstring`, `dom`, `pdo_mysql`.

## Demo logins (local development only)

| Account | Email | Password |
| --- | --- | --- |
| Super Admin | admin@bizledger.test | Admin@12345 |
| ABC Traders (company owner) | owner@abctraders.test | Owner@12345 |

These passwords are public. The seeders refuse to run when `APP_ENV=production`.

## Install

```sh
composer install
cp .env.example .env          # then set the DB_* values and APP_URL
php artisan key:generate
php artisan migrate --seed    # safe to repeat
php artisan config:cache
```

Create an empty MySQL database before migrating. No npm build is needed.

**On Laragon or any Windows Apache, keep `config:cache` on.** Apache runs PHP in threads there, and reading `.env` during parallel requests sometimes fails, which causes random logouts and 500 errors. Run `php artisan config:cache` again after every `.env` change.

If the virtual host points at the project folder instead of `public/`, the root `.htaccess` forwards requests to `public/`.

## Tests

Create an empty database called `bizledger_test`, then run `php artisan test`. The tests ignore the cached config and stop if the database name does not end in `_test`.

## Production checklist

1. Set `APP_ENV=production`, `APP_DEBUG=false`, an `https` `APP_URL`, `SESSION_SECURE_COOKIE=true`, and a database user with its own password.
2. Point the web server at `public/`.
3. Set the `MAIL_*` values. Until then, password emails are only written to `storage/logs`.
4. Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` and `php artisan optimize`.
5. Run `php artisan bizledger:create-admin` to create the first Super Admin.
6. Make `storage/` and `bootstrap/cache/` writable. Back up the database and `storage/app/private`, which holds the logos.

## How it works

- **Company isolation.** `SetCurrentCompany` takes the company from the signed-in user's membership, before any record is looked up. Every company-owned model is filtered by it (`BelongsToCompany`), and returns nothing if no company is set. Policies check ownership again.
- **Saving an invoice** (`InvoiceService`) writes the header, lines, new products and number in one transaction, with a lock per company.
- **Amounts** (`InvoiceCalculator`) use decimal strings, rounded half up to two decimals per line. Submitted totals are ignored.
- **Numbers** are given when an invoice is issued, not while it is a draft, so there are no gaps.
- **Issued invoices** cannot be edited, only cancelled. They keep the product, customer and company details from the day of issue. The logo and colours are always the current ones.
- **Last selling price** is the newest price on an issued, non-cancelled invoice, ordered by invoice date, creation time and ID.

## Routes

| Area | Paths |
| --- | --- |
| Sign in | `/login`, `/forgot-password`, `/reset-password/{token}` |
| Super Admin | `/admin/dashboard`, `/admin/companies` (list, create, view, edit, suspend), `/admin/profile` |
| Company | `/app/dashboard`, `/app/products`, `/app/customers`, `/app/invoices` (plus `/print`, `/pdf`, `/payments`), `/app/company-profile`, `/app/invoice-templates`, `/app/settings`, `/app/account` |

Run `php artisan route:list` for the full list.

## Tax: what still needs doing

- BizLedger is not connected to any provincial authority. FBR is connected only for companies that set it up (see below).
- No tax rates are included. Each company enters its own, with start and end dates, and can only use them after entering the matching registration (STRN or provincial number). Registration numbers are not verified with any authority.
- A qualified Pakistan tax practitioner should review rates, exemptions, required buyer details and invoice wording before real use.

## FBR Digital Invoicing

Built from PRAL's API specification 1.12. The automated tests use a faked gateway. **It has not been tested with a real FBR token**, so pass the sandbox scenarios before using it for real invoices.

1. Put the server's fixed public IP in `.env` as `FBR_SERVER_IP`, then run `php artisan config:cache`. FBR accepts calls only from whitelisted IPs.
2. Super Admin: open a company and turn on **FBR integration**. It is off by default.
3. Company owner: open **FBR Integration**, follow the step-by-step guide, and enter the company's own NTN and tokens.

- Tokens are encrypted with `APP_KEY`. Keep that key safe: if it changes, every company has to enter its tokens again.
- Only Sales Tax Invoices are sent. The FBR number, logo and QR code print only after FBR registers the invoice. The specification does not say what the QR code must contain, so it holds the FBR invoice number. Confirm this with PRAL.
- If FBR's answer is lost, BizLedger does not resend by itself. The user checks IRIS first, then enters the number or sends again.
- Not supported: debit and credit notes, and sale types with their own tax formula (3rd Schedule, steel, cement, mobile phones and others).

## Known limits

- One login per company. The `staff` role exists in the database and permissions, but there is no screen to add staff.
- PKR only.
- Urdu text is stored and prints from the browser, but the PDF engine does not join Urdu letters correctly. Use Print for Urdu invoices.
