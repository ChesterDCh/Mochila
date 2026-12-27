#!/bin/bash

set -e

echo "Starting Laravel application setup..."

# Wait for MySQL to be ready
echo "Waiting for MySQL to be ready..."
until nc -z -v -w30 mysql 3306; do
  echo 'Waiting for MySQL...'
  sleep 1
done

echo "MySQL is ready!"

# Set Laravel environment file
if [ ! -f /var/www/backend/.env ]; then
    echo "Creating .env file..."
    cp /var/www/backend/.env.example /var/www/backend/.env
fi

# Generate APP_KEY if not set
if ! grep -q "APP_KEY=base64:" /var/www/backend/.env; then
    echo "Generating APP_KEY..."
    cd /var/www/backend && php artisan key:generate
fi

# Run migrations
echo "Running database migrations..."
cd /var/www/backend && php artisan migrate --force

# Link public storage (needed to serve uploaded videos/images)
if [ ! -L /var/www/backend/public/storage ]; then
    echo "Linking storage..."
    cd /var/www/backend && php artisan storage:link
fi

# Seed database (optional)
# cd /var/www/backend && php artisan db:seed

# Clear cache
echo "Clearing Laravel cache..."
cd /var/www/backend && php artisan config:clear
cd /var/www/backend && php artisan cache:clear
cd /var/www/backend && php artisan view:clear
cd /var/www/backend && php artisan route:clear

# Set permissions
echo "Setting permissions..."
chown -R www-data:www-data /var/www/backend
chmod -R 755 /var/www/backend
chmod -R 775 /var/www/backend/storage /var/www/backend/bootstrap/cache

echo "Setup complete! Starting PHP-FPM..."

exec php-fpm