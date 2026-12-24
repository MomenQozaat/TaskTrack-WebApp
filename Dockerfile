# ---------- Stage 1: check ----------
# Lint every PHP file. If any file has a syntax error, the build fails here
# and a broken image is never produced.
FROM php:8.3-cli AS check

WORKDIR /app

COPY src/ ./

RUN find . -name '*.php' -print0 | xargs -0 -n1 php -l


# ---------- Stage 2: runtime ----------
# Final image: PHP 8.3 + Apache. Only the checked source code is copied in;
# the CLI image from stage 1 is not part of the final image.
FROM php:8.3-apache AS runtime

WORKDIR /var/www/html

# - pdo_mysql: lets PHP talk to MySQL
# - production php.ini: hides error details from users
# - hide PHP/Apache versions and set ServerName (removes a startup warning)
RUN docker-php-ext-install pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php = Off\n' > "$PHP_INI_DIR/conf.d/zz-tasktrack.ini" \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' \
        > /etc/apache2/conf-available/tasktrack.conf \
    && a2enconf tasktrack

# Copy the code from stage 1 already owned by Apache's user
# (no extra "chown -R" layer that would duplicate the files)
COPY --from=check --chown=www-data:www-data /app/ ./

EXPOSE 80

# Container is "healthy" only when Apache and the database both respond
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1/health.php') !== false ? 0 : 1);"

# Run Apache in the foreground so the container keeps running
CMD ["apache2-foreground"]
