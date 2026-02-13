# 🐳 Docker Setup Guide - Casandra HRMS

Panduan lengkap untuk menjalankan Casandra HRMS menggunakan Docker.

## 📋 Prerequisites

- Docker Engine 20.10+ ([Install Docker](https://docs.docker.com/get-docker/))
- Docker Compose 2.0+ ([Install Docker Compose](https://docs.docker.com/compose/install/))
- Minimal 4GB RAM
- Minimal 10GB disk space

## 🏗️ Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    Docker Network                        │
│                                                          │
│  ┌──────────────┐    ┌──────────────┐    ┌──────────┐  │
│  │   Frontend   │    │  Webserver   │    │ Database │  │
│  │   (Nginx)    │◄───┤   (Nginx)    │◄───┤ MariaDB  │  │
│  │  Port: 3000  │    │  Port: 8080  │    │Port: 3307│  │
│  └──────────────┘    └──────┬───────┘    └──────────┘  │
│                             │                           │
│                      ┌──────▼───────┐                   │
│                      │    Backend   │                   │
│                      │   PHP-FPM    │                   │
│                      │ CodeIgniter4 │                   │
│                      └──────────────┘                   │
└─────────────────────────────────────────────────────────┘
```

## 🚀 Quick Start

### 1. Setup Environment Variables

Copy file environment template:

```bash
cp .env.docker .env
```

Edit `.env` sesuai kebutuhan:

```env
# Database
DB_ROOT_PASSWORD=your_secure_root_password
DB_DATABASE=casandra_hrms
DB_USERNAME=casandra_user
DB_PASSWORD=your_secure_password
DB_PORT=3307

# Ports
BACKEND_PORT=8080
FRONTEND_PORT=3000
```

### 2. Setup Backend Environment

Copy backend environment file:

```bash
cd backend
cp env .env
```

Edit `backend/.env` untuk Docker:

```env
CI_ENVIRONMENT = production

database.default.hostname = database
database.default.database = casandra_hrms
database.default.username = casandra_user
database.default.password = your_secure_password
database.default.DBDriver = MySQLi
database.default.DBPrefix =
database.default.port = 3306
```

### 3. Build and Start Containers

```bash
# Build images
docker-compose build

# Start services
docker-compose up -d

# Check status
docker-compose ps
```

Expected output:
```
NAME                        STATUS              PORTS
casandra-hrms-db            Up (healthy)        0.0.0.0:3307->3306/tcp
casandra-hrms-backend       Up                  9000/tcp
casandra-hrms-webserver     Up                  0.0.0.0:8080->80/tcp
casandra-hrms-frontend      Up                  0.0.0.0:3000->80/tcp
```

### 4. Initialize Database

Database akan auto-create dari SQL files di `backend/database/`.

Jika perlu manual import:

```bash
# Copy SQL file
docker cp backend/database/casandra_hrms.sql casandra-hrms-db:/tmp/

# Import
docker exec -i casandra-hrms-db mysql -uroot -p${DB_ROOT_PASSWORD} casandra_hrms < /tmp/casandra_hrms.sql
```

### 5. Access Application

- **Frontend:** http://localhost:3000
- **Backend API:** http://localhost:8080/api
- **Database:** localhost:3307

Default login credentials (jika sudah ada di database):
- Email: admin@example.com
- Password: password

## 📝 Docker Commands

### Start/Stop Services

```bash
# Start all services
docker-compose up -d

# Stop all services
docker-compose down

# Stop and remove volumes (WARNING: deletes database!)
docker-compose down -v

# Restart specific service
docker-compose restart backend
docker-compose restart frontend
```

### View Logs

```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f backend
docker-compose logs -f frontend
docker-compose logs -f database

# Last 100 lines
docker-compose logs --tail=100 backend
```

### Execute Commands

```bash
# Access backend container shell
docker-compose exec backend sh

# Access database
docker-compose exec database mysql -u${DB_USERNAME} -p${DB_PASSWORD} ${DB_DATABASE}

# Run PHP commands
docker-compose exec backend php spark migrate
docker-compose exec backend php spark db:seed

# Run Composer
docker-compose exec backend composer install
docker-compose exec backend composer update
```

### Build & Rebuild

```bash
# Rebuild specific service
docker-compose build backend
docker-compose build frontend

# Rebuild without cache
docker-compose build --no-cache

# Rebuild and restart
docker-compose up -d --build
```

## 🔧 Development Mode

Untuk development dengan hot-reload:

### Frontend Dev Mode

Modify `docker-compose.yml` untuk frontend:

```yaml
frontend:
  image: node:20-alpine
  container_name: casandra-hrms-frontend-dev
  working_dir: /app
  command: npm run dev -- --host
  volumes:
    - ./frontend:/app
    - /app/node_modules
  ports:
    - "5173:5173"
  environment:
    - VITE_API_URL=http://localhost:8080/api
```

Atau run langsung di host:

```bash
cd frontend
npm run dev
```

### Backend Dev Mode

Untuk PHP development, volumes sudah di-mount:

```yaml
volumes:
  - ./backend:/var/www/html
```

Setiap perubahan code langsung reflect tanpa rebuild.

## 📊 Database Management

### Backup Database

```bash
# Backup to file
docker-compose exec database mysqldump -u${DB_USERNAME} -p${DB_PASSWORD} ${DB_DATABASE} > backup_$(date +%Y%m%d).sql

# Backup all databases
docker-compose exec database mysqldump -uroot -p${DB_ROOT_PASSWORD} --all-databases > backup_all_$(date +%Y%m%d).sql
```

### Restore Database

```bash
# Restore from file
docker-compose exec -T database mysql -u${DB_USERNAME} -p${DB_PASSWORD} ${DB_DATABASE} < backup.sql
```

### Access Database

```bash
# Via command line
docker-compose exec database mysql -u${DB_USERNAME} -p${DB_PASSWORD} ${DB_DATABASE}

# Via external tool (e.g., DBeaver, MySQL Workbench)
Host: localhost
Port: 3307
Database: casandra_hrms
Username: casandra_user
Password: your_password
```

## 🔐 Security Best Practices

1. **Change default passwords** di `.env`
2. **Use secrets** untuk production (Docker secrets atau environment variables dari external source)
3. **Enable HTTPS** dengan reverse proxy (Nginx/Traefik)
4. **Limit network access** dengan firewall rules
5. **Regular updates** untuk Docker images:
   ```bash
   docker-compose pull
   docker-compose up -d
   ```

## 🐛 Troubleshooting

### Port already in use

```bash
# Check ports
netstat -ano | findstr :3000
netstat -ano | findstr :8080
netstat -ano | findstr :3307

# Kill process or change ports in .env
```

### Database connection failed

```bash
# Check database health
docker-compose logs database

# Verify network
docker network inspect casandrahrms_casandra-network

# Test connection
docker-compose exec backend ping database
```

### Permission denied errors

```bash
# Fix backend permissions
docker-compose exec backend chown -R www-data:www-data /var/www/html/writable
docker-compose exec backend chmod -R 755 /var/www/html/writable
```

### Frontend not building

```bash
# Clear node_modules and rebuild
docker-compose down frontend
docker-compose build --no-cache frontend
docker-compose up -d frontend
```

### View container resource usage

```bash
docker stats
```

## 🚀 Production Deployment

### Docker Compose Production

```bash
# Use production compose file
docker-compose -f docker-compose.prod.yml up -d

# Or with .env
docker-compose --env-file .env.production up -d
```

### Health Checks

```bash
# Frontend health
curl http://localhost:3000/health

# Backend health
curl http://localhost:8080/health

# Database health
docker-compose exec database mysqladmin -u${DB_USERNAME} -p${DB_PASSWORD} ping
```

### Auto-restart on failure

Already configured with `restart: unless-stopped` in docker-compose.yml

### Monitoring

Consider adding monitoring tools:
- Portainer (Docker GUI)
- Prometheus + Grafana
- ELK Stack for logs

## 📦 Container Sizes

Estimated sizes:
- **Frontend Image:** ~50MB (Alpine + Nginx)
- **Backend Image:** ~200MB (PHP 8.2 FPM Alpine + extensions)
- **MariaDB Image:** ~400MB
- **Total:** ~650MB + volumes

## 💡 Tips

1. **Use Docker Desktop** for easier management on Windows/Mac
2. **Clean up regularly:**
   ```bash
   docker system prune -a
   docker volume prune
   ```
3. **Monitor logs** regularly dengan `docker-compose logs -f`
4. **Backup database** sebelum major updates
5. **Test di staging** sebelum production deploy

## 📚 Additional Resources

- [Docker Documentation](https://docs.docker.com/)
- [Docker Compose Documentation](https://docs.docker.com/compose/)
- [CodeIgniter 4 Documentation](https://codeigniter.com/user_guide/)
- [Vue.js Documentation](https://vuejs.org/)

## 🆘 Support

Jika ada masalah:
1. Check logs: `docker-compose logs -f`
2. Check container status: `docker-compose ps`
3. Verify network: `docker network ls`
4. Rebuild containers: `docker-compose up -d --build`

---

**Happy Dockerizing! 🐳**
