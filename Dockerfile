FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --ignore-scripts
COPY . .
RUN npm run build

FROM node:22-alpine AS vite-dev
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --ignore-scripts
COPY vite.config.js tailwind.config.js postcss.config.js ./

FROM php:8.3-cli-alpine
RUN apk add --no-cache \
    curl \
    zip \
    unzip \
    oniguruma-dev \
    libxml2-dev \
    sqlite-dev \
    git

RUN docker-php-ext-install \
    pdo_sqlite \
    mbstring \
    xml \
    bcmath \
    fileinfo

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-suggest 2>/dev/null || true

COPY . .
COPY --from=build /app/public/build /app/public/build
RUN rm -f bootstrap/cache/packages.php && php artisan package:discover --ansi 2>/dev/null || true

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["docker-entrypoint.sh"]
