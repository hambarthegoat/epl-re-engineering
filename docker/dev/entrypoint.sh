#!/bin/bash
# First-run bootstrap for the development container. Every step is idempotent,
# so restarting the container is cheap and a fresh volume starts from zero.
set -e
cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

# php artisan serve re-reads .env for its child process and drops most of the
# container environment, so the values from docker-compose are written into
# .env where both the CLI and the served application will see them.
for key in APP_ENV APP_DEBUG APP_URL DB_CONNECTION DB_DATABASE SESSION_DRIVER     CACHE_STORE QUEUE_CONNECTION BROADCAST_CONNECTION MAIL_MAILER     TELESCOPE_ENABLED PULSE_ENABLED SEED_ADMIN_PASSWORD; do
    value="${!key}"
    if [ -z "$value" ]; then
        continue
    fi
    if grep -q "^${key}=" .env; then
        sed -i "s|^${key}=.*|${key}=${value}|" .env
    else
        echo "${key}=${value}" >> .env
    fi
done

if [ ! -f vendor/autoload.php ]; then
    echo "==> Installing Composer dependencies"
    composer install --no-interaction --prefer-dist --no-progress
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

if [ ! -d node_modules/.bin ]; then
    echo "==> Installing npm dependencies"
    npm ci --no-audit --no-fund
fi

# public/build/manifest.json is tracked, so its presence alone says nothing:
# build whenever a file it names is missing (a fresh clone has none of them).
if ! node -e '
    const fs = require("fs");
    const manifest = JSON.parse(fs.readFileSync("public/build/manifest.json", "utf8"));
    process.exit(Object.values(manifest).every((entry) => fs.existsSync("public/build/" + entry.file)) ? 0 : 1);
' 2>/dev/null; then
    echo "==> Building theme bundles"
    npm run build
fi

mkdir -p "$(dirname "$DB_DATABASE")"
if [ ! -f "$DB_DATABASE" ]; then
    echo "==> Creating database and seeding"
    touch "$DB_DATABASE"
    php artisan migrate --force --no-interaction
    php artisan db:seed --force --no-interaction
else
    php artisan migrate --force --no-interaction
fi

php artisan storage:link --force >/dev/null 2>&1 || true

exec "$@"
