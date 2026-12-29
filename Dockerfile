FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates git unzip libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN cp config/apache-fleettrack.conf /etc/apache2/sites-available/000-default.conf \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && composer check-platform-reqs --no-dev \
    && apache2ctl configtest
RUN printf 'display_errors=Off\nlog_errors=On\n' > "$PHP_INI_DIR/conf.d/fleettrack-production.ini"

EXPOSE 80
CMD ["apache2-foreground"]
