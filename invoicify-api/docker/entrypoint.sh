#!/bin/sh
# Runs every time the API container starts: wait for MySQL, create the tables, load demo data once, serve.
set -e
cd /var/www/html

echo "[invoicify] Waiting for the database and running migrations..."
tries=0
until php artisan migrate --force --no-interaction >/tmp/migrate.log 2>&1; do
  tries=$((tries + 1))
  if [ "$tries" -ge 40 ]; then
    echo "[invoicify] Database never became ready:"
    cat /tmp/migrate.log
    exit 1
  fi
  sleep 3
done
cat /tmp/migrate.log

# Load the demo (Love Realty) data only when the database has no users yet.
if [ "${SEED_DEMO:-true}" = "true" ]; then
  USERS=$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tr -dc '0-9')
  if [ "${USERS:-0}" = "0" ]; then
    echo "[invoicify] Empty database: loading demo data..."
    php artisan db:seed --class=DemoSeeder --force --no-interaction
  else
    echo "[invoicify] Database already has data: skipping demo seed."
  fi
fi

php artisan invoicify:apply-late-fees --no-interaction || true

php artisan config:clear >/dev/null 2>&1 || true

echo "[invoicify] API ready on http://localhost:8000"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
