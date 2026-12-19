FROM php:8.3-fpm

# Install system dependencies, PHP extensions (PostgreSQL + SQLite), Nginx & Node.js 20
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    git \
    curl \
    ca-certificates \
    gnupg \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    libsqlite3-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql pdo_sqlite mbstring exif pcntl bcmath gd zip \
    && mkdir -p /etc/apt/keyrings \
    && curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor -o /etc/apt/keyrings/nodesource.gpg \
    && echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_20.x nodistro main" > /etc/apt/sources.list.d/nodesource.list \
    && apt-get update && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Copy project files (filtered by .dockerignore)
COPY . .

# Install PHP & Node dependencies and build Vite frontend assets
ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_MEMORY_LIMIT=-1
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && npm ci \
    && npm run build \
    && rm -rf node_modules /root/.npm /root/.composer

# Configure PHP-FPM, PHP upload limits, and Nginx
COPY .docker/php-uploads.ini /usr/local/etc/php/conf.d/epkl-uploads.ini
RUN printf "[www]\nclear_env = no\n" > /usr/local/etc/php-fpm.d/zz-azure.conf \
    && rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf
COPY .docker/nginx.conf /etc/nginx/sites-available/laravel
RUN ln -s /etc/nginx/sites-available/laravel /etc/nginx/sites-enabled/laravel

# Prepare Laravel directories & SQLite fallback file at /var/www/database/database.sqlite
RUN mkdir -p /var/www/storage/app/public \
    /var/www/storage/framework/cache/data \
    /var/www/storage/framework/sessions \
    /var/www/storage/framework/views \
    /var/www/storage/logs \
    /var/www/bootstrap/cache \
    /var/www/database \
    && touch /var/www/database/database.sqlite \
    && rm -f /var/www/public/hot \
    && php artisan storage:link \
    && chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database

COPY .docker/start.sh /usr/local/bin/start-azure.sh
RUN chmod +x /usr/local/bin/start-azure.sh

EXPOSE 80

CMD ["/usr/local/bin/start-azure.sh"]
