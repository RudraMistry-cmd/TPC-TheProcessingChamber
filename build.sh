#!/bin/bash
set -e

echo "🚀 Building The Processing Chamber on Render..."

# Install composer dependencies
echo "📦 Installing PHP dependencies..."
composer install --no-dev --optimize-autoloader

# Set up logs directory
echo "📁 Creating logs directory..."
mkdir -p logs
chmod 755 logs

# Test database connection (supports both PostgreSQL and MySQL)
echo "⏳ Testing database connection..."
php -r "
require 'includes/config.php';
try {
    \$pdo->query('SELECT 1');
    echo '✓ Database connected!';
    exit(0);
} catch (Exception \$e) {
    echo '✗ Database connection failed: ' . \$e->getMessage();
    exit(1);
}
" || exit 1

# Run database migrations
echo "🔄 Running database migrations..."
php migrate.php || {
    echo "⚠️  Migrations had some errors, but continuing..."
}

echo "✅ Build completed successfully!"

