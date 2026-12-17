FROM php:8.2-apache

# Instal ekstensi MySQL PDO & utilitas dasar
RUN docker-php-ext-install pdo pdo_mysql \
    && apt-get update \
    && apt-get install -y --no-install-recommends qrencode \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite untuk Front Controller / Routing
RUN a2enmod rewrite

# Arahkan DocumentRoot ke /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Izinkan .htaccess di dalam public/
RUN printf '<Directory /var/www/html/public>\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/bilas.conf \
    && a2enconf bilas

# Set timezone ke WITA (Asia/Makassar)
RUN ln -snf /usr/share/zoneinfo/Asia/Makassar /etc/localtime && echo Asia/Makassar > /etc/timezone

WORKDIR /var/www/html