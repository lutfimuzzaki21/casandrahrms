# 🛠️ DEVELOPER GUIDE - CASANDRA HRMS

Panduan untuk developer yang ingin berkontribusi atau mengembangkan aplikasi ini.

---

## 🏗️ Architecture Overview

```
casandrahrms/
├── backend/          # CodeIgniter 4 REST API
│   ├── app/
│   │   ├── Controllers/   # API Controllers
│   │   ├── Models/        # Database Models
│   │   ├── Filters/       # Middleware (Auth, CORS)
│   │   ├── Config/        # Configuration
│   │   └── Database/      # Migrations & Seeds
│   └── public/
│
├── frontend/         # Vue 3 + Vite PWA
│   ├── src/
│   │   ├── components/    # Reusable Vue components
│   │   ├── views/         # Page components
│   │   ├── router/        # Vue Router config
│   │   ├── stores/        # Pinia state management
│   │   ├── services/      # API services
│   │   ├── utils/         # Utility functions
│   │   ├── locales/       # i18n translations
│   │   ├── plugins/       # Vue plugins (Vuetify, i18n)
│   │   └── styles/        # Global styles
│   └── public/
│
└── docs/            # Documentation
```

---

## 🔧 Technology Stack

### Backend
- **Framework**: CodeIgniter 4.4+
- **PHP**: 8.1+
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Authentication**: JWT (firebase/php-jwt)
- **File Upload**: CodeIgniter File Upload Library

### Frontend
- **Framework**: Vue 3 (Composition API)
- **Build Tool**: Vite 5
- **UI Framework**: Vuetify 3 (Material Design)
- **State Management**: Pinia
- **Router**: Vue Router 4
- **HTTP Client**: Axios
- **Internationalization**: Vue I18n
- **PWA**: Vite PWA Plugin + Workbox
- **Face Recognition**: face-api.js
- **Maps**: Leaflet
- **Charts**: Chart.js + vue-chartjs
- **Excel**: XLSX (SheetJS)

---

## 📁 Directory Structure Details

### Backend Structure

```
backend/app/
├── Controllers/
│   ├── Auth.php              # Login, logout, refresh token
│   ├── Employees.php          # Employee CRUD
│   ├── Attendance.php         # Check-in, check-out, records
│   ├── Leave.php              # Leave request & approval
│   ├── Payroll.php            # Salary processing
│   └── ...
│
├── Models/
│   ├── UserModel.php
│   ├── EmployeeModel.php
│   ├── AttendanceModel.php
│   └── ...
│
├── Filters/
│   ├── AuthFilter.php         # JWT verification
│   ├── CorsFilter.php         # CORS handling
│   └── RoleFilter.php         # Role-based access
│
├── Config/
│   ├── Routes.php             # API routes
│   ├── JWTConfig.php          # JWT settings
│   └── Cors.php               # CORS settings
│
└── Database/
    ├── Migrations/            # Database schema
    └── Seeds/                 # Initial data
```

### Frontend Structure

```
frontend/src/
├── components/
│   ├── attendance/
│   │   ├── CameraCapture.vue      # Camera & face recognition
│   │   ├── LocationPicker.vue     # Map for GPS selection
│   │   └── AttendanceCard.vue     # Display attendance info
│   ├── common/
│   │   ├── DataTable.vue          # Reusable table
│   │   ├── DatePicker.vue         # Date selection
│   │   └── FileUpload.vue         # File upload component
│   └── ...
│
├── views/
│   ├── auth/
│   │   └── LoginView.vue
│   ├── attendance/
│   │   ├── AttendanceView.vue     # Check-in/out page
│   │   ├── RecordView.vue         # Attendance history
│   │   └── LocationsView.vue      # Manage locations
│   └── ...
│
├── stores/
│   ├── auth.js                    # User authentication state
│   ├── app.js                     # Global app state
│   ├── attendance.js              # Attendance state
│   └── ...
│
├── services/
│   ├── api.js                     # Axios instance with interceptors
│   ├── authService.js             # Auth API calls
│   ├── attendanceService.js       # Attendance API calls
│   └── ...
│
├── utils/
│   ├── faceRecognition.js         # Face-api.js wrapper
│   ├── geolocation.js             # GPS utilities
│   ├── dateFormatter.js           # Date utilities
│   └── excelExport.js             # Excel export
│
└── plugins/
    ├── vuetify.js                 # Vuetify config & theme
    └── i18n.js                    # i18n config
```

