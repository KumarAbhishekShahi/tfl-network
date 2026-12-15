# TFL Connect — PHP 8.3 + Apache (matches cPanel's PHP/Apache/.htaccess setup)
FROM php:8.3-apache AS base
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev mariadb-client curl unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd \
    && a2enmod rewrite headers deflate \
    && rm -rf /var/lib/apt/lists/*
# Subdomain document root = connect/ (same as cPanel)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/connect
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-tfl.ini
COPY docker/entrypoint.sh /usr/local/bin/tfl-entrypoint
RUN chmod +x /usr/local/bin/tfl-entrypoint
WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
RUN mkdir -p connect/uploads connect/config && chown -R www-data:www-data connect/uploads connect/config
ENTRYPOINT ["tfl-entrypoint"]
CMD ["apache2-foreground"]

# Dev image: adds Xdebug for step-debugging from VS Code (port 9003)
FROM base AS dev
RUN pecl install xdebug && docker-php-ext-enable xdebug
COPY docker/xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug.ini
COPY docker/dev-lan.conf /etc/apache2/conf-available/dev-lan.conf
RUN a2enconf dev-lan
