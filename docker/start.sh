#!/bin/sh
# Container start-up (Render and any Docker host). Runs on every start, so each step is safe to repeat.
set -e
cd /var/www/html

# Apache listens on the port the host gives us (Render sets PORT; 10000 otherwise).
PORT="${PORT:-10000}"
sed -i "s/^Listen [0-9]*$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Apply new database migrations; does nothing when the database is already up to date.
php artisan migrate --force --no-interaction \
    || echo "WARNING: migrations did not run. Check the DB_* settings and that the Supabase project is not paused."

# Cache config, routes, events and views from this host's environment variables (faster pages).
php artisan optimize \
    || { echo "WARNING: php artisan optimize failed; running without caches."; php artisan optimize:clear || true; }

# Files cached above were written by root; Apache runs as www-data.
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
