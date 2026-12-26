#!/bin/sh
set -e

cd /var/www

mkdir -p /var/www/storage/app/public \
    /var/www/storage/framework/cache/data \
    /var/www/storage/framework/sessions \
    /var/www/storage/framework/views \
    /var/www/storage/logs \
    /var/www/bootstrap/cache \
    /var/www/database

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
fi

if [ ! -L /var/www/public/storage ]; then
    php artisan storage:link || true
fi

php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true
php artisan migrate --force

USER_COUNT=$(php -r '
require "/var/www/vendor/autoload.php";
$app = require "/var/www/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    echo \App\Models\User::count();
} catch (\Throwable $e) {
    echo "0";
}
' 2>/dev/null || echo "0")

if [ "$USER_COUNT" = "0" ]; then
    php artisan db:seed --force
    php artisan db:seed --class=PklSeeder --force
else
    php artisan db:seed --class=JurusanSeeder --force || true
    php artisan db:seed --class=SinkronisasiCpSeeder --force || true
    php artisan db:seed --class=PenilaianMasterSeeder --force || true
fi

php artisan optimize:clear || true

chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database

php-fpm -D
exec nginx -g "daemon off;"
