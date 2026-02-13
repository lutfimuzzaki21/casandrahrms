# 🏢 CASANDRA HRMS

Modern Human Resource Management System with GPS Attendance, Face Recognition, and PWA Support

## 🚀 Tech Stack

### Backend
- **CodeIgniter 4** - PHP Framework for REST API
- **MySQL** - Database
- **JWT** - Authentication

### Frontend
- **Vue 3** - Progressive JavaScript Framework
- **Vite** - Next Generation Frontend Tooling
- **Vuetify 3** - Material Design Component Framework
- **Pinia** - State Management
- **PWA** - Progressive Web App with Workbox
- **face-api.js** - Face Recognition
- **Vue i18n** - Internationalization (ID/EN)
- **Leaflet** - Interactive Maps for GPS
- **Chart.js** - Data Visualization
- **XLSX** - Excel Import/Export

## ✨ Features

### 1. 📍 Smart Attendance System
- GPS-based check-in/check-out
- Face Recognition validation
- Geofencing with customizable radius
- Photo capture
- Offline mode with auto-sync
- Real-time location tracking

### 2. 👥 Employee Management
- Complete employee profiles
- Document management
- Organizational structure
- Department & position management
- Contract tracking with notifications

### 3. 💰 Payroll Management
- Automatic salary calculation
- Salary components (allowances, deductions)
- BPJS & Tax calculation
- Digital payslips (PDF)
- Payroll reports

### 4. 🌴 Leave Management
- Multiple leave types
- Leave application workflow
- Multi-level approval
- Leave balance tracking
- Automatic reset annually

### 5. 📊 Performance Management
- KPI setting & tracking
- Performance reviews
- Self-assessment
- Performance analytics

### 6. 👔 Recruitment
- Job posting management
- Applicant tracking system
- Interview scheduling
- Onboarding checklist

### 7. 📈 Reports & Analytics
- Real-time dashboard
- Attendance reports
- Payroll reports
- Custom reports
- Export to Excel/PDF

### 8. 🔔 Push Notifications
- Attendance reminders
- Approval notifications
- Contract expiry alerts
- Payroll notifications

### 9. ⚙️ System Settings
- Company branding (logo, name)
- Attendance configuration
- Leave policies
- Payroll settings
- User roles & permissions

## 📱 Progressive Web App (PWA)

- Install on Android/iOS
- Offline functionality
- Push notifications
- Native-like experience
- Auto-update

## 🌍 Multi-language Support

- 🇮🇩 Bahasa Indonesia (Default)
- 🇬🇧 English

## 📁 Project Structure

```
casandrahrms/
├── backend/                # CodeIgniter 4 API
│   ├── app/
│   │   ├── Controllers/
│   │   ├── Models/
│   │   ├── Filters/
│   │   ├── Config/
│   │   └── Database/
│   └── public/
│
├── frontend/              # Vue 3 PWA
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── views/
│   │   ├── router/
│   │   ├── stores/
│   │   ├── locales/
│   │   ├── plugins/
│   │   └── services/
│   ├── public/
│   └── vite.config.js
│
└── docs/                 # Documentation
```

## 🚀 Installation

### Prerequisites
- PHP >= 8.1
- Composer
- Node.js >= 18
- MySQL >= 5.7

### Backend Setup

```bash
cd backend
composer install
cp env .env
# Configure database in .env
php spark migrate
php spark db:seed InitialSeeder
php spark serve
```

### Frontend Setup

```bash
cd frontend
npm install
npm run dev
```

## 🔐 Default Credentials

**Owner Account:**
- Email: owner@casandra.com
- Password: owner123

**Admin Account:**
- Email: admin@casandra.com
- Password: admin123

**Employee Account:**
- Email: employee@casandra.com
- Password: employee123

## 📝 API Documentation

API Documentation available at: `http://localhost:8080/api/docs`

## 🎨 UI/UX Design

- Material Design 3
- Responsive layout
- Dark/Light theme
- Smooth animations
- Intuitive navigation

## 📄 License

Copyright © 2026 Moezza Co.

## 🤝 Contributing

For development inquiries, please contact the development team.

---

**Built with ❤️ for modern workforce management**
