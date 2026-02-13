# 🚀 INSTALLATION GUIDE - CASANDRA HRMS

## Prerequisites

Before installation, make sure you have the following installed:

### Backend Requirements
- **PHP** >= 8.1
- **Composer** (latest version)
- **MySQL** >= 5.7 or **MariaDB** >= 10.3
- **Apache** or **Nginx** web server

### Frontend Requirements
- **Node.js** >= 18.x
- **npm** >= 9.x or **yarn**

---

## 📦 Installation Steps

### 1. Clone or Download Project

```bash
cd d:\ProjectApp\casandrahrms
```

### 2. Backend Setup (CodeIgniter 4)

#### Install Dependencies

```bash
cd backend
composer install
```

#### Configure Environment

```bash
# Copy environment file
copy env .env

# Edit .env file and configure:
# - Database connection
# - JWT secret key
# - CORS settings
# - Upload settings
```

Example `.env` configuration:

```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8080'

database.default.hostname = localhost
database.default.database = casandra_hrms
database.default.username = root
database.default.password = your_password
database.default.DBDriver = MySQLi
database.default.port = 3306

JWT_SECRET_KEY = your-very-secret-key-change-this-in-production
JWT_TIME_TO_LIVE = 86400
```

#### Create Database

```bash
# Create database in MySQL
mysql -u root -p
CREATE DATABASE casandra_hrms;
exit;
```

#### Run Migrations

```bash
php spark migrate
```

#### Seed Initial Data (Optional)

```bash
php spark db:seed InitialSeeder
```

#### Start Backend Server

```bash
php spark serve
# Backend will run on http://localhost:8080
```

---

### 3. Frontend Setup (Vue 3 + PWA)

#### Install Dependencies

```bash
cd ../frontend
npm install
```

#### Configure Environment

```bash
# Edit .env file if needed
VITE_API_URL=http://localhost:8080/api
VITE_APP_NAME=Casandra HRMS
VITE_APP_VERSION=1.0.0
```

#### Download Face Recognition Models

Download face-api.js models and place them in `frontend/public/models/`:

```bash
# Create models directory
mkdir public\models

# Download from: https://github.com/justadudewhohacks/face-api.js-models
# Required models:
# - tiny_face_detector_model-weights_manifest.json
# - face_landmark_68_model-weights_manifest.json
# - face_recognition_model-weights_manifest.json
```

Or use this script:

```bash
cd public
git clone https://github.com/justadudewhohacks/face-api.js-models.git models
```

#### Start Development Server

```bash
npm run dev
# Frontend will run on http://localhost:5173
```

---

## 🏗️ Build for Production

### Backend

```bash
cd backend
# Set CI_ENVIRONMENT to production in .env
# Upload to your web server
```

### Frontend

```bash
cd frontend
npm run build
# Built files will be in dist/ folder
# Deploy to your hosting service
```

---

## 🔐 Default Credentials

After seeding the database, you can login with:

**Owner Account:**
- Username: `owner`
- Password: `owner123`

**Admin Account:**
- Username: `admin`
- Password: `admin123`

**Employee Account:**
- Username: `employee`
- Password: `employee123`

**⚠️ IMPORTANT:** Change these passwords immediately in production!

---

## 🌐 PWA Installation

### On Android/iOS:

1. Open the app in browser (Chrome/Safari)
2. Look for "Add to Home Screen" or "Install App" prompt
3. Follow the installation wizard
4. App will be installed like a native app

### Manual Installation:

1. Open browser menu (⋮)
2. Select "Install App" or "Add to Home Screen"
3. Confirm installation

---

## 📱 Push Notifications Setup

### For Web Push Notifications:

1. Generate VAPID keys:
```bash
# Install web-push
npm install -g web-push

# Generate keys
web-push generate-vapid-keys
```

2. Add keys to backend `.env`:
```ini
VAPID_PUBLIC_KEY=your-public-key
VAPID_PRIVATE_KEY=your-private-key
```

3. Request notification permission in app

---

## 🔧 Troubleshooting

### Database Connection Error
- Check MySQL service is running
- Verify database credentials in `.env`
- Ensure database exists

### Frontend API Connection Error
- Verify backend is running on http://localhost:8080
- Check VITE_API_URL in frontend `.env`
- Disable CORS temporarily for testing

### Face Recognition Not Working
- Ensure models are downloaded to `public/models/`
- Check browser console for errors
- Verify camera permissions granted

### PWA Not Installing
- Must be served over HTTPS (in production)
- Check service worker registration
- Clear browser cache and try again

---

## 📚 Additional Configuration

### Apache Virtual Host (Optional)

```apache
<VirtualHost *:80>
    ServerName casandra-hrms.local
    DocumentRoot "d:/ProjectApp/casandrahrms/backend/public"
    
    <Directory "d:/ProjectApp/casandrahrms/backend/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Nginx Configuration (Optional)

```nginx
server {
    listen 80;
    server_name casandra-hrms.local;
    root /var/www/casandrahrms/backend/public;
    
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## 🎯 Next Steps

1. ✅ Complete installation
2. ✅ Login with default credentials
3. ✅ Change default passwords
4. ✅ Configure company settings
5. ✅ Add attendance locations
6. ✅ Add departments and positions
7. ✅ Register employees
8. ✅ Configure leave types
9. ✅ Setup salary components
10. ✅ Start using the system!

---

## 🆘 Support

For issues or questions:
- Check documentation
- Review error logs in `backend/writable/logs/`
- Check browser console for frontend errors

---

## 📄 License

Copyright © 2026 Moezza Co. All rights reserved.
