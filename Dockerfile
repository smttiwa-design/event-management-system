FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libcurl4-openssl-dev \
    && docker-php-ext-install mbstring pdo_mysql curl \
    && a2enmod headers rewrite \
    && sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
      '<Directory /var/www/html>' \
      '    AllowOverride All' \
      '</Directory>' \
      '<DirectoryMatch "^/var/www/html/(database|vendor|includes|bin)(/|$)">' \
      '    Require all denied' \
      '</DirectoryMatch>' \
      'SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on' \
      'Header always set Strict-Transport-Security "max-age=31536000"' \
      > /etc/apache2/conf-available/ems.conf \
    && a2enconf ems \
    && printf '%s\n' 'display_errors=Off' 'display_startup_errors=Off' 'log_errors=On' 'expose_php=Off' 'session.use_strict_mode=1' > /usr/local/etc/php/conf.d/ems-security.ini \
    && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html/

EXPOSE 10000
