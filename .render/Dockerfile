# 1. Gunakan image PHP-FPM resmi
FROM php:8.2-fpm

# 2. Install dependensi sistem & Nginx
RUN apt-get update && apt-get install -y \
    nginx \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    git \
    curl

# 3. Install ekstensi PHP untuk Laravel
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# 4. Ambil Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. Set folder kerja
WORKDIR /var/www

# 6. Salin kode proyek ke dalam server
COPY . .

# 7. Install library Laravel (tanpa dev tools)
RUN composer install --no-dev --optimize-autoloader

# 8. Atur izin akses folder (Penting untuk cegah Error 500)
RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# 9. Gunakan konfigurasi Nginx yang kita buat tadi
RUN rm /etc/nginx/sites-enabled/default

COPY .render/nginx.conf /etc/nginx/sites-available/laravel

RUN ln -s /etc/nginx/sites-available/laravel /etc/nginx/sites-enabled/
# 10. Jalankan Nginx dan PHP-FPM secara bersamaan
EXPOSE 80
CMD service nginx start && php-fpm