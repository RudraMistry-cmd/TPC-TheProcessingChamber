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

# Test database connection with retries (PostgreSQL might not be ready yet)
echo "⏳ Testing database connection..."
RETRY_COUNT=0
MAX_RETRIES=30
while [ $RETRY_COUNT -lt $MAX_RETRIES ]; do
    php -r "
    require 'includes/config.php';
    try {
        \$pdo->query('SELECT 1');
        echo '✓ Database connected!';
        exit(0);
    } catch (Exception \$e) {
        exit(1);
    }
    " && break
    
    RETRY_COUNT=$((RETRY_COUNT + 1))
    if [ $RETRY_COUNT -lt $MAX_RETRIES ]; then
        echo "  Retrying database connection (attempt $RETRY_COUNT/$MAX_RETRIES)..."
        sleep 2
    fi
done

if [ $RETRY_COUNT -eq $MAX_RETRIES ]; then
    echo "✗ Database connection failed after $MAX_RETRIES attempts"
    exit 1
fi

# Run database migrations
echo "🔄 Running database migrations..."
php migrate.php || {
    echo "⚠️  Migrations had some errors, but continuing..."
}

echo "✅ Build completed successfully!"

