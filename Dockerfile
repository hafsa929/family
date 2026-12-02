FROM php:8.2-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql zip gd \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 10000

# AdminUserSeeder آمن الآن: ينشئ المدير مرة واحدة ولا يعيد ضبط كلمة المرور
# التخزين المؤقت لا يوقف التشغيل إن فشل لأي سبب
CMD sh -c "php artisan migrate --force \
    && php artisan db:seed --class=AdminUserSeeder --force \
    && (php artisan config:cache; php artisan route:cache; php artisan view:cache; true) \
    && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"
