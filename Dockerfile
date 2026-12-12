FROM php:7.4-apache

# Install system dependencies and PHP extensions required by CodeIgniter & LMS
# Use archive.debian.org because Debian Bullseye (php:7.4-apache) moved EOL packages there
RUN rm -f /etc/apt/sources.list.d/* \
    && printf "deb http://archive.debian.org/debian bullseye main\ndeb http://archive.debian.org/debian-security bullseye-security main\n" > /etc/apt/sources.list \
    && apt-get -o Acquire::Check-Valid-Until=false update \
    && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        libonig-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd zip mbstring mysqli opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configure PHP for production, OPcache, & upload limits
RUN { \
        echo "variables_order = \"EGPCS\""; \
        echo "log_errors = On"; \
        echo "upload_max_filesize = 64M"; \
        echo "post_max_size = 64M"; \
        echo "memory_limit = 256M"; \
        echo "max_execution_time = 120"; \
        echo "opcache.enable = 1"; \
        echo "opcache.memory_consumption = 128"; \
        echo "opcache.max_accelerated_files = 4000"; \
        echo "opcache.validate_timestamps = 0"; \
    } > /usr/local/etc/php/conf.d/olms.ini

# Configure Apache VirtualHost with AllowOverride All for CodeIgniter .htaccess
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh && chmod +x /usr/local/bin/docker-entrypoint.sh

WORKDIR /var/www/html

# Copy application source into Apache document root
COPY Online_Learning_Management_System/ /var/www/html/

# Ensure writable directories for uploads, logs, cache, sessions, and language JSON
RUN mkdir -p /var/www/html/uploads \
        /var/www/html/application/logs \
        /var/www/html/application/cache \
        /var/www/html/ci_sessions \
    && chown -R www-data:www-data /var/www/html/uploads \
        /var/www/html/application/logs \
        /var/www/html/application/cache \
        /var/www/html/application/language \
        /var/www/html/ci_sessions

ENV CI_ENV=production

EXPOSE 10000

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
