FROM php:8.2-apache

COPY . /var/www/html/

RUN mkdir -p /var/www/data
RUN chmod -R 777 /var/www/data

EXPOSE 80