#!/bin/bash
set -e

cd /var/www/html

if [ ! -d "vendor" ]; then
    composer install --no-interaction --no-progress --prefer-dist
fi

php yii migrate --interactive=0

exec "$@"
