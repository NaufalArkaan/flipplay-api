#!/bin/sh
set -e

PORT="${PORT:-8080}"

# Sesuaikan port Apache dengan env PORT dari Skalo (default 8080)
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan folder storage & permission siap
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public/thumbnails bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Pastikan symlink public/storage aktif
if [ -d public/storage ] && [ ! -L public/storage ]; then
    rm -rf public/storage
fi
php artisan storage:link || true

# Bersihkan cache config lama agar membaca env terbaru dari Skalo
php artisan config:clear

# Jalankan migration dengan retry ringan (antisipasi DB baru bangun)
ATTEMPTS=0
until php artisan migrate --force; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge 5 ]; then
        echo "Gagal menjalankan migrate setelah 5 percobaan."
        exit 1
    fi
    echo "Menunggu koneksi database... percobaan ulang (${ATTEMPTS}/5)"
    sleep 2
done

# Jalankan seeder OTOMATIS hanya jika tabel users masih kosong (aman saat redeploy!)
USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();" 2>/dev/null || echo "1")
if [ "$USER_COUNT" = "0" ]; then
    echo "Database kosong terdeteksi -> menjalankan DatabaseSeeder..."
    php artisan db:seed --force
fi

# Cache config & route untuk performa production
php artisan config:cache
php artisan route:cache || true

echo "FlipPlay API siap berjalan di port ${PORT}..."
exec apache2-foreground
