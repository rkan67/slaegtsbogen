FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libsqlite3-dev libcurl4-openssl-dev \
    && docker-php-ext-install pdo_sqlite curl \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/slaegtsbogen
COPY bootstrap.php tree-store.php validation.php backup-cli.php config.example.php ./

COPY public/ public/
RUN mkdir -p data && chown www-data:www-data data \
    && sed -i 's|/var/www/html|/var/www/slaegtsbogen/public|g' /etc/apache2/sites-available/000-default.conf \
    && printf 'upload_max_filesize=12M\npost_max_size=14M\nmemory_limit=128M\n' > /usr/local/etc/php/conf.d/slaegtsbogen.ini
EXPOSE 80
