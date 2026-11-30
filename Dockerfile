# --- PHP dependencies -------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# --- Front-end assets (Tailwind scans vendor pagination views, so vendor first) --
FROM node:22-alpine AS assets
WORKDIR /app
COPY --from=vendor /app /app
RUN npm ci --ignore-scripts && npm run build

# --- Runtime ------------------------------------------------------------------
FROM php:8.5-apache

# OPcache is compiled into PHP 8.5, so only its settings are needed.
RUN a2enmod rewrite \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n    AllowOverride All\n</Directory>\n' > /etc/apache2/conf-enabled/laravel.conf \
 && printf 'opcache.enable=1\nopcache.validate_timestamps=0\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/prod.ini

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint \
 && rm -rf node_modules tests \
 && mkdir -p /data \
 && chown -R www-data:www-data storage bootstrap/cache /data

ENTRYPOINT ["entrypoint"]
CMD ["apache2-foreground"]
