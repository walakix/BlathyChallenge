FROM php:8.2-apache

# Apache konfiguráció felülírása (opcionális)
COPY appsite.conf /etc/apache2/sites-available/

# Hasznos modulok bekapcsolása
RUN docker-php-ext-install mysqli pdo pdo_mysql && docker-php-ext-enable mysqli pdo pdo_mysql 

# .htaccess engedélyezés (opcionális)
RUN a2enmod rewrite

RUN a2dissite 000-default && a2ensite appsite

RUN apt update && apt -y upgrade && apt -y install unzip git curl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN composer require php-mqtt/client

# Munka könyvtár
WORKDIR /app
