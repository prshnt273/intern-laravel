#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"
export PORT

# Render provides PORT at runtime; update Apache listen port
if [ -n "$PORT" ]; then
  sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf 2>/dev/null || true
  sed -ri "s/:80/:${PORT}/" /etc/apache2/sites-available/000-default.conf 2>/dev/null || true
fi

# Ensure .env exists for artisan commands
if [ ! -f .env ]; then
  cp .env.example .env 2>/dev/null || true
fi

# Generate app key if missing
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "" ]; then
  echo "WARNING: APP_KEY is not set. Generating a temporary one (set APP_KEY env var for persistence)."
  php artisan key:generate --force --no-interaction || true
fi

# Clear and cache config for production
php artisan package:discover --ansi --no-interaction || true
php artisan config:clear --no-interaction || true
php artisan route:clear --no-interaction || true
php artisan view:clear --no-interaction || true

# Run migrations when DB is configured
if [ -n "$DB_HOST" ] && [ -n "$DB_DATABASE" ]; then
  echo "Running migrations..."
  php artisan migrate --force --no-interaction || echo "Migration failed (check DB env vars). Continuing startup."
fi

# Ensure a default super admin exists when env vars are provided
php artisan app:ensure-super-admin --no-interaction || echo "Super admin ensure step failed. Continuing startup."

# Storage link (safe to ignore if exists)
php artisan storage:link --no-interaction || true

exec "$@"
