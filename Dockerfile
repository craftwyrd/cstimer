FROM php:8.4-apache
COPY src/ /var/www/html/
RUN mkdir -p /var/www/data && chown -R www-data:www-data /var/www/data \
 && a2enmod headers \
 && printf '<FilesMatch "\\.(js|html|php)$">\nHeader set Cache-Control "no-cache"\n</FilesMatch>\n' > /etc/apache2/conf-enabled/nocache.conf
ENV CSTIMER_DATA_DIR=/var/www/data
VOLUME ["/var/www/data"]
