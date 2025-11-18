FROM php:8.1-apache

# Install dependensi sistem
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip

# Install ekstensi PHP yang dibutuhkan Laravel
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Setup working directory
WORKDIR /var/www/html

# Copy file composer ke container
COPY composer.lock composer.json ./

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Install dependensi PHP (tanpa autoloader dan script dulu)
RUN composer install --no-autoloader --no-scripts --no-interaction

# Copy semua file proyek ke container
COPY . .

# Generate autoloader setelah semua file disalin
RUN composer dump-autoload

# Salin konfigurasi virtual host Apache
COPY ./.docker/vhost.conf /etc/apache2/sites-available/000-default.conf

# Pastikan hak akses storage dan bootstrap/cache benar
RUN chown -R www-data:www-data /var/www/html/storage \
    && chown -R www-data:www-data /var/www/html/bootstrap/cache

# Expose port 80
EXPOSE 80

# Jalankan Apache
CMD ["apache2-foreground"]