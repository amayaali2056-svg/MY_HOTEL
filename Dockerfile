FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends default-mysql-client \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY grand-luxury-hotel/ /var/www/html/grand-luxury-hotel/
COPY frontend/ /var/www/html/frontend/
COPY backend/ /var/www/html/backend/
COPY docker-entrypoint.sh /usr/local/bin/hotel-entrypoint

RUN chmod +x /usr/local/bin/hotel-entrypoint \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/frontend|' /etc/apache2/sites-available/000-default.conf

ENV BASE_URL=
ENV DB_PORT=

EXPOSE 80

ENTRYPOINT ["hotel-entrypoint"]
CMD ["apache2-foreground"]
