# Build Frontend Assets (Tailwind CSS)
FROM --platform=$BUILDPLATFORM node:20-alpine AS frontend-builder
WORKDIR /app

COPY package*.json ./
RUN npm ci

COPY tailwind.config.js index.php ./
COPY assets/ ./assets/
COPY views/ ./views/
COPY controllers/ ./controllers/

RUN npm run build

# Install PHP Dependencies
FROM --platform=$BUILDPLATFORM php:8.4-cli-alpine AS composer-builder
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Final Production Image
FROM dunglas/frankenphp:1-php8.4-alpine AS runner

# Enable PHP production settings
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Install PHP extensions
RUN install-php-extensions \
    pdo_pgsql \
    pdo_mysql \
    gd \
    intl \
    zip \
    opcache

WORKDIR /app

# Copy source code & Caddyfile
COPY . /app
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN mkdir -p /opt/spirit-cli \
    && mv /app/tools /app/jabodetabek /opt/spirit-cli/ \
    && ln -s /app/config /opt/spirit-cli/config \
    && ln -s /app/core /opt/spirit-cli/core \
    && ln -s /app/database /opt/spirit-cli/database \
    && ln -s /app/vendor /opt/spirit-cli/vendor \
    && rm -f /app/Caddyfile /app/tailwind.config.js /app/composer.json /app/composer.lock /app/package.json /app/package-lock.json

# Copy Tailwind CSS & Composer dependencies from previous stage
COPY --from=frontend-builder /app/assets/css/style.css /app/assets/css/style.css
COPY --from=composer-builder /app/vendor /app/vendor

# Strip cap_net_bind_service from frankenphp (required when no-new-privileges + cap_drop: ALL
# run non-root on unprivileged port 8080; otherwise Linux execve fails with EPERM),
# and enforce read-only app source for www-data with writable Caddy runtime dirs
RUN apk add --no-cache libcap-setcap \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del libcap-setcap \
    && mkdir -p /data/caddy /config/caddy \
    && chown -R root:root /app /opt/spirit-cli \
    && chmod -R a-w /app /opt/spirit-cli \
    && chown -R www-data:www-data /data /config

# FrankenPHP Configuration & Non-Root Runtime
ENV SERVER_NAME=":8080"
ENV APP_ENV="production"

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -q --spider http://127.0.0.1:8080/assets/css/style.css || exit 1

USER www-data

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
