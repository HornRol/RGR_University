FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
RUN php -r 'exit(extension_loaded("mbstring") && defined("PASSWORD_ARGON2ID") ? 0 : 1);'
RUN printf '%s\n' 'display_errors=Off' 'log_errors=On' 'expose_php=Off' \
    'auto_prepend_file=/var/www/src/bootstrap.php' > /usr/local/etc/php/conf.d/rgr.ini
COPY public/ /var/www/html/
COPY src/ /var/www/src/

RUN printf '%s\n' 'RedirectMatch 302 "^/$" "/general/home/html/index.php"' > /etc/apache2/conf-available/rgr-home.conf \
    && a2enconf rgr-home
COPY scripts/init_admin.php /var/www/scripts/init_admin.php
