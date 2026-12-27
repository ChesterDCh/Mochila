FROM php:8.2-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    bash \
    build-base \
    autoconf \
    git \
    curl \
    wget \
    zip \
    unzip \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libxml2-dev \
    oniguruma-dev \
    libzip-dev \
    mysql-client \
    supervisor \
    ffmpeg

# Install PHP extensions
RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    ctype \
    dom \
    xml \
    zip

# Install GD extension
RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg && \
    docker-php-ext-install gd

# Install Redis extension
RUN pecl install redis && \
    docker-php-ext-enable redis

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- \
    --install-dir=/usr/local/bin \
    --filename=composer

# Install Node.js and npm
RUN apk add --no-cache nodejs npm

# Set working directory
WORKDIR /var/www/backend

# Copy php configuration
COPY docker/php/php.ini /usr/local/etc/php/php.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/php/supervisord.conf /etc/supervisor/supervisord.conf

# Copy application
COPY backend/ /var/www/backend/

# Set permissions
RUN chown -R www-data:www-data /var/www/backend && \
    chmod -R 755 /var/www/backend && \
    chmod -R 775 /var/www/backend/storage /var/www/backend/bootstrap/cache

# Install composer dependencies
RUN composer install --no-dev --optimize-autoloader

# Install npm dependencies and build assets
# Node intenta IPv6 e IPv4 a la vez ("happy eyeballs", 250 ms). Detrás de
# una VPN sin IPv6 (WireGuard) las primeras descargas de npm se quedan
# colgadas hasta ETIMEDOUT y npm aborta con "Exit handler never called!".
# Se fuerza IPv4 solo para los pasos de npm.
ARG NPM_NODE_OPTIONS="--dns-result-order=ipv4first --no-network-family-autoselection"
RUN NODE_OPTIONS="$NPM_NODE_OPTIONS" npm install && npm run build

# Expose port
EXPOSE 9000

CMD ["php-fpm"]