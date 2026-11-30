#!/bin/sh
set -eu

mkdir -p /var/www/html/storage/cache/volt
chmod -R 777 /var/www/html/storage

exec php-fpm8.3 -F
