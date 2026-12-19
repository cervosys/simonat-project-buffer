#!/usr/bin/env bash
set -e

cd /var/www/html

# Pastikan direktori writable selalu ada dan dimiliki www-data (termasuk saat mount volume)
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads/avatars

chown -R www-data:www-data storage bootstrap/cache public/uploads/avatars
chmod -R ug+rwX storage bootstrap/cache public/uploads/avatars

# Buat dan simpan APP_KEY otomatis bila belum disetel lewat env
if [ -z "${APP_KEY:-}" ]; then
    KEY_FILE="/var/www/html/storage/app/.app_key"
    if [ ! -f "$KEY_FILE" ]; then
        php -r "echo 'base64:' . base64_encode(random_bytes(32));" > "$KEY_FILE"
        chown www-data:www-data "$KEY_FILE"
        chmod 640 "$KEY_FILE"
    fi
    export APP_KEY="$(cat "$KEY_FILE")"
    echo "[SIMONAT] APP_KEY dimuat dari $KEY_FILE"
fi

# Siapkan SQLite jika memakai DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-mysql}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$SQLITE_PATH")"
    if [ ! -f "$SQLITE_PATH" ]; then
        touch "$SQLITE_PATH"
    fi
    chown www-data:www-data "$SQLITE_PATH"
fi

# Tunggu MySQL/MariaDB siap menerima koneksi sebelum menjalankan migrasi
if [ "${DB_CONNECTION:-mysql}" = "mysql" ] || [ "${DB_CONNECTION:-mysql}" = "mariadb" ]; then
    echo "[SIMONAT] Menunggu database ${DB_HOST:-db}:${DB_PORT:-3306} siap..."
    MAX_TRIES=30
    COUNT=0
    until php -r '
        $host = getenv("DB_HOST") ?: "db";
        $port = getenv("DB_PORT") ?: "3306";
        $db   = getenv("DB_DATABASE") ?: "simonat";
        $user = getenv("DB_USERNAME") ?: "simonat";
        $pass = getenv("DB_PASSWORD") ?: "";
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        COUNT=$((COUNT + 1))
        if [ "$COUNT" -ge "$MAX_TRIES" ]; then
            echo "[SIMONAT] Database tidak merespons setelah ${MAX_TRIES} percobaan." >&2
            exit 1
        fi
        sleep 2
    done
    echo "[SIMONAT] Database siap."
fi

# Jalankan migrasi yang belum tercatat (aman & idempoten dengan simonat.sql)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

# Opsional: jalankan seeder hanya jika diaktifkan eksplisit (default false karena simonat.sql sudah berisi akun awal)
if [ "${RUN_SEEDER:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

# Pastikan symlink storage tersedia bila dibutuhkan
if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Jangan gunakan config:cache agar env('IOT_API_KEY') di IoTSIMONATController tetap terbaca
php artisan config:clear --no-interaction
php artisan view:cache --no-interaction

exec "$@"
