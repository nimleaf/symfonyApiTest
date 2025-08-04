FROM php:8.2-apache

# Install dependencies and PHP extensions required by Composer
RUN echo "[INFO] Installing dependencies..." && \
    apt-get update && \
    apt-get install -y --no-install-recommends \
        git \
        curl \
        unzip \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        zlib1g-dev \
        libpq-dev \
        supervisor \
    && docker-php-ext-install zip intl mbstring opcache pdo pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Apache config
RUN a2enmod rewrite

RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /app/public|' /etc/apache2/sites-available/000-default.conf \
 && echo '<Directory /app/public>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n\
DirectoryIndex index.php index.html' >> /etc/apache2/apache2.conf

# Set working directory
WORKDIR /app

# Copy all project files first
COPY . /app

# Install PHP dependencies without dev packages
RUN composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev --no-scripts

# Copy entrypoint
COPY .docker/php/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Fix ownership after COPY
RUN mkdir -p /app/var /app/public && \
    chown -R www-data:www-data /app/var /app/public && \
    chmod -R 775 /app/var

# Expose HTTP port
EXPOSE 80

# Default command
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
