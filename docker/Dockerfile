# PHP 8.3 with Apache. SQLite (pdo_sqlite) ships with the image, so no separate database container is needed.
FROM php:8.3-apache

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini" \
    && printf 'date.timezone = Europe/Warsaw\nsession.use_strict_mode = 1\n' > "$PHP_INI_DIR/conf.d/craft-shop.ini"

# Only public/ is served. Every path that is not a file goes to index.php.
RUN printf '%s\n' \
    '<VirtualHost *:80>' \
    '    DocumentRoot /var/www/html/public' \
    '    <Directory /var/www/html/public>' \
    '        AllowOverride None' \
    '        Require all granted' \
    '        FallbackResource /index.php' \
    '    </Directory>' \
    '</VirtualHost>' \
    > /etc/apache2/sites-available/000-default.conf

# The SQLite database lives in a Docker volume, not in the project folder (a mounted Windows folder handles SQLite locks badly).
RUN mkdir -p /var/lib/craft-shop && chown www-data:www-data /var/lib/craft-shop

WORKDIR /var/www/html
