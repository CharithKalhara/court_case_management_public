FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    sqlite3

RUN docker-php-ext-install pdo pdo_sqlite

RUN echo "display_errors=Off" > /usr/local/etc/php/conf.d/custom.ini
RUN echo "display_startup_errors=Off" >> /usr/local/etc/php/conf.d/custom.ini
RUN echo "log_errors=On" >> /usr/local/etc/php/conf.d/custom.ini
RUN echo "error_reporting=E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED" >> /usr/local/etc/php/conf.d/custom.ini