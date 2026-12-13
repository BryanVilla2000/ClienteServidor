# NODO 2 - SERVIDOR: Apache + PHP 8.1 con PDO PostgreSQL
FROM php:8.1-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers

# El DocumentRoot es public/: config, models, controllers y views NO son accesibles por HTTP
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
COPY docker/servidor/apache-servidor.conf /etc/apache2/sites-available/000-default.conf

# Ocultar versión de Apache/PHP en las cabeceras (hardening)
RUN echo "ServerTokens Prod" >> /etc/apache2/conf-available/security.conf \
    && echo "ServerSignature Off" >> /etc/apache2/conf-available/security.conf \
    && echo "expose_php = Off" > /usr/local/etc/php/conf.d/security.ini

COPY config/ /var/www/html/config/
COPY models/ /var/www/html/models/
COPY controllers/ /var/www/html/controllers/
COPY views/ /var/www/html/views/
COPY public/ /var/www/html/public/

RUN chown -R www-data:www-data /var/www/html
