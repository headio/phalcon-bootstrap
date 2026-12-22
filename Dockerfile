# The image that runs every check: PHP CLI with the Phalcon extension, the
# extensions the tests use (APCu for the annotations adapter, pcov for
# coverage) and Composer. No application code is copied in: the repo is
# mounted at /app (docker-compose.yml), so the image only changes when PHP,
# Phalcon or the extensions do.
#
# PHP_VERSION picks the PHP to test on (CI runs the whole range), so
# `PHP_VERSION=8.2 make build check` tests the oldest one supported.
ARG PHP_VERSION=8.5

FROM composer:2 AS composer

FROM php:${PHP_VERSION}-cli AS base

ARG PHALCON_VERSION=5.24.1
ARG APCU_VERSION=5.1.24
ARG PCOV_VERSION=1.0.12

# git and unzip for Composer; the -dev packages build mbstring and intl
# (php-cs-fixer and Codeception want both), dropped after the build.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends git unzip libonig-dev libicu-dev; \
    docker-php-ext-install -j"$(nproc)" mbstring intl; \
    pecl install "phalcon-${PHALCON_VERSION}" "apcu-${APCU_VERSION}" "pcov-${PCOV_VERSION}"; \
    docker-php-ext-enable phalcon apcu pcov; \
    rm -rf /tmp/pear /var/lib/apt/lists/*; \
    php -m | grep -qi '^phalcon$'

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY --from=composer /usr/bin/composer /usr/bin/composer

ENV COMPOSER_CACHE_DIR=/tmp/composer-cache \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

# For local work: the same image, with a shell as the default command.
FROM base AS dev
CMD ["bash"]
