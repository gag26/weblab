FROM php:8.2-apache

# mysqli is required by the canteen project. XAMPP already includes it.
RUN docker-php-ext-install mysqli

# Allow .htaccess files, same idea as XAMPP Apache.
RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf
