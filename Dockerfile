# syntax=docker/dockerfile:1
# Image de l'application LexCabinet : Laravel 13 (dernière version) sur PHP 8.4 + Apache.
FROM php:8.4-apache

ARG LARAVEL_VERSION="^13.0"

RUN apt-get update && apt-get install -y --no-install-recommends git unzip curl libzip-dev libicu-dev libpng-dev libjpeg-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install pdo_mysql intl zip bcmath opcache gd \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1

WORKDIR /var/www/html
RUN rm -rf /var/www/html/* \
 && composer create-project "laravel/laravel:${LARAVEL_VERSION}" . --prefer-dist --no-interaction --no-scripts \
 && cp .env.example .env && php artisan key:generate --force \
 && sed -i "s/'timezone' => 'UTC'/'timezone' => env('APP_TIMEZONE', 'UTC')/" config/app.php

# Messages de validation FR/AR/EN (facultatif : le build continue si le paquet n'est pas compatible)
RUN (composer require laravel-lang/common --no-interaction -W && php artisan lang:add fr ar en) || echo "laravel-lang ignoré"

# Génération des factures en PDF (mPDF : gère le français, l'arabe RTL et l'anglais)
RUN composer require mpdf/mpdf --no-interaction -W

# Code de l'application (écrase la migration users, routes, modèles, vues, traductions…)
COPY src/ /var/www/html/
RUN rm -f database/factories/UserFactory.php tests/Feature/ExampleTest.php \
 && composer install --no-dev --optimize-autoloader --no-interaction \
 && rm -f .env \
 && sed -i 's#/var/www/html#/var/www/html/public#g' /etc/apache2/sites-available/000-default.conf \
 && printf 'ServerName localhost\n<Directory /var/www/html/public>\n AllowOverride All\n Require all granted\n</Directory>\n' > /etc/apache2/conf-available/lex.conf \
 && a2enconf lex

COPY docker/php.ini /usr/local/etc/php/conf.d/lex.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh && chown -R www-data:www-data storage bootstrap/cache

# Valeurs par défaut (surchargées par docker-compose / .env)
ENV APP_TIMEZONE=Africa/Casablanca APP_ENV=production APP_DEBUG=false APP_LOCALE=fr APP_FALLBACK_LOCALE=fr \
    DB_CONNECTION=mysql SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=sync LOG_CHANNEL=stderr

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s CMD curl -fs http://localhost/up || exit 1
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
