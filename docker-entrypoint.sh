#!/bin/bash
set -e

echo "🚀 Starting Processing Chamber application..."

# Wait for database to be ready
echo "⏳ Waiting for database to be ready..."
max_attempts=30
attempt=0
while ! mysqladmin ping -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" --silent; do
    if [ $attempt -eq $((max_attempts-1)) ]; then
        echo "❌ Database is not ready after ${max_attempts} attempts."
        exit 1
    fi
    attempt=$((attempt+1))
    echo "  Attempt $attempt/$max_attempts..."
    sleep 1
done

echo "✅ Database is ready!"

# Create logs directory if it doesn't exist
mkdir -p /var/www/html/logs
chmod 775 /var/www/html/logs

echo "✅ Application ready!"
echo "🌐 Access the app at http://localhost"

# Execute the main command
exec "$@"
