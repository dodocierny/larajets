FROM php:8.6.0-fpm-alpine

ARG UID=1000
ARG GID=1000

ENV TZ=UTC
ENV COMPOSER_HOME=/tmp/composer

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache

# Xdebug supports PHP 8.6 from its 3.6 release; until that is published
# the image is built without it. Switch with WITH_XDEBUG=1 in .env.
ARG WITH_XDEBUG=0
RUN if [ "${WITH_XDEBUG}" = "1" ]; then install-php-extensions xdebug; fi

RUN apk add --no-cache \
        git \
        bash \
        shadow \
        tzdata

COPY app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug.ini
RUN if [ "${WITH_XDEBUG}" != "1" ]; then rm /usr/local/etc/php/conf.d/zz-xdebug.ini; fi

COPY --from=composer:2.11.3 /usr/bin/composer /usr/bin/composer

RUN git config --system --add safe.directory /var/www

RUN groupmod -g ${GID} www-data \
    && usermod -u ${UID} www-data

WORKDIR /var/www

RUN mkdir -p /var/www/vendor \
    && chown -R www-data:www-data /var/www

USER www-data

EXPOSE 9000

CMD ["php-fpm"]
