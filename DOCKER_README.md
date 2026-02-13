# 🐳 Docker Setup - Casandra HRMS

Docker configuration untuk Casandra HRMS sudah lengkap!

## 📁 Files Created

```
casandrahrms/
├── docker-compose.yml              # Main orchestration file
├── .env.docker                     # Environment template
├── .dockerignore                   # Root ignore file
├── docker-start.sh                 # Quick start (Linux/Mac)
├── docker-start.bat                # Quick start (Windows)
├── DOCKER_GUIDE.md                 # Complete documentation
│
├── backend/
│   ├── Dockerfile                  # Backend container (PHP 8.2)
│   ├── .dockerignore               # Backend ignore file
│   └── docker/
│       └── nginx.conf              # Nginx config for PHP-FPM
│
└── frontend/
    ├── Dockerfile                  # Frontend container (Node + Nginx)
    ├── nginx.conf                  # Nginx config for Vue SPA
    └── .dockerignore               # Frontend ignore file
```

## 🚀 Quick Start

### Windows:

```bash
# Double-click atau run:
docker-start.bat
```

### Linux/Mac:

```bash
chmod +x docker-start.sh
./docker-start.sh
```

### Manual:

```bash
# 1. Setup environment
cp .env.docker .env
cp backend/env backend/.env

# 2. Edit backend/.env:
#    - Change hostname to: database
#    - Keep other settings

# 3. Build & Start
docker-compose build
docker-compose up -d

# 4. Check status
docker-compose ps
```

## 🌐 Access Points

Setelah containers berjalan:

- **Frontend UI:** http://localhost:3000
- **Backend API:** http://localhost:8080/api
- **Database:** localhost:3307 (via MySQL client)

## 📦 What's Included

### Services:

1. **Frontend** (Nginx + Vue.js)
   - Multi-stage build (Node builder + Nginx runtime)
   - Optimized production build
   - Gzip compression
   - SPA routing support
   - API proxy to backend

2. **Backend** (PHP-FPM + CodeIgniter 4)
   - PHP 8.2 Alpine (lightweight)
   - All required extensions (MySQLi, GD, Intl, etc.)
   - Composer dependencies
   - Proper permissions for writable directories

3. **Webserver** (Nginx for PHP)
   - FastCGI proxy to PHP-FPM
   - CORS headers
   - File upload support (10MB)
   - Health checks

4. **Database** (MariaDB 11.2)
   - Auto-initialize from SQL files
   - Persistent volumes
   - Health checks
   - Exposed on port 3307

### Features:

- ✅ **Health checks** untuk semua services
- ✅ **Auto-restart** on failure
- ✅ **Persistent volumes** untuk database & uploads
- ✅ **Network isolation** dengan bridge network
- ✅ **Environment-based config** via .env
- ✅ **Development mode** support (hot reload)
- ✅ **Production ready** with optimizations

## 🔧 Common Commands

```bash
# Start services
docker-compose up -d

# Stop services
docker-compose down

# View logs
docker-compose logs -f

# View specific service logs
docker-compose logs -f backend

# Restart a service
docker-compose restart backend

# Rebuild after code changes
docker-compose up -d --build

# Access backend shell
docker-compose exec backend sh

# Access database
docker-compose exec database mysql -ucasandra_user -p casandra_hrms

# Run migrations
docker-compose exec backend php spark migrate

# Check resource usage
docker stats
```

## 🛠️ Configuration

### Environment Variables (.env)

```env
# Database
DB_ROOT_PASSWORD=rootpassword123
DB_DATABASE=casandra_hrms
DB_USERNAME=casandra_user
DB_PASSWORD=casandra_pass123
DB_PORT=3307

# Ports
BACKEND_PORT=8080
FRONTEND_PORT=3000
```

### Backend Configuration (backend/.env)

```env
CI_ENVIRONMENT = production

database.default.hostname = database  # ← Important!
database.default.database = casandra_hrms
database.default.username = casandra_user
database.default.password = casandra_pass123
database.default.DBDriver = MySQLi
database.default.port = 3306
```

## 🐛 Troubleshooting

### Port already in use

```bash
# Windows
netstat -ano | findstr :3000
netstat -ano | findstr :8080

# Linux/Mac
lsof -i :3000
lsof -i :8080

# Solution: Change ports in .env
FRONTEND_PORT=3001
BACKEND_PORT=8081
```

### Database won't start

```bash
# Check logs
docker-compose logs database

# Reset database (WARNING: deletes data!)
docker-compose down -v
docker-compose up -d
```

### Permission errors

```bash
# Fix backend permissions
docker-compose exec backend chown -R www-data:www-data /var/www/html/writable
docker-compose exec backend chmod -R 755 /var/www/html/writable
```

### Frontend not loading

```bash
# Clear and rebuild
docker-compose down frontend
docker-compose build --no-cache frontend
docker-compose up -d frontend
```

## 📊 Resource Requirements

**Minimum:**
- CPU: 2 cores
- RAM: 4GB
- Disk: 10GB

**Recommended:**
- CPU: 4 cores
- RAM: 8GB
- Disk: 20GB

## 🔐 Security Notes

1. **Change default passwords** in `.env`
2. **Don't commit** `.env` to Git (.gitignore it)
3. **Use HTTPS** in production (add reverse proxy)
4. **Limit exposed ports** on production servers
5. **Regular updates:**
   ```bash
   docker-compose pull
   docker-compose up -d
   ```

## 📚 Documentation

Baca **[DOCKER_GUIDE.md](DOCKER_GUIDE.md)** untuk:
- Architecture diagram
- Development mode setup
- Production deployment
- Database backup/restore
- Monitoring setup
- Advanced configuration

## 💡 Tips

1. **Use Docker Desktop** on Windows/Mac for GUI management
2. **Monitor logs regularly:**
   ```bash
   docker-compose logs -f | grep -i error
   ```
3. **Clean up unused resources:**
   ```bash
   docker system prune -a
   ```
4. **Backup database before updates:**
   ```bash
   docker-compose exec database mysqldump -ucasandra_user -p casandra_hrms > backup.sql
   ```

## 🆘 Need Help?

1. Check [DOCKER_GUIDE.md](DOCKER_GUIDE.md) for detailed documentation
2. View logs: `docker-compose logs -f`
3. Check container status: `docker-compose ps`
4. Verify network: `docker network ls`

## ✅ Next Steps

After Docker setup:

1. **Test frontend:** Open http://localhost:3000
2. **Test backend:** curl http://localhost:8080/api/health
3. **Login:** Use your existing credentials
4. **Setup monitoring:** Consider Portainer or Grafana
5. **Configure backup:** Schedule database backups

---

**Docker setup complete! 🎉**

Aplikasi Anda sekarang berjalan di containers dan siap untuk production deployment!