---

## 🚀 Development Workflow

### 1. Create New Feature (Backend)

#### Step 1: Create Migration
```bash
cd backend
php spark make:migration CreateNewTable
# Edit file in app/Database/Migrations/
php spark migrate
```

#### Step 2: Create Model
```bash
php spark make:model NewModel
# Edit file in app/Models/
```

#### Step 3: Create Controller
```bash
php spark make:controller NewController
# Edit file in app/Controllers/
```

#### Step 4: Add Routes
Edit `app/Config/Routes.php`:
```php
$routes->group('api', ['namespace' => 'App\Controllers'], function($routes) {
    $routes->get('new-endpoint', 'NewController::index');
    $routes->post('new-endpoint', 'NewController::create');
});
```

### 2. Create New Feature (Frontend)

#### Step 1: Create API Service
Create `src/services/newService.js`:
```javascript
import api from './api'

export default {
  async getAll() {
    const response = await api.get('/new-endpoint')
    return response.data
  },
  
  async create(data) {
    const response = await api.post('/new-endpoint', data)
    return response.data
  }
}
```

#### Step 2: Create Pinia Store (if needed)
Create `src/stores/new.js`:
```javascript
import { defineStore } from 'pinia'
import { ref } from 'vue'
import newService from '@/services/newService'

export const useNewStore = defineStore('new', () => {
  const items = ref([])
  
  async function fetchItems() {
    items.value = await newService.getAll()
  }
  
  return { items, fetchItems }
})
```

#### Step 3: Create View Component
Create `src/views/NewView.vue`:
```vue
<template>
  <div>
    <!-- Your component template -->
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useNewStore } from '@/stores/new'

const newStore = useNewStore()

onMounted(() => {
  newStore.fetchItems()
})
</script>
```

#### Step 4: Add Route
Edit `src/router/index.js`:
```javascript
{
  path: '/new-feature',
  name: 'NewFeature',
  component: () => import('@/views/NewView.vue'),
  meta: { requiresAuth: true }
}
```

#### Step 5: Add to Navigation
Edit `src/layouts/DefaultLayout.vue`:
```javascript
const menuItems = [
  // ...
  { title: 'nav.newFeature', icon: 'mdi-new', to: '/new-feature' }
]
```

#### Step 6: Add Translations
Edit `src/locales/id.json` and `src/locales/en.json`:
```json
{
  "nav": {
    "newFeature": "Fitur Baru" // or "New Feature" for en.json
  }
}
```

---

## 🎨 UI/UX Guidelines

### Vuetify Components Usage

```vue
<!-- Cards -->
<v-card elevation="2">
  <v-card-title>Title</v-card-title>
  <v-card-text>Content</v-card-text>
  <v-card-actions>
    <v-btn>Action</v-btn>
  </v-card-actions>
</v-card>

<!-- Data Table -->
<v-data-table
  :headers="headers"
  :items="items"
  :loading="loading"
>
</v-data-table>

<!-- Forms -->
<v-form @submit.prevent="handleSubmit">
  <v-text-field
    v-model="form.name"
    label="Name"
    :rules="[rules.required]"
  ></v-text-field>
  
  <v-btn type="submit">Submit</v-btn>
</v-form>
```

### Color Scheme
- **Primary**: #1976D2 (Blue)
- **Secondary**: #424242 (Grey)
- **Success**: #4CAF50 (Green)
- **Warning**: #FFC107 (Amber)
- **Error**: #FF5252 (Red)
- **Info**: #2196F3 (Light Blue)

### Spacing
Use Vuetify spacing utilities:
- `pa-4` - Padding 16px
- `ma-2` - Margin 8px
- `mt-4` - Margin top 16px

---

## 🔐 Authentication Flow

1. User submits login credentials
2. Backend validates and returns JWT token
3. Frontend stores token in localStorage + Pinia store
4. Axios interceptor adds token to all requests
5. Backend validates token on protected routes
6. Token refresh on expiry

