# ShopPane

ShopPane is a multi-tenant PHP shop platform. The platform site runs on the apex host. Each shop runs on its own host and keeps a separate SQLite database.

Requires PHP 8.2+ with `pdo_sqlite` and `sqlite3`.

## Open locally

1. Start Apache in XAMPP.
2. Visit [http://localhost/solangebox/](http://localhost/solangebox/).
3. Open a shop such as [http://kaleki.localhost/solangebox/](http://kaleki.localhost/solangebox/).

The first request creates `storage/central.sqlite` and migrates shop databases under `storage/shops/`. Pretty URLs have no `.php` extension. Apache `mod_rewrite` must be on.

## Sign in

- Platform login: [http://localhost/solangebox/login](http://localhost/solangebox/login)
- Superadmin: [http://localhost/solangebox/superadmin/login](http://localhost/solangebox/superadmin/login)
- Shop admin: `http://{slug}.localhost/solangebox/admin/login`

A fresh install writes a one-time superadmin password to `storage/setup-password.txt`. Change it after the first sign-in and delete that file. Do not commit passwords.

Password reset links are written to `storage/mail.log` while `mail.driver` is `log`. They are never shown on the forgot-password page.

## Data layout

- `storage/central.sqlite` — shops, plans, billing, audit log, superadmin users
- `storage/shops/{slug}.sqlite` — one catalog and order database per shop
- `storage/mail.log` — outbound mail while the log driver is on
- `storage/app.log` — application errors
- `storage/backups/` — timestamped SQLite copies from the backup script
- `public/uploads/` — product images

## Payments and mail

Checkout and subscription invoices use the sandbox gateway until live keys are added.

PayChangu keys live in `app/config.php` or `app/config.local.php` under `paychangu`. Shop-level keys can also be saved in shop admin Settings. Webhook routes:

- `/webhooks/paychangu/order`
- `/webhooks/paychangu/billing`

Mail defaults to the log driver. Set `mail.driver` to `smtp` and fill `mail.smtp` when a mailbox is ready.

## Backups

```bash
/opt/lampp/bin/php scripts/backup.php
```

The script uses SQLite `VACUUM INTO` so copies stay consistent while the app is running.

## Packages and shop modules

Each package stores module keys in `plans.features_json`. Superadmin can edit the feature matrix under Packages & Plans, and grant or revoke a module for one shop. Shop owners upgrade from Billing. Features unlock after the prorated upgrade invoice is paid.

Starter includes Orders, Customers, and Discounts. Growth adds POS and Shipping. Enterprise adds Finance and advanced reports.

## Demo data

```bash
HTTP_HOST=localhost /opt/lampp/bin/php scripts/seed-demo.php --shop=kaleki
HTTP_HOST=localhost /opt/lampp/bin/php scripts/seed-demo.php --shop=kaleki --remove
```

The seeder only adds rows marked as demo (`DEMO-` SKUs, `@demo.shoppane.local` emails, `note=demo`). Remove deletes those rows and leaves live shop data in place.

## Tests

```bash
HTTP_HOST=localhost /opt/lampp/bin/php tests/smoke.php
```

## Production checklist

1. Copy `app/config.local.php.example` to `app/config.local.php`.
2. Set `env` to `production`.
3. Set `platform.hosts` to the apex domain and `platform.tenant_base_domain` to the same domain.
4. Point wildcard DNS `*.yourdomain.com` and the apex host at this server.
5. Issue SSL for the apex host and a wildcard certificate for shop hosts.
6. Set the document root to `public/` when the host allows it.
7. Make `storage/` and `public/uploads/` writable by PHP.
8. Put live PayChangu and SMTP values in `config.local.php`.
9. Run a backup, then sign in and change the superadmin password.
10. Confirm `/pricing`, `/terms`, `/privacy`, and `/refunds` load on the platform host.

Keep `app/`, `storage/`, and `central.sql` outside the public web root when possible. Do not upload local `.sqlite` files to production if you want a fresh install.
