# Dockerfile
FROM php:8.2-fpm-alpine

# Install dependencies sistem
RUN apk add --no-cache \
    nginx \
    nodejs \
    npm \
    curl \
    zip \
    unzip \
    git \
    supervisor \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    libxml2-dev

# Install ekstensi PHP
RUN docker-php-ext-install \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    opcache \
    zip

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy file project
COPY . .
RUN rm -f .env

# Install dependencies Laravel
RUN composer install --optimize-autoloader --no-dev

# Build aset frontend (Vite / Tailwind)
RUN npm ci && npm run build

# Copy konfigurasi Nginx dan Supervisor
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

EXPOSE 80

# Buat folder uploads, session/cache/logs & set permission untuk www-data
RUN mkdir -p /var/www/html/public/uploads/courts \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/logs \
    && rm -f /var/www/html/bootstrap/cache/*.php \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads

CMD ["sh", "-c", "mkdir -p /var/www/html/public/uploads/courts /var/www/html/storage/logs /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/framework/cache /var/www/html/storage/app/firebase && if [ -n \"$FIREBASE_CREDENTIALS_BASE64\" ]; then echo \"$FIREBASE_CREDENTIALS_BASE64\" | base64 -d > /var/www/html/storage/app/firebase/credentials.json; fi && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads; php artisan storage:link || true; php artisan migrate --force; php artisan config:clear && php artisan cache:clear && /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf"]
