FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libpng-dev libxml2-dev zip unzip nodejs npm \
    && docker-php-ext-install pdo_mysql gd \
    && a2enmod rewrite

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .


RUN composer install --no-dev --optimize-autoloader \
    && npm install && npm run build \
    && chown -R www-data:www-data storage bootstrap/cache

COPY <<EOF /etc/apache2/sites-available/000-default.conf
<VirtualHost *:80>
    DocumentRoot /var/www/html/public
    <Directory /var/www/html/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
EOF

EXPOSE 80
CMD ["apache2-foreground"]
