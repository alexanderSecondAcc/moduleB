# Образ PHP 8.3 со всеми нужными расширениями для Laravel
FROM php:8.3-cli

# Системные библиотеки: GD (картинки: jpeg/png/webp + шрифты), zip, mysql
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip fonts-dejavu-core libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd pdo_mysql zip bcmath \
    && rm -rf /var/lib/apt/lists/*

# Лимиты загрузки файлов (картинки до 2 Мб, несколько штук за раз)
RUN { echo "upload_max_filesize=10M"; echo "post_max_size=64M"; echo "memory_limit=512M"; } > /usr/local/etc/php/conf.d/uploads.ini

# Composer (на случай, если папки vendor нет)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www
