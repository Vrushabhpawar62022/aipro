#!/bin/sh
set -eu

mkdir -p /var/www/html/uploads /var/www/html/cache
cp /usr/local/etc/campusai-uploads.htaccess /var/www/html/uploads/.htaccess
chown www-data:www-data /var/www/html/uploads /var/www/html/uploads/.htaccess /var/www/html/cache

exec apache2-foreground
