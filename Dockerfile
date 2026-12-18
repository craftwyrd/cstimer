FROM php:8.4-apache
COPY src/ /var/www/html/
RUN mkdir -p /var/www/data && chown -R www-data:www-data /var/www/data
ENV CSTIMER_DATA_DIR=/var/www/data
VOLUME ["/var/www/data"]
