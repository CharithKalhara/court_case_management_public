FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt update && apt install -y \
    nginx \
    php-fpm \
    php-cli \
    php-mbstring \
    php-xml \
    php-curl \
    php-sqlite3 \
    supervisor \
    && apt clean

# Copy full project
COPY . /var/www/html

# Add nginx config
COPY nginx.config /etc/nginx/sites-available/default

# Supervisor config (runs nginx + php-fpm)
RUN mkdir -p /var/log/supervisor

RUN echo "[supervisord]\n\
nodaemon=true\n\
\n\
[program:php-fpm]\n\
command=/usr/sbin/php-fpm8.1 -F\n\
autostart=true\n\
autorestart=true\n\
\n\
[program:nginx]\n\
command=/usr/sbin/nginx -g 'daemon off;'\n\
autostart=true\n\
autorestart=true" > /etc/supervisor/conf.d/supervisord.conf

# Permissions
RUN chown -R www-data:www-data /var/www/html
RUN mkdir -p /run/php && chown www-data:www-data /run/php

EXPOSE 80

CMD ["/usr/bin/supervisord"]