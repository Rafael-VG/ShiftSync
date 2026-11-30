FROM php:8.3-apache

# Install PostgreSQL support.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev postgresql-client \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Use production PHP settings.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ENV PORT=10000

# Configure the public directory.
RUN sed -i 's!/var/www/html!/var/www/html/public!g' \
    /etc/apache2/sites-available/000-default.conf

# Load shift.html as the default page.
RUN printf 'ServerName localhost\n<Directory /var/www/html/public>\nDirectoryIndex shift.html\nOptions -Indexes\nRequire all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/app.conf \
    && a2enconf app

# Copy application files.
COPY public/ /var/www/html/public/
COPY classes/ /var/www/html/classes/
COPY database/ /var/www/html/database/

# Configure the startup script.
COPY docker-entrypoint.sh /usr/local/bin/shiftsync-entrypoint
RUN chmod +x /usr/local/bin/shiftsync-entrypoint

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/shiftsync-entrypoint"]

CMD ["apache2-foreground"]