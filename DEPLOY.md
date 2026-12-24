# Deploying to cPanel (bizledger.asaanova.com)

The code comes from GitHub (`Ssafee/bizledger`). `vendor/` and `.env` are not in git: `deploy.sh` installs the first and creates the second.

## Once: first setup

### 1. PHP
cPanel > **Select PHP Version** (or **MultiPHP Manager**): choose **PHP 8.3** or newer for `bizledger.asaanova.com`. Turn on the extensions `bcmath`, `gd`, `mbstring`, `dom`, `pdo_mysql`, `fileinfo`.

### 2. Database
cPanel > **MySQL Databases**:
1. Create a database, e.g. `bizledger` (cPanel names it `cpuser_bizledger`).
2. Create a user with a strong password.
3. Add the user to the database with **ALL PRIVILEGES**.

### 3. Get the code
cPanel > **Git Version Control** > **Create**:
- Clone URL: `https://github.com/Ssafee/bizledger.git` (if the repository is private, use a GitHub personal access token in the URL or add an SSH deploy key)
- Repository path: `bizledger` (that is `/home/cpuser/bizledger`)

Or in cPanel > **Terminal**: `git clone https://github.com/Ssafee/bizledger.git ~/bizledger`

### 4. Subdomain
cPanel > **Domains** (or **Subdomains**): create or edit `bizledger.asaanova.com` and set its **Document Root** to `bizledger/public`.

If the document root cannot be changed and stays at `bizledger`, the root `.htaccess` sends every request to `public/`, so `.env` is still not reachable.

### 5. SSL
cPanel > **SSL/TLS Status** > run **AutoSSL** for `bizledger.asaanova.com`. The app sets secure cookies, so login does not work over plain `http`.

### 6. Install
cPanel > **Terminal**:

```sh
cd ~/bizledger
bash deploy.sh          # first run: installs packages, creates .env with a new APP_KEY, then stops
nano .env               # fill DB_DATABASE, DB_USERNAME, DB_PASSWORD, MAIL_PASSWORD, FBR_SERVER_IP
```

If `deploy.sh` says PHP is older than 8.3, run it as `PHP=/opt/cpanel/ea-php83/root/usr/bin/php bash deploy.sh` (use the same prefix every time).

### 7. Data: choose one

**A. Bring the existing local data** (Super Admin, ABC Traders, its invoices and logo). The files are in `deploy-data/` on the developer's computer, not in git.

1. cPanel > **phpMyAdmin** > select the new database > **Import** > `deploy-data/bizledger.sql`. Import into an empty database, before running `deploy.sh` the second time.
2. cPanel > **File Manager**: upload the contents of `deploy-data/logos/` into `bizledger/storage/app/private/logos/` (so the file ends up at `logos/1/....png`).

**B. Seed the same demo data.** After step 8, run `php artisan bizledger:seed-demo`. It creates the Super Admin and ABC Traders with the same customers, products, invoices and payments as a local `db:seed` (only the logo is missing: upload it in the company settings). Running it twice adds nothing.

**C. Start empty.** Skip the import. After step 8, run `php artisan bizledger:create-admin` to create the Super Admin. Seeders do not run in production.

### 8. Finish

```sh
bash deploy.sh          # runs migrations (nothing to do after an import) and caches config
```

Open https://bizledger.asaanova.com.

### 9. After the first login
The local accounts have public passwords (they are in README.md). Change both at once:
- Super Admin: `/admin/profile` (also change the email from `admin@bizledger.test` to a real one, otherwise password reset emails cannot arrive)
- ABC Traders owner: sign in as the owner, `/app/account`

## Every update

On your computer: commit and `git push`. Then on the server:

```sh
cd ~/bizledger && git pull && bash deploy.sh
```

(Or cPanel > Git Version Control > Manage > **Pull or Deploy** > Update from Remote, then `bash deploy.sh` in Terminal.)

`deploy.sh` puts the site in maintenance mode while it migrates. If it stops with an error, fix it and run it again; `php artisan up` brings the site back by hand.

## Keep safe
- `.env` on the server, especially `APP_KEY`. FBR tokens are encrypted with it: if it changes, every company has to enter its tokens again.
- Back up the database (cPanel > Backup) and `storage/app/private` (logos).

## If something goes wrong
- **500 error**: read `storage/logs/laravel-*.log`. After any change to `.env`, run `php artisan optimize`.
- **419 Page Expired / cannot log in**: the site is not on `https`, or `APP_URL` does not match the address in the browser.
- **Logo missing**: the logo files were not uploaded to `storage/app/private/logos/`, or `storage/` is not writable.
