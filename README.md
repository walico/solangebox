# ShopPane

A PHP/SQLite shop for clothing, jewelry, electronics, and hair. Designed for XAMPP.

## Open locally

1. Start Apache in XAMPP (PHP 8.2+).
2. Visit [http://localhost/solangebox/](http://localhost/solangebox/).

The first request creates `database/solange.sqlite` from `schema.sql` and seeds demo products plus an admin user.

Pretty URLs have no `.php` extension (`/cart`, `/product/gold-hoop-earrings`, `/admin/login`). Apache `mod_rewrite` must be on (XAMPP default).

## Admin

Shop admin (Kaleki demo):

- URL: [http://kaleki.localhost/solangebox/admin/login](http://kaleki.localhost/solangebox/admin/login)
- Username: `admin`
- Password: `solangebox`

Platform owner:

- URL: [http://localhost/solangebox/superadmin/login](http://localhost/solangebox/superadmin/login)
- Username: `superadmin`
- Password: `shoppane`

Change these passwords before you put the shop on a public server.

## Payments

Checkout is online-only. A sandbox payment page lets you **approve** or **fail** an order. Swap in a live gateway later by adding a class next to `app/payments/SandboxGateway.php` and changing `payment.provider` in `app/config.php`.

## Reset demo data

Delete `database/solange.sqlite` (and any `-wal` / `-shm` files) and reload the shop.

## Deploy on a cPanel subdomain

The shop already builds URLs from the request, so a subdomain at the domain root needs no code change. Locally the shop lives at `http://localhost/solangebox/`. On the subdomain, paths are `/cart`, `/admin/login`, and so on.

Use **PHP 8.5** with the `pdo_sqlite` and `sqlite3` extensions.

### 1. Create the subdomain

1. In cPanel, open **Domains** (or **Subdomains**) and create the subdomain. Example: `shop` → `shop.yourdomain.com`.
2. Set the document root to `/home/USER/solangebox/public` (replace `USER` with your cPanel username). That keeps `app/`, `database/`, and `schema.sql` outside the web root. The project lives in the home folder, not in `public_html`.
3. If the host will not let you point the document root at `public/`, use `/home/USER/solangebox` instead. The root `.htaccess` already rewrites requests into `public/`.
4. Wait until `shop.yourdomain.com` resolves. On the same cPanel account this is usually automatic.

If the page loads as a tall stack of blue icons with no layout, CSS is not loading. The document root is almost certainly `/home/USER/solangebox` instead of `.../solangebox/public`, or the hidden `.htaccess` files were not uploaded. In File Manager, enable **Show Hidden Files**, confirm both `.htaccess` files are present (one in `solangebox/` and one in `solangebox/public/`), then set the subdomain document root to `/home/USER/solangebox/public`. Check by opening `https://shop.yourdomain.com/assets/css/app.css` — you should see CSS, not a 404.

If PHP reports that it cannot open `../app/bootstrap.php`, the host is locking PHP to the document root (`open_basedir`). Move the document root up one level to `/home/USER/solangebox`.

### 2. Upload the project

Upload the project into `~/solangebox/` (`/home/USER/solangebox/`) with FTP, File Manager, or cPanel Git. Do not put it in `public_html`.

Include `app/`, `public/`, the `database/` folder, `schema.sql`, **both `.htaccess` files** (File Manager hides them unless **Show Hidden Files** is on), and `index.php`. Keep the demo product SVGs in `public/uploads/products/`.

Do not upload `.git/` or a local `database/*.sqlite` file (including `-wal` and `-shm`). The first request on the server creates a fresh database.

### 3. PHP 8.5 and extensions

In **MultiPHP Manager**, set this subdomain to **PHP 8.5**.

If 8.5 is not in the list, the host has not enabled it yet. Ask them to add PHP 8.5 for the account. Do not fall back to an older version.

In **Select PHP Version**, enable:

- `pdo_sqlite`
- `sqlite3`

Without those, the first page load fails when the shop opens SQLite.

In the MultiPHP INI Editor, set `upload_max_filesize` and `post_max_size` to at least `8M`. The app itself rejects images over 4 MB.

### 4. Permissions

The shop must be able to **create files** in two folders:

- `database/` — the first visit writes `solange.sqlite`. While the shop is running it also writes `-wal` and `-shm` next to that file.
- `public/uploads/` and `public/uploads/products/` — the admin product form saves photos here.

`755` means the folder owner can read, write, and enter it; everyone else can only read and enter. On cPanel, PHP usually runs as your account user, so you are the owner and `755` is enough. Use `775` only if the home page or an image upload fails with a “permission denied” or “unable to open database” error.

In cPanel **Terminal** or SSH, from the project folder:

```bash
cd ~/solangebox

chmod 755 database public/uploads public/uploads/products
mkdir -p database public/uploads/products
```

`mkdir -p` creates the folders if the upload missed them. It does nothing if they already exist.

To confirm:

```bash
ls -ld database public/uploads public/uploads/products
```

You should see `drwxr-xr-x` (`755`) on each line. If PHP still cannot write, widen group write:

```bash
chmod 775 database public/uploads public/uploads/products
```

Do not chmod the whole project to `777`. Leave PHP files at `644` and folders at `755` unless a write error forces `775` on the three paths above.

In **File Manager** instead of Terminal: select each folder → **Permissions** → tick owner Read, Write, Execute; tick group and world Read and Execute only (`755`).

### 5. SSL

In **SSL/TLS Status**, run AutoSSL for `shop.yourdomain.com`, then turn on **Force HTTPS Redirect** for that domain.

Pretty URLs need `mod_rewrite` (on by default). If `/cart` returns 404, the document root is wrong or `.htaccess` is being ignored.

### 6. First load and admin password

1. Open `https://shop.yourdomain.com/`. SQLite is created and seeded on that request.
2. Open `https://shop.yourdomain.com/admin/login`.
3. Log in with `admin` / `solangebox`.
4. Change that password immediately under **Admin → Settings**.
5. Update the shop name, phone, email, and address in Settings.

Do not leave the seeded password on a public subdomain. Leave `payment.provider` as `sandbox` in `app/config.php` until a live gateway is added.

### 7. Checks

- Home, shop, a product page, cart, and checkout all load.
- CSS and logos load from `/assets/css/app.css` and `/assets/images/`.
- Product images load from `/uploads/products/`.
- An admin product image upload succeeds.
- `https://shop.yourdomain.com/app/` is denied, or 404 if the document root is `public/`.
