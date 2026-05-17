FROM php:8.4-apache

RUN a2enmod headers rewrite

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
