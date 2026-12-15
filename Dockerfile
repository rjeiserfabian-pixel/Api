# Imagen para Render (o cualquier servicio que ejecute Docker): Apache + PHP 8.3 + las extensiones del sistema.
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libzip-dev libxml2-dev libonig-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql gd zip soap mbstring bcmath \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

# El proyecto usa .htaccess (rutas de /v1 y bloqueo de archivos sensibles); la pagina principal es /web/
RUN printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\nRedirectMatch ^/$ /web/\nServerTokens Prod\n<IfModule mod_headers.c>\n    Header always edit Location "^http://([^/:]+):[0-9]+/" "https://$1/"\n</IfModule>\nServerSignature Off\n' > /etc/apache2/conf-available/proyecto.conf \
 && a2enconf proyecto \
 && printf 'date.timezone=America/Lima\nexpose_php=Off\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/proyecto.ini

COPY . /var/www/html
COPY deploy/render/entrada.sh /usr/local/bin/entrada.sh
RUN chmod +x /usr/local/bin/entrada.sh

WORKDIR /var/www/html
EXPOSE 10000
CMD ["/usr/local/bin/entrada.sh"]
