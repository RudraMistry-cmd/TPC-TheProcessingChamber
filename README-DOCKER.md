# 🐳 Docker Setup Guide - The Processing Chamber

This guide explains how to run The Processing Chamber using Docker.

## Prerequisites

- Docker and Docker Compose installed on your system
- Git repository cloned locally
- Google OAuth credentials (Client ID and Secret)

## Quick Start

### 1. Clone the Repository
```bash
git clone https://github.com/RudraMistry-cmd/The-Processing-Chamber.git
cd The-Processing-Chamber
```

### 2. Set Environment Variables
```bash
# Create .env file from the example
cp .env.docker .env

# Edit .env with your actual Google OAuth credentials
# DB_HOST=db (already set for Docker)
# GOOGLE_CLIENT_ID=your_value_here
# GOOGLE_CLIENT_SECRET=your_value_here
```

### 3. Build and Run with Docker Compose
```bash
# Build the images
docker-compose build

# Start the services
docker-compose up -d

# Check logs
docker-compose logs -f web
```

### 4. Access the Application
- **Website**: http://localhost
- **MySQL**: localhost:3306
- **Credentials**: 
  - MySQL User: `app_user`
  - MySQL Password: `app_password`
  - Database: `processing_chamber`

## Services

### Web Service (PHP + Apache)
- **Image**: Built from `Dockerfile`
- **Port**: 80 (maps to container port 80)
- **Dependencies**: Depends on `db` service
- **Environment**: All variables from `.env` file

### Database Service (MySQL 8.0)
- **Image**: Official MySQL 8.0
- **Port**: 3306
- **Root Password**: `root_password`
- **App User**: `app_user` / `app_password`
- **Database**: `processing_chamber`

## Common Commands

### Start Services
```bash
docker-compose up -d
```

### Stop Services
```bash
docker-compose down
```

### View Logs
```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f web
docker-compose logs -f db
```

### Access Web Container Shell
```bash
docker-compose exec web bash
```

### Access Database
```bash
docker-compose exec db mysql -u app_user -p processing_chamber
# Password: app_password
```

### Rebuild After Code Changes
```bash
docker-compose build --no-cache
docker-compose up -d
```

### Reset Everything (Clean Slate)
```bash
docker-compose down -v  # -v removes volumes (deletes data)
docker-compose up -d
```

## Troubleshooting

### Database Connection Fails
```bash
# Check if db service is healthy
docker-compose ps

# View db logs
docker-compose logs db

# Rebuild db service
docker-compose down
docker-compose up -d --build db
```

### Port Already in Use
```bash
# Change port mapping in docker-compose.yml
# From: "80:80"
# To: "8080:80"
# Then access at http://localhost:8080
```

### Permissions Issues with Logs
```bash
docker-compose exec web chmod 775 /var/www/html/logs
```

### Clear All Data and Start Fresh
```bash
docker-compose down -v
docker system prune -a
docker-compose up -d
```

## Production Deployment

For production (e.g., Render, AWS, GCP):

1. **Replace Dockerfile MySQL** with external managed database
2. **Set environment variables** in your hosting platform
3. **Use health checks** to monitor services
4. **Enable HTTPS** with proper SSL certificates
5. **Use secrets management** for sensitive data

Example for Render:
- Deploy from GitHub
- Set environment variables in Render dashboard
- Connect to Render PostgreSQL/MySQL service
- Update `DB_HOST` to the managed database endpoint

## Docker Image Optimization

Current Dockerfile uses:
- **Base Image**: `php:8.2-apache` (slim variant)
- **Size**: ~500MB
- **Optimizations**:
  - Only required PHP extensions installed
  - Composer dependencies cached
  - Multi-stage build possible (for further optimization)

### Further Optimization
To reduce image size, you can use multi-stage builds:
```dockerfile
FROM php:8.2-apache as builder
# ... build steps ...

FROM php:8.2-apache
COPY --from=builder /app /var/www/html
```

## Support

For issues or questions:
- Check Docker logs: `docker-compose logs`
- Verify `.env` variables are set correctly
- Ensure Docker daemon is running
- Check Docker documentation: https://docs.docker.com
