FROM php:8.2-cli

# Telepítjük a szükséges system package-eket: git, unzip, libzip-dev
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Telepítjük a szükséges PHP extensionöket (PDO + ZIP)
RUN docker-php-ext-install pdo pdo_mysql zip

# Composer bemásolása
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Composer.json bemásolása és dependenciák telepítése
COPY composer.json .
RUN composer install --no-interaction --no-plugins --no-scripts

# PHP script bemásolása
# COPY mqtt-worker.php .

CMD ["php", "mqtt-worker.php"]
