# Use the official Swoole image with PHP 8.3
FROM phpswoole/swoole:6.0.1-php8.3

# Set working directory
WORKDIR /var/www

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    libmcrypt-dev \
    git \
    unzip \
    && docker-php-ext-install pdo pdo_mysql sockets

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy existing application directory contents
COPY . .

# Install composer dependencies
# RUN composer install --no-interaction --optimize-autoloader

# Expose port 9501 to the outside world
EXPOSE 9501

# Command to run the application
CMD ["php", "public/server.php"]