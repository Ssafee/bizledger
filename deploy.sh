#!/usr/bin/env bash
# Run on the cPanel server from the project folder after every `git pull`:
#   bash deploy.sh
# If `php` on the command line is older than 8.3, name the right binary:
#   PHP=/opt/cpanel/ea-php83/root/usr/bin/php bash deploy.sh
set -euo pipefail
cd "$(dirname "$0")"

PHP="${PHP:-php}"

if ! "$PHP" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'; then
    echo "PHP 8.3 or newer is needed, but '$PHP' is $("$PHP" -r 'echo PHP_VERSION;')."
    echo "Run again with: PHP=/opt/cpanel/ea-php83/root/usr/bin/php bash deploy.sh"
    exit 1
fi

for ext in bcmath gd mbstring dom pdo_mysql; do
    "$PHP" -m | grep -qix "$ext" || { echo "Missing PHP extension: $ext (cPanel > Select PHP Version > Extensions)"; exit 1; }
done

# Composer: use the server's copy, or download composer.phar into this folder once.
if command -v composer >/dev/null 2>&1; then
    COMPOSER=("$PHP" "$(command -v composer)")
else
    if [ ! -f composer.phar ]; then
        "$PHP" -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', 'composer.phar');"
    fi
    COMPOSER=("$PHP" composer.phar)
fi

"${COMPOSER[@]}" install --no-dev --optimize-autoloader --no-interaction

if [ ! -f .env ]; then
    cp .env.production.example .env
    "$PHP" artisan key:generate --force
    echo
    echo "Created .env with a new APP_KEY. Fill in DB_DATABASE, DB_USERNAME, DB_PASSWORD"
    echo "(and MAIL_PASSWORD), then run: bash deploy.sh"
    exit 0
fi

mkdir -p storage/app/private storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache

"$PHP" artisan down --retry=30 || true
"$PHP" artisan migrate --force
"$PHP" artisan optimize:clear
"$PHP" artisan optimize
"$PHP" artisan up

echo "Deployed."