```javascript
// Frontend: Axios interceptor
api.interceptors.request.use(config => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Backend: Auth Filter
public function before(RequestInterface $request, $arguments = null)
{
    $token = $request->getHeaderLine('Authorization');
    // Validate JWT token
}
```

---

## 📱 PWA Development

### Service Worker
Auto-generated by Vite PWA plugin. Config in `vite.config.js`:

```javascript
VitePWA({
  registerType: 'autoUpdate',
  workbox: {
    runtimeCaching: [
      {
        urlPattern: /^https:\/\/api\..*/,
        handler: 'NetworkFirst'
      }
    ]
  }
})
```

### Offline Support
Use IndexedDB for offline storage:

```javascript
// Store attendance offline
import { openDB } from 'idb'

const db = await openDB('casandra-hrms', 1, {
  upgrade(db) {
    db.createObjectStore('offline-attendance')
  }
})

// Save offline
await db.put('offline-attendance', attendance, id)

// Sync when online
window.addEventListener('online', async () => {
  const items = await db.getAll('offline-attendance')
  await syncToServer(items)
})
```

---

## 🧪 Testing

### Backend Testing (PHPUnit)
```bash
cd backend
composer test

# Or specific test
./vendor/bin/phpunit tests/app/Controllers/AuthTest.php
```

### Frontend Testing (Vitest)
```bash
cd frontend
npm run test

# Watch mode
npm run test:watch
```

---

## 🐛 Debugging

### Backend
- Check logs: `backend/writable/logs/log-{date}.log`
- Enable CI4 debug toolbar in `.env`: `CI_ENVIRONMENT = development`
- Use `var_dump()` or `log_message('debug', 'message')`

### Frontend
- Vue Devtools (Chrome/Firefox extension)
- Browser console
- Network tab for API calls
- Pinia devtools for state inspection

---

## 📦 Build & Deployment

### Development
```bash
# Backend
cd backend
php spark serve

# Frontend
cd frontend
npm run dev
```

### Production Build

#### Backend
1. Set `CI_ENVIRONMENT = production` in `.env`
2. Upload to server
3. Set proper file permissions
4. Configure web server (Apache/Nginx)

#### Frontend
```bash
cd frontend
npm run build
# Output in dist/ folder
# Upload to hosting (Netlify, Vercel, VPS, etc.)
```

### Environment Variables

**Backend (.env)**:
```ini
CI_ENVIRONMENT = production
app.baseURL = 'https://api.yourdomain.com'
database.default.password = your-secure-password
JWT_SECRET_KEY = your-very-secure-secret-key
```

**Frontend (.env.production)**:
```ini
VITE_API_URL=https://api.yourdomain.com/api
VITE_APP_NAME=Casandra HRMS
```

---

## 🔄 Git Workflow

### Branch Strategy
- `main` - Production
- `develop` - Development
- `feature/*` - New features
- `bugfix/*` - Bug fixes
- `hotfix/*` - Production hotfixes

### Commit Convention
```
feat: Add new attendance feature
fix: Fix login validation
docs: Update API documentation
style: Format code
refactor: Refactor attendance service
test: Add unit tests for auth
chore: Update dependencies
```

---

## 📚 Additional Resources

- [CodeIgniter 4 Docs](https://codeigniter.com/user_guide/)
- [Vue 3 Docs](https://vuejs.org/)
- [Vuetify 3 Docs](https://vuetifyjs.com/)
- [Pinia Docs](https://pinia.vuejs.org/)
- [Face-api.js](https://github.com/justadudewhohacks/face-api.js)
- [Vite PWA](https://vite-pwa-org.netlify.app/)

---

## 🤝 Contributing

1. Fork the repository
2. Create feature branch: `git checkout -b feature/amazing-feature`
3. Commit changes: `git commit -m 'feat: Add amazing feature'`
4. Push to branch: `git push origin feature/amazing-feature`
5. Open Pull Request

---

## 📧 Contact

For development questions:
- **Lead Developer**: dev@moezza.com
- **GitHub**: https://github.com/moezzaco/casandra-hrms

---

**Happy Coding! 🚀**
