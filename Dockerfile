FROM node:26-bookworm-slim@sha256:91800df00693b328158b9ed5ed77eb28d63afdba500fed37789eed57dc17e214 AS node
WORKDIR /src
COPY package*.json ./
RUN npm ci
FROM node AS browser
RUN npx playwright install --with-deps chromium webkit
COPY . .
FROM node AS assets
COPY . .
RUN npm run build

FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM php:8.5-fpm-alpine@sha256:5773ad51c021843cfb14c27c52b65ac090eb246ff49e46431379dee1b4cefe9c AS php
WORKDIR /srv
RUN apk add --no-cache libpq libzip && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev libzip-dev \
 && docker-php-ext-install pdo_pgsql pcntl zip \
 && apk del .build-deps \
 && rm -rf /var/lib/apt/lists/* /usr/src/php* /usr/local/include/php /usr/local/bin/phpize /usr/local/bin/php-config \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/pool.conf /usr/local/etc/php-fpm.d/zz-workers.conf
FROM php AS packages
COPY --from=composer /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache unzip
COPY composer.* ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

FROM packages AS test
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --optimize

FROM packages AS dependencies
COPY . .
RUN composer dump-autoload --no-dev --optimize

FROM php AS app
RUN apk upgrade --no-cache busybox busybox-binsh ssl_client
COPY --from=dependencies /srv/vendor vendor
COPY --from=dependencies /srv/bootstrap bootstrap
COPY app app
COPY config config
COPY database database
COPY public public
COPY resources/views resources/views
COPY routes routes
COPY storage storage
COPY artisan composer.json ./
COPY --from=assets /src/public/build public/build
RUN rm -f /usr/local/bin/pear* /usr/local/bin/pecl /usr/local/bin/phar* /usr/local/bin/docker-php-ext-* /usr/local/bin/docker-php-source && chown -R www-data:www-data storage bootstrap/cache
USER www-data
FROM nginx:stable-alpine@sha256:83cc137be6094da4a311e2882a048eb15d463ff06250f4c05dd611d27468bdce AS web
RUN apk upgrade --no-cache busybox busybox-binsh ssl_client
COPY docker/default.conf /etc/nginx/conf.d/default.conf
COPY --from=assets /src/public /srv/public
