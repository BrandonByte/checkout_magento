# PHP runtime for CI: same image family Warden uses locally (PHP 8.3 + Magento extensions).
FROM wardenenv/php-fpm:8.3-magento2

# Fail the build early if an extension required by Magento is missing.
RUN for ext in bcmath gd intl pdo_mysql soap sockets xsl zip sodium; do \
        php -m | grep -qi "^${ext}$" || { echo "Missing PHP extension: ${ext}" >&2; exit 1; }; \
    done \
    && php -v

WORKDIR /var/www/html
