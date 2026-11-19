# Production Native PHP 8.4 + Apache Container (Google Cloud Run / Render / Railway)
FROM php:8.4-apache

# Install PostgreSQL client library and native PHP extensions (Supabase pgsql + MySQL + OPcache)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_pgsql pdo_mysql opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable required Apache modules (front-controller rewrite, cache expiry, gzip compression, headers)
RUN a2enmod rewrite expires deflate headers

# Apply hardened PHP production configuration
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "log_errors = On"; \
        echo "upload_max_filesize = 10M"; \
        echo "post_max_size = 12M"; \
        echo "opcache.enable = 1"; \
        echo "opcache.memory_consumption = 64"; \
        echo "opcache.interned_strings_buffer = 8"; \
        echo "opcache.max_accelerated_files = 2000"; \
        echo "opcache.validate_timestamps = 0"; \
    } > "$PHP_INI_DIR/conf.d/99-scamgak.ini"

# Point Apache DocumentRoot strictly to /var/www/html/public and hide server banner
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && { \
        echo "ServerTokens Prod"; \
        echo "ServerSignature Off"; \
        echo "<Directory /var/www/html/public>"; \
        echo "    Options -Indexes +FollowSymLinks"; \
        echo "    AllowOverride All"; \
        echo "    Require all granted"; \
        echo "</Directory>"; \
    } > /etc/apache2/conf-available/scamgak-security.conf \
    && a2enconf scamgak-security

WORKDIR /var/www/html
COPY . /var/www/html

# Ensure writable runtime directories for sessions, rate limiter, and NaiveBayes/rules caches
RUN mkdir -p /var/www/html/storage/sessions \
             /var/www/html/storage/tmp \
             /var/www/html/storage/cache \
             /var/www/html/storage/logs \
    && chown -R www-data:www-data /var/www/html/storage \
    && chmod -R 775 /var/www/html/storage

# Cloud Run / Render inject PORT dynamically (default 8080)
ENV PORT=8080
EXPOSE 8080

# Bind Apache to runtime $PORT before starting in foreground
CMD ["sh", "-c", "sed -ri \"s/^Listen .*/Listen ${PORT:-8080}/\" /etc/apache2/ports.conf && sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT:-8080}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
