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

# Mail transport — Render's free plan BLOCKS outbound SMTP (25/465/587),
# so prefer an HTTPS email API when a key is configured in Render env vars.
if [ -z "${MAIL_MAILER:-}" ]; then
    if [ -n "${BREVO_API_KEY:-}" ]; then MAIL_MAILER="brevo"
    elif [ -n "${RESEND_API_KEY:-}" ]; then MAIL_MAILER="resend"
    else MAIL_MAILER="smtp"; fi
fi
echo "[entrypoint] MAIL_MAILER=${MAIL_MAILER}"
if [ "$MAIL_MAILER" = "smtp" ]; then
    echo "[entrypoint] WARNING: SMTP selected. Render free instances block SMTP ports — set BREVO_API_KEY for delivery."
fi

# APP_DEBUG — false in production (errors hidden from public, still logged)
APP_DEBUG_VAL="${APP_DEBUG:-false}"

# Write .env — all values with potential spaces MUST be double-quoted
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
printf 'SESSION_DRIVER=file\n'
printf 'SESSION_LIFETIME=120\n'
printf 'SESSION_ENCRYPT=false\n'
printf 'SESSION_SECURE_COOKIE=%s\n' "${SECURE_COOKIE}"
printf 'SESSION_SAME_SITE=lax\n'
printf 'SESSION_DOMAIN=\n'
printf 'BROADCAST_CONNECTION=log\n'
printf 'FILESYSTEM_DISK=local\n'
printf 'QUEUE_CONNECTION=sync\n'
printf 'CACHE_STORE=file\n'
printf 'MAIL_MAILER=%s\n'           "${MAIL_MAILER:-log}"
printf 'MAIL_FROM_ADDRESS="noreplychatzone@gmail.com"\n'
printf 'MAIL_FROM_NAME="Learning Curve"\n'
printf 'RESEND_API_KEY="%s"\n' "${RESEND_API_KEY:-}"
printf 'BREVO_API_KEY="%s"\n'       "${BREVO_API_KEY:-}"
printf 'FINANCE_PIN="%s"\n'         "${FINANCE_PIN:-123}"
} > .env

# APP_KEY
if [ -z "$APP_KEY" ]; then php artisan key:generate --force; fi

# PostgreSQL wait — try sslmode=require first, then prefer, until DB is ready
echo "[entrypoint] Waiting for PostgreSQL..."
i=0
DB_READY=0
while [ $i -lt 60 ]; do
    # Try sslmode=require first (Render external DB requires SSL)
    if php -r "
        try {
            \$opts = [\PDO::PGSQL_ATTR_DISABLE_PREPARES => true, \PDO::ATTR_TIMEOUT => 8];
            new PDO('pgsql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE};sslmode=require',
                    '${DB_USERNAME}','${DB_PASSWORD}', \$opts);
            exit(0);
        } catch (\Throwable \$e) {
            // Try without strict sslmode on SSL error
            if (strpos(\$e->getMessage(), 'SSL') !== false || strpos(\$e->getMessage(), 'ssl') !== false) {
                try {
                    \$opts2 = [\PDO::PGSQL_ATTR_DISABLE_PREPARES => true, \PDO::ATTR_TIMEOUT => 8];
                    new PDO('pgsql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE};sslmode=prefer',
                            '${DB_USERNAME}','${DB_PASSWORD}', \$opts2);
                    exit(0);
                } catch (\Throwable \$e2) { exit(1); }
            }
            exit(1);
        }
    " 2>/dev/null; then
        DB_READY=1
        break
    fi
    i=$((i+1)); sleep 2
done

if [ $DB_READY -eq 0 ]; then
    echo "[entrypoint] FATAL: PostgreSQL not reachable after $((i*2))s — aborting."
    echo "[entrypoint] DB_HOST=${DB_HOST} DB_PORT=${DB_PORT} DB_DATABASE=${DB_DATABASE}"
    exit 1
fi
echo "[entrypoint] PostgreSQL ready (attempt $i)"

# Migrate — run each migration step and log output
# DO NOT fall back to file session — file sessions break auth on Render (ephemeral disk)
echo "[entrypoint] Running migrations..."
set +e
MIGRATE_OUTPUT=$(php artisan migrate --force 2>&1)
MIGRATE_EXIT=$?
set -e

echo "[entrypoint] migrate output:"
echo "$MIGRATE_OUTPUT"

if [ $MIGRATE_EXIT -ne 0 ]; then
    echo "[entrypoint] WARNING: migrate failed (exit $MIGRATE_EXIT)"
    echo "[entrypoint] Keeping SESSION_DRIVER=database — file sessions break auth on Render"
    # Try migrate again with verbose output to get full error
    set +e
    php artisan migrate --force --verbose 2>&1
    set -e
else
    echo "[entrypoint] migrate OK"
fi

# Cache — wrapped safely, failure should NOT kill container
set +e

# ── Force admin@gmail.com as role=admin with password 'admin' ────────────────
echo "[entrypoint] Ensuring admin@gmail.com (role=admin, pw=admin)..."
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
        echo '[entrypoint] admin@gmail.com updated to role=admin' . PHP_EOL;
    } else {
        \Illuminate\Support\Facades\DB::table('users')->insert([
            'name' => 'Admin', 'email' => \$email, 'password' => \$hash,
            'role' => 'admin', 'is_blocked' => false,
            'created_at' => now(), 'updated_at' => now()
        ]);
        echo '[entrypoint] admin@gmail.com created with role=admin' . PHP_EOL;
    }
} catch (\Throwable \$e) {
    echo '[entrypoint] admin seed error: ' . \$e->getMessage() . PHP_EOL;
}
" 2>&1 || true

echo "[entrypoint] Running config:cache..."
php artisan config:cache 2>&1
CONFIG_EXIT=$?
if [ $CONFIG_EXIT -ne 0 ]; then
    echo "[entrypoint] WARNING: config:cache failed (exit $CONFIG_EXIT) — running without config cache"
fi

# FORCE session driver to file AFTER config:cache — overrides any cached value
echo "[entrypoint] Forcing SESSION_DRIVER=file in cached config..."
php -r "
\$f = base_path('bootstrap/cache/config.php');
if (file_exists(\$f)) {
    \$c = file_get_contents(\$f);
    \$c = preg_replace(\"/'driver' => '[^']+',/\", \"'driver' => 'file',\", \$c, 1);
    file_put_contents(\$f, \$c);
    echo 'Session driver forced to file in cached config' . PHP_EOL;
}
" 2>&1 || true

echo "[entrypoint] Running route:cache..."
php artisan route:cache 2>&1
ROUTE_EXIT=$?
if [ $ROUTE_EXIT -ne 0 ]; then
    echo "[entrypoint] WARNING: route:cache failed (exit $ROUTE_EXIT) — running without route cache"
fi

echo "[entrypoint] Running view:cache..."
php artisan view:cache 2>&1
VIEW_EXIT=$?
if [ $VIEW_EXIT -ne 0 ]; then
    echo "[entrypoint] WARNING: view:cache failed (exit $VIEW_EXIT) — running without view cache"
fi
set -e

# Permissions
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

exec "$@"
