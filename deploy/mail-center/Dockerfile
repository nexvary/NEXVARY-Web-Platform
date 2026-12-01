FROM php:8.4.28-fpm-alpine

RUN --mount=type=secret,id=build_ca,target=/etc/ssl/certs/ca-certificates.crt apk add --no-cache libzip icu-libs \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS libzip-dev icu-dev \
    && docker-php-ext-install -j2 intl zip \
    && apk del .build-deps

RUN --mount=type=secret,id=build_ca,target=/etc/ssl/certs/ca-certificates.crt apk add --no-cache qpdf
