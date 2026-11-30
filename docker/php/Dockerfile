FROM debian:bookworm-slim

# Prebuilt PHP 8.3 + Phalcon 5 from deb.sury.org (same packages as DDEV).
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl \
    && curl -sSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb \
    && dpkg -i /tmp/debsuryorg-archive-keyring.deb \
    && echo "deb [signed-by=/usr/share/keyrings/deb.sury.org-php.gpg] https://packages.sury.org/php/ bookworm main" \
        > /etc/apt/sources.list.d/php.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        php8.3-fpm \
        php8.3-cli \
        php8.3-mysql \
        php8.3-psr \
        php8.3-phalcon5 \
        php8.3-mbstring \
        php8.3-xml \
    && sed -i 's|^listen = .*|listen = 9000|' /etc/php/8.3/fpm/pool.d/www.conf \
    && sed -i 's|^;clear_env = no|clear_env = no|' /etc/php/8.3/fpm/pool.d/www.conf \
    && sed -i 's|^;daemonize = yes|daemonize = no|' /etc/php/8.3/fpm/php-fpm.conf \
    && phpenmod -v 8.3 -s cli psr \
    && phpenmod -v 8.3 -s fpm psr \
    && phpenmod -v 8.3 -s cli phalcon \
    && phpenmod -v 8.3 -s fpm phalcon \
    && php -r 'exit(extension_loaded("psr") && extension_loaded("phalcon") ? 0 : 1);' \
    && rm -rf /var/lib/apt/lists/* /tmp/debsuryorg-archive-keyring.deb

WORKDIR /var/www/html

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
