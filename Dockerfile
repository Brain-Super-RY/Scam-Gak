# Production Native PHP 8.4 + Apache Container (Hugging Face Spaces / Cloud Run / Docker)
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
        echo "ServerName localhost"; \
        echo "ServerTokens Prod"; \
        echo "ServerSignature Off"; \
        echo "<Directory /var/www/html/public>"; \
        echo "    Options -Indexes +FollowSymLinks"; \
        echo "    AllowOverride All"; \
        echo "    Require all granted"; \
        echo "</Directory>"; \
    } > /etc/apache2/conf-available/scamgak-security.conf \
    && a2enconf scamgak-security

# Create non-root user UID 1000 (required by Hugging Face Spaces & container security best practices)
RUN useradd -m -u 1000 user

WORKDIR /var/www/html
COPY --chown=1000:1000 . /var/www/html

# Prepare writable runtime & Apache directories for non-root UID 1000
RUN mkdir -p /var/www/html/storage/sessions \
             /var/www/html/storage/tmp \
             /var/www/html/storage/cache \
             /var/www/html/storage/logs \
             /var/run/apache2 \
             /var/lock/apache2 \
             /var/log/apache2 \
    && chown -R 1000:1000 /var/www/html/storage /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
                          /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf \
    && chmod -R 775 /var/www/html/storage /var/run/apache2 /var/lock/apache2 /var/log/apache2

# Hugging Face Spaces routes to 7860 by default; still honors runtime $PORT (e.g. Cloud Run 8080)
ENV PORT=7860
ENV APACHE_RUN_USER=user
ENV APACHE_RUN_GROUP=user
EXPOSE 7860

USER 1000

# Bind Apache to runtime $PORT before starting in foreground
CMD ["sh", "-c", "sed -ri \"s/^Listen .*/Listen ${PORT:-7860}/\" /etc/apache2/ports.conf && sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT:-7860}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
