FROM php:8.1-cli

WORKDIR /app

COPY composer.json ./

RUN curl -sS https://getcomposer.org/installer | php \
    && mv composer.phar /usr/local/bin/composer \
    && composer install

COPY . .