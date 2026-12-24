# Task Tracker

Daily work reports for interior design and site teams. Live: https://tasktracker.anvikitsoultions.com

| Login | Can do |
| --- | --- |
| **Seller** (super admin) | Companies, monthly charge, trial days, business details, Cashfree keys, payments. Cannot open any company's reports. |
| **Company admin** | People, sites, tasks, everyone's reports, Excel download, billing |
| **Staff** | Own tasks, photos and daily report |

Every company sees only its own data (`app/Models/BelongsToCompany.php`).

## Run locally

Laravel 13, PHP 8.3, SQLite. There is no Node build; CSS and JS are plain files in `public/`.

```
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed     # demo data, only runs locally
php artisan serve
php artisan test
```

Demo logins (local only), PIN `123456`: seller `superadmin` at `/seller-login`, admin 9000000001, staff 9000000002.

## Live site

Server needs PHP 8.3 and MySQL. Copy `.env.production.example` to `.env`, fill it in, then run `bash deploy.sh`.

- First seller login, or a new password for the seller: `php artisan app:seller "Name"` (then log in at `/seller-login`)
- Browser notifications need keys, which `deploy.sh` makes once (`php artisan app:push-keys`). Never replace them: every phone would have to allow notifications again.
- Demo companies for testing: `php artisan app:demo` (new ones each time), `php artisan app:demo --remove`
- Push to `main` deploys by itself once these repository secrets exist: `SSH_HOST`, `SSH_PORT`, `SSH_USERNAME`, `SSH_PASSWORD`, `DEPLOY_PATH`.

## Payments

Cashfree orders API, the same flow as LeadDesk. The server asks Cashfree for the order's real status when the customer returns, when the webhook (`/webhooks/cashfree`, signature checked) arrives, and when Billing is opened. Time is added once per order. There is no automatic renewal.

In the Cashfree dashboard, whitelist the domain. Pages it asks for: `/pricing`, `/contact`, `/terms`, `/refund-policy`, `/privacy`.
