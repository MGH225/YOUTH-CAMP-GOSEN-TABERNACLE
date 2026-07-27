FROM php:8.2-apache

# 1. Installer les dépendances système et les extensions PHP requises
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd mysqli pdo pdo_mysql \
    && a2enmod rewrite headers

# 2. Récupérer proprement Composer depuis son image officielle
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 3. Définir le dossier de travail
WORKDIR /var/www/html

# 4. Copier tous les fichiers du projet
COPY . /var/www/html/

# 5. Installer les dépendances PHP (comme Firebase JWT) via Composer
RUN composer install --no-dev --optimize-autoloader --no-interaction

# 6. Configurer Apache pour écouter STRICTEMENT sur le port 8080 (exigé par Cloud Run)
RUN sed -i 's/Listen 80/Listen 8080/g' /etc/apache2/ports.conf
RUN sed -i 's/<VirtualHost \*:80>/<VirtualHost \*:8080>/g' /etc/apache2/sites-available/000-default.conf

# 7. Ajuster les permissions pour l'utilisateur Apache
RUN chown -R www-data:www-data /var/www/html && chmod -R 755 /var/www/html

# 8. Exposer le port 8080
EXPOSE 8080