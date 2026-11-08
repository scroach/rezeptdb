#!/bin/sh
set -e

cd /var/www/html

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    if [ -f vendor/autoload.php ]; then
        echo "==> Running Doctrine migrations"
        php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    else
        echo "==> Skipping migrations: vendor/ is missing (run 'composer install' on the host)"
    fi
fi

if [ "$#" -eq 0 ]; then
    set -- apache2-foreground
fi

exec docker-php-entrypoint "$@"
