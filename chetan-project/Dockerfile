FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install -j"$(nproc)" curl mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

ENV PORT=8080

RUN sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -i 's|<VirtualHost \*:80>|<VirtualHost *:${PORT}>|' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/campusai.conf \
    && a2enconf campusai

COPY . /var/www/html/
COPY uploads/.htaccess /usr/local/etc/campusai-uploads.htaccess
COPY campusai-entrypoint.sh /usr/local/bin/campusai-entrypoint

RUN mkdir -p /var/www/html/uploads /var/www/html/cache \
    && chown www-data:www-data /var/www/html/uploads /var/www/html/cache \
    && chmod +x /usr/local/bin/campusai-entrypoint

EXPOSE 8080

CMD ["campusai-entrypoint"]
