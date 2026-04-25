# Используем официальный образ PHP с поддержкой FPM
FROM php:8.3-fpm

# Устанавливаем зависимости
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Устанавливаем необходимые расширения PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install gd pdo pdo_mysql zip

# Устанавливаем рабочую директорию
WORKDIR /var/www/html

# Устанавливаем Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Копируем файлы проекта в контейнер
COPY . /var/www/html/

# Копируем .env.example в .env, если .env не существует
RUN if [ ! -f .env ]; then cp .env.example .env; fi

# Обновляем Composer до последней версии
RUN composer self-update

# Устанавливаем зависимости Composer
RUN composer install --no-interaction --optimize-autoloader

# Выполняем Laravel-специфичные команды
RUN php artisan storage:link

# Даем права на storage и bootstrap/cache
RUN chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache
RUN chown -R www-data:www-data /var/www/html

# Открываем порт для PHP-FPM
EXPOSE 9000

CMD ["php-fpm"]
