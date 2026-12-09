#!/bin/bash
set -e
cd /var/www/html

mkdir -p storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Clé de chiffrement : fournie par APP_KEY, sinon générée une fois et conservée dans le volume.
if [ -z "$APP_KEY" ]; then
  KEYFILE=storage/app/.app_key
  [ -s "$KEYFILE" ] || php artisan key:generate --show --no-interaction > "$KEYFILE"
  export APP_KEY="$(cat "$KEYFILE")"
fi

echo "Attente de la base de données ${DB_HOST}:${DB_PORT:-3306} ..."
ok=0
for i in $(seq 1 60); do
  if php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT")?:3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); }' 2>/dev/null; then ok=1; break; fi
  sleep 2
done
[ "$ok" = "1" ] || { echo "Base de données injoignable : vérifiez DB_HOST, le pare-feu et les identifiants."; exit 1; }

php artisan config:clear >/dev/null 2>&1 || true
ARGS=()
[ "${SEED_DEMO}" = "true" ] && ARGS+=(--demo)
[ -n "${ADMIN_EMAIL}" ] && ARGS+=("--admin-email=${ADMIN_EMAIL}")
[ -n "${ADMIN_PASSWORD}" ] && ARGS+=("--admin-password=${ADMIN_PASSWORD}")
php artisan lex:install "${ARGS[@]}" || true

php artisan config:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec docker-php-entrypoint "$@"
