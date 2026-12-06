# Development image: everything the project needs to install, build and serve
# itself, with nothing installed on the host machine. The production image is
# the root Dockerfile (Octane + RoadRunner); this one is for local work only.
FROM php:8.5-cli-alpine

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN apk add --no-cache bash git unzip sqlite nodejs npm \
    && install-php-extensions intl zip gd bcmath pcntl sockets exif pdo_mysql pdo_sqlite redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_FUND=0 \
    COMPOSER_MEMORY_LIMIT=-1

RUN printf 'memory_limit = 512M\nupload_max_filesize = 64M\npost_max_size = 64M\n' > /usr/local/etc/php/conf.d/99-dev.ini

WORKDIR /var/www/html

COPY docker/dev/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

EXPOSE 8000

ENTRYPOINT ["entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
