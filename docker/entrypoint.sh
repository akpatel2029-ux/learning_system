#!/bin/sh
set -e

cd /var/www/html

# DB type — always PostgreSQL (permanent external DB)
DB_CONN="pgsql"
DB_HOST="${DB_HOST:-dpg-dbv6jn8u01pc73cvlsf0-a.oregon-postgres.render.com}"
DB_PORT="${DB_PORT:-5432}"
DB_DATABASE="${DB_DATABASE:-db_mt56}"
DB_USERNAME="${DB_USERNAME:-db_mt56_user}"
DB_PASSWORD="${DB_PASSWORD:-wcDzmgoffuZJTg1exS82NK4DWv5ZhXJZ}"

# HTTPS detection
SECURE_COOKIE="false"
if echo "${APP_URL:-}" | grep -q "^https"; then SECURE_COOKIE="true"; fi

# Mail transport — Render free plan BLOCKS outbound SMTP (25/465/587)
if [ -z "${MAIL_MAILER:-}" ]; then
    if [ -n "${BREVO_API_KEY:-}" ]; then MAIL_MAILER="brevo"
    elif [ -n "${RESEND_API_KEY:-}" ]; then MAIL_MAILER="resend"
    else MAIL_MAILER="log"; fi
fi
echo "[entrypoint] MAIL_MAILER=${MAIL_MAILER}"

APP_DEBUG_VAL="${APP_DEBUG:-false}"

# Write .env
{
printf 'APP_NAME="Learning Curve"\n'
printf 'APP_ENV=production\n'
printf 'APP_KEY="%s"\n'    "${APP_KEY:-}"
printf 'APP_DEBUG=%s\n'    "${APP_DEBUG_VAL}"
printf 'APP_URL="%s"\n'    "${APP_URL:-http://localhost}"
printf 'LOG_CHANNEL=stderr\n'
printf 'LOG_LEVEL=debug\n'
printf 'DB_CONNECTION=%s\n'   "${DB_CONN}"
printf 'DB_HOST=%s\n'         "${DB_HOST}"
printf 'DB_PORT=%s\n'         "${DB_PORT}"
printf 'DB_DATABASE="%s"\n'   "${DB_DATABASE}"
printf 'DB_USERNAME="%s"\n'   "${DB_USERNAME}"
printf 'DB_PASSWORD="%s"\n'   "${DB_PASSWORD}"
printf 'DB_SSLMODE=prefer\n'
printf 'SESSION_DRIVER=database\n'
printf 'SESSION_LIFETIME=120\n'
printf 'SESSION_ENCRYPT=false\n'
printf 'SESSION_SECURE_COOKIE=%s\n' "${SECURE_COOKIE}"
printf 'SESSION_SAME_SITE=lax\n'
printf 'SESSION_DOMAIN=\n'
printf 'BROADCAST_CONNECTION=log\n'
printf 'FILESYSTEM_DISK=local\n'
printf 'QUEUE_CONNECTION=sync\n'
printf 'CACHE_STORE=file\n'
printf 'MAIL_MAILER=%s\n'           "${MAIL_MAILER}"
printf 'MAIL_FROM_ADDRESS="noreplychatzone@gmail.com"\n'
printf 'MAIL_FROM_NAME="Learning Curve"\n'
printf 'RESEND_API_KEY="%s"\n' "${RESEND_API_KEY:-}"
printf 'BREVO_API_KEY="%s"\n'       "${BREVO_API_KEY:-}"
printf 'FINANCE_PIN="%s"\n'         "${FINANCE_PIN:-123}"
} > .env

# APP_KEY
if [ -z "$APP_KEY" ]; then php artisan key:generate --force; fi

# PostgreSQL wait — sslmode=prefer (Render Alpine SSL issue workaround)
echo "[entrypoint] Waiting for PostgreSQL..."
i=0
DB_READY=0
while [ $i -lt 60 ]; do
    if php -r "
        try {
            \$opts = [\PDO::PGSQL_ATTR_DISABLE_PREPARES => true, \PDO::ATTR_TIMEOUT => 8];
            new PDO('pgsql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE};sslmode=prefer',
                    '${DB_USERNAME}','${DB_PASSWORD}', \$opts);
            exit(0);
        } catch (\Throwable \$e) { exit(1); }
    " 2>/dev/null; then
        DB_READY=1
        break
    fi
    i=$((i+1)); sleep 2
done

if [ $DB_READY -eq 0 ]; then
    echo "[entrypoint] FATAL: PostgreSQL not reachable after $((i*2))s"
    echo "[entrypoint] DB_HOST=${DB_HOST} DB_PORT=${DB_PORT} DB_DATABASE=${DB_DATABASE}"
    exit 1
fi
echo "[entrypoint] PostgreSQL ready (attempt $i)"

# Migrate (creates sessions table needed for database session driver)
echo "[entrypoint] Running migrations..."
set +e
php artisan migrate --force 2>&1
MIGRATE_EXIT=$?
set -e
echo "[entrypoint] migrate exit: $MIGRATE_EXIT"

# Ensure sessions table exists explicitly (for 419 fix)
if [ $MIGRATE_EXIT -ne 0 ]; then
    echo "[entrypoint] WARNING: migrate had errors — trying session table manually..."
    set +e
    php artisan session:table 2>&1 || true
    php artisan migrate --force 2>&1 || true
    set -e
fi

# Ensure admin user
set +e
echo "[entrypoint] Ensuring admin@gmail.com..."
php -r "
require '/var/www/html/vendor/autoload.php';
\$app = require_once '/var/www/html/bootstrap/app.php';
\$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    \$email = 'admin@gmail.com';
    \$hash  = \Illuminate\Support\Facades\Hash::make('admin');
    \$u     = \Illuminate\Support\Facades\DB::table('users')->where('email', \$email)->first();
    if (\$u) {
        \Illuminate\Support\Facades\DB::table('users')->where('email', \$email)->update([
            'name' => 'Admin', 'role' => 'admin', 'password' => \$hash,
            'is_blocked' => false, 'deleted_at' => null, 'updated_at' => now()
        ]);
        echo '[entrypoint] admin updated' . PHP_EOL;
    } else {
        \Illuminate\Support\Facades\DB::table('users')->insert([
            'name' => 'Admin', 'email' => \$email, 'password' => \$hash,
            'role' => 'admin', 'is_blocked' => false,
            'created_at' => now(), 'updated_at' => now()
        ]);
        echo '[entrypoint] admin created' . PHP_EOL;
    }
} catch (\Throwable \$e) {
    echo '[entrypoint] admin seed error: ' . \$e->getMessage() . PHP_EOL;
}
" 2>&1 || true

echo "[entrypoint] Running config:cache..."
php artisan config:cache 2>&1 || echo "[entrypoint] config:cache failed — continuing"

echo "[entrypoint] Running route:cache..."
php artisan route:cache 2>&1 || echo "[entrypoint] route:cache failed — continuing"

echo "[entrypoint] Running view:cache..."
php artisan view:cache 2>&1 || echo "[entrypoint] view:cache failed — continuing"
set -e

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

exec "$@"
