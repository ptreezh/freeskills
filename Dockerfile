# Use PHP 8.2 FPM image as base
FROM php:8.2-apache

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    cron \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . /var/www/html/

# Make sure files are owned by www-data
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && mkdir -p /var/www/html/data \
    && mkdir -p /var/www/html/cache \
    && mkdir -p /var/www/html/cache/templates \
    && mkdir -p /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/cache \
    && chown -R www-data:www-data /var/www/html/logs

# Configure Apache document root
RUN sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf

# Copy crontab file to container
COPY docker/crontab /etc/cron.d/github-fetcher

# Give execution rights on the cron job
RUN chmod 0644 /etc/cron.d/github-fetcher

# Apply cron job
RUN crontab /etc/cron.d/github-fetcher

# Create log file for cron
RUN touch /var/log/cron.log

# Expose port
EXPOSE 80

# Start both Apache and cron
CMD cron && apache2-foreground