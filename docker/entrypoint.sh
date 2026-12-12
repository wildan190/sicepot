#!/usr/bin/env sh
#
# Entrypoint container Sicepot.
# Urutan: siapkan folder writable -> tunggu MySQL -> APP_KEY ->
#         migrate -> seed (opsional) -> cache -> jalankan supervisor.
#
set -e

cd /var/www/html

log() { echo "[entrypoint] $*"; }

# ── 1. Folder writable ─────────────────────────────────────────────────────
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# ── 2. Tunggu MySQL siap ───────────────────────────────────────────────────
if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    log "Menunggu MySQL di ${DB_HOST:-mysql}:${DB_PORT:-3306} ..."
    php -r '
        $host = getenv("DB_HOST") ?: "mysql";
        $port = getenv("DB_PORT") ?: "3306";
        $user = getenv("DB_USERNAME") ?: "root";
        $pass = getenv("DB_PASSWORD") ?: "";
        for ($i = 1; $i <= 30; $i++) {
            try {
                new PDO("mysql:host={$host};port={$port}", $user, $pass);
                fwrite(STDOUT, "[entrypoint] MySQL siap.\n");
                exit(0);
            } catch (Throwable $e) {
                sleep(2);
            }
        }
        fwrite(STDERR, "[entrypoint] MySQL tidak dapat dijangkau setelah 60 detik.\n");
        exit(1);
    '
fi

# ── 3. APP_KEY ─────────────────────────────────────────────────────────────
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY="$(php artisan key:generate --show)"
    export APP_KEY
    log "PERINGATAN: APP_KEY kosong, dibuat key sementara. Set APP_KEY di Coolify agar sesi tidak ter-reset setiap restart."
fi

# ── 4. Symlink storage publik ──────────────────────────────────────────────
php artisan storage:link >/dev/null 2>&1 || true

# ── 5. Migrasi database ────────────────────────────────────────────────────
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    log "Menjalankan migrasi ..."
    php artisan migrate --force
fi

# ── 6. Seeder (idempotent, membuat role/permission & user awal) ────────────
if [ "${RUN_SEED:-false}" = "true" ]; then
    log "Menjalankan seeder ..."
    php artisan db:seed --force
fi

# ── 7. Cache config/route/view ─────────────────────────────────────────────
if [ "${CACHE_CONFIG:-true}" = "true" ]; then
    log "Membangun cache config & view ..."
    php artisan config:cache
    php artisan view:cache
    # route:cache gagal bila masih ada route berbasis Closure (mis. route "/" ),
    # jadi dibuat opsional agar container tetap start.
    php artisan route:cache || log "route:cache dilewati (masih ada route Closure)."
fi

log "Menjalankan: $*"
exec "$@"
