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

# Wait for database to be ready
echo "⏳ Waiting for database connection..."
max_attempts=30
attempt=0

while ! php -r "
try {
    new PDO('mysql:host='.getenv('DB_HOST').';dbname='.getenv('DB_NAME'), 
            getenv('DB_USER'), 
            getenv('DB_PASS'));
    echo 'Database connected!';
} catch (Exception \$e) {
    throw new Exception('Database not ready');
}
" 2>/dev/null; do
    if [ $attempt -eq $((max_attempts-1)) ]; then
        echo "❌ Database connection failed after ${max_attempts} attempts"
        exit 1
    fi
    attempt=$((attempt+1))
    echo "  Attempt $attempt/$max_attempts... Retrying in 2 seconds"
    sleep 2
done

echo "✅ Build completed successfully!"
