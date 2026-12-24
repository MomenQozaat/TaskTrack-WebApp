# Base image: official PHP 8.3 with Apache web server
FROM php:8.3-apache

# Working directory (Apache document root)
WORKDIR /var/www/html

# Install the PDO MySQL extension used by the app
RUN docker-php-ext-install pdo_mysql

# Copy only the application source code (see .dockerignore)
COPY src/ /var/www/html/

# Give Apache ownership of the files
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

# Run Apache in the foreground so the container keeps running
CMD ["apache2-foreground"]
