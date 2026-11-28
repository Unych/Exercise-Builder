# Закреплённые версии Composer и PHP для воспроизводимого окружения.
FROM composer:2.8.12 AS composer
FROM php:8.3.35-fpm-bookworm

# Системные библиотеки и PHP-расширения для изображений, MySQL и экспорта архивов.
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        gd \
        pdo_mysql \
        zip \
    && rm -rf /var/lib/apt/lists/*

# Зависимости устанавливаются по lock-файлу, включая инструменты тестирования.
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# Исходники, автозагрузка и доступные www-data каталоги Laravel и Scribe.
COPY . .
RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/app/public \
        bootstrap/cache \
        public/docs \
        .scribe \
    && composer dump-autoload --optimize \
    && ln -s /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data \
        storage \
        bootstrap/cache \
        vendor \
        public/docs \
        .scribe

# Настройки PHP и стандартный запуск PHP-FPM из базового образа.
COPY php.ini /usr/local/etc/php/conf.d/php-upload.ini
CMD ["php-fpm"]
