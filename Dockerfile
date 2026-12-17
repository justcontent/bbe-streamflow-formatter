FROM php:8.4-apache

RUN printf '%s\n' \
    'ServerTokens Prod' \
    'ServerSignature Off' \
    '<Directory /var/www/html>' \
    '    Options -Indexes' \
    '</Directory>' \
    > /etc/apache2/conf-available/streamflow.conf \
    && a2enconf streamflow \
    && printf '%s\n' \
    'expose_php = Off' \
    'display_errors = Off' \
    'log_errors = On' \
    > /usr/local/etc/php/conf.d/streamflow.ini \
    && rm -rf /var/www/html/*

COPY --chown=root:root index.php /var/www/html/index.php

RUN chmod 644 /var/www/html/index.php

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/") === false ? 1 : 0);'

EXPOSE 80
