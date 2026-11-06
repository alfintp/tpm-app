#!/bin/sh
# ============================================================
# Entry point DEV: migration + bersihkan cache, lalu start PHP-FPM.
# Config/route/view TIDAK di-cache agar perubahan langsung terbaca.
# ============================================================

cd /var/www/html || exit 1

echo "=== Laravel Startup (dev) ==="

# Volume vendor biasanya sudah terisi dari image; jaga-jaga kalau kosong
if [ ! -f vendor/autoload.php ]; then
    echo "vendor kosong, menjalankan composer install..."
    composer install --no-interaction --no-scripts --prefer-dist
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# Daftar package ikut vendor saat ini (hasilnya hanya di volume bootstrap-cache)
php artisan package:discover --ansi

php artisan config:clear
php artisan route:clear
php artisan view:clear

# Jalankan migration (kalau DB belum ready, retry 3x)
echo "Running migrations..."
for i in 1 2 3; do
    php artisan migrate --force && break
    echo "DB not ready, retrying in 3s... (attempt $i/3)"
    sleep 3
done

echo "=== Starting PHP-FPM ==="
exec php-fpm
