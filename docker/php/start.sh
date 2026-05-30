#!/bin/sh
set -eu

mkdir -p /var/www/storage/app/public \
         /var/www/storage/framework/cache/data \
         /var/www/storage/framework/sessions \
         /var/www/storage/framework/views \
         /var/www/bootstrap/cache

# Recria public/ a partir do template (útil se public/ for volume)
find /var/www/public -mindepth 1 -maxdepth 1 ! -name storage -exec rm -rf {} +
cp -a /opt/public-template/. /var/www/public/

# Symlink do storage público
ln -sfn /var/www/storage/app/public /var/www/public/storage

chown -R www-data:www-data \
    /var/www/public \
    /var/www/storage \
    /var/www/bootstrap/cache

chmod -R ug+rwx \
    /var/www/storage \
    /var/www/bootstrap/cache

exec php-fpm -F