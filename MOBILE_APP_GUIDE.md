# 📱 Mobile App Development Guide

## ✅ Setup Berhasil!

Platform Android telah dikonfigurasi dengan lengkap.

---

## 📦 Build APK untuk Testing

### Cara Termudah (NPM Script):

```bash
cd frontend
npm run build:apk
```

APK file akan tersedia di:
```
frontend/android/app/build/outputs/apk/debug/app-debug.apk
```

### Cara Manual:

```bash
# 1. Build aplikasi Vue.js
cd frontend
npm run build

# 2. Sync ke Android
npx cap sync

# 3. Build APK
cd android
./gradlew assembleDebug

# Atau untuk release:
./gradlew assembleRelease
```

---

## 📲 Install APK di HP Android

### Metode 1: Transfer via USB
1. Hubungkan HP ke komputer via USB
2. Enable "USB file transfer" di HP
3. Copy file `app-debug.apk` ke HP
4. Buka file manager di HP
5. Tap file APK
6. Enable "Install from unknown sources" jika diminta
7. Tap "Install"

### Metode 2: Transfer via WhatsApp/Email
1. Send file `app-debug.apk` ke diri sendiri via WhatsApp/Email
2. Download file di HP
3. Tap file untuk install
4. Enable "Install from unknown sources" jika diminta

### Metode 3: Share via Local Network
```bash
# Di folder tempat APK berada:
python -m http.server 8000
```
Lalu akses dari browser HP: `http://[IP-KOMPUTER]:8000`

---

## 🎨 Fitur Mobile UI/UX yang Sudah Dibuat

### 1. Bottom Navigation Bar
✅ Navigasi utama dengan 5 menu penting:
- Dashboard
- Attendance
- Employees
- Payroll
- More (dengan submenu lengkap)

### 2. Mobile Attendance FAB (Floating Action Button)
✅ Tombol absensi mengambang dengan fitur:
- Clock In/Out cepat
- Live clock display
- GPS location tracking
- Status absensi hari ini
- Touch-friendly interface

### 3. Mobile Stat Cards
✅ Card statistik yang touch-friendly:
- Large touch targets (min 48x48dp)
- Ripple effect saat tap
- Progress indicators
- Badge notifications
- Icon gradients

### 4. Responsive Layout
✅ Auto-adjust untuk berbagai ukuran layar:
- Hide sidebar di mobile
- Show bottom navigation di mobile
- Compact app bar di mobile
- Touch-friendly spacing (min 48dp)

---

## 🔌 Capacitor Plugins yang Tersedia

### Sudah Terinstall:

| Plugin | Fungsi | Use Case |
|--------|--------|----------|
| 📸 **Camera** | Akses kamera & galeri | Upload foto profile |
| 📍 **Geolocation** | GPS location | Clock in/out dengan lokasi |
| 🔔 **Push Notifications** | Notifikasi push | Alert payroll, pengumuman |
| 🖼️ **Splash Screen** | Loading screen | Branding saat buka app |
| 📊 **Status Bar** | Status bar styling | UI konsisten |
| 📱 **App** | App lifecycle | Background/foreground |
| 🌐 **Network** | Network status | Offline mode detection |
| 📁 **Filesystem** | File access | Download payslip PDF |
| 💾 **Preferences** | Local storage | Cache data, remember login |
| 📳 **Haptics** | Vibration feedback | Touch feedback |
| 🔗 **Share** | Share content | Share payslip, reports |

### Cara Menggunakan:

```javascript
// Import utilities
import { 
  takePhoto, 
  getCurrentPosition, 
  hapticImpact,
  isNative 
} from '@/utils/capacitor'

// Ambil foto
const photoUrl = await takePhoto()

// Get lokasi
const location = await getCurrentPosition()
// { latitude: -6.xxx, longitude: 106.xxx }

// Haptic feedback
await hapticImpact('medium') // light, medium, heavy

// Check if running on native
if (isNative()) {
  // Native-only code
}
```

---

## 📐 Mobile UI Guidelines

### Touch Target Size
- **Minimum:** 48 x 48 dp
- **Recommended:** 56 x 56 dp untuk primary actions

### Spacing
- **Mobile padding:** 16dp (3 dalam Vuetify)
- **Card margins:** 12dp
- **Bottom navigation:** Fixed 65px height
- **Content padding bottom:** 80px (space for bottom nav)

### Typography
- **Mobile Headlines:** text-h5 atau text-h6 (bukan text-h4)
- **Body text:** text-body-2 (14sp)
- **Captions:** text-caption (12sp)

### Colors
- **Primary:** #1976D2 (Blue)
- **Success:** #4CAF50 (Green)
- **Error:** #F44336 (Red)
- **Warning:** #FB8C00 (Orange)

---

## 🎯 Komponen Mobile yang Tersedia

### 1. MobileBottomNavigation.vue
```vue
<template>
  <MobileBottomNavigation v-if="mobile" />
</template>
```

Otomatis show/hide berdasarkan screen size.

### 2. MobileAttendanceFab.vue
```vue
<template>
  <MobileAttendanceFab
    :today-status="attendanceStatus"
    @clock-in="handleClockIn"
    @clock-out="handleClockOut"
  />
</template>
```

Floating button untuk absensi cepat.

### 3. MobileStatCard.vue
```vue
<template>
  <MobileStatCard
    title="Total Karyawan"
    :value="150"
    icon="mdi-account-group"
    color="primary"
    badge="12"
    :progress="75"
    action="Lihat Detail"
    @click="handleClick"
  />
</template>
```

Card statistik dengan animasi touch.

---

## 🚀 Next Steps

### For Development:
1. ✅ Setup Capacitor - DONE
2. ✅ Build mobile UI components - DONE
3. ✅ Add Capacitor plugins - DONE
4. ⏳ Test di HP fisik - PENDING
5. ⏳ Add native features (Camera, GPS) - PENDING

### For Production:
1. Generate signing key:
```bash
keytool -genkey -v -keystore my-release-key.keystore -alias my-key-alias -keyalg RSA -keysize 2048 -validity 10000
```

2. Configure signing di `android/app/build.gradle`

3. Build release APK:
```bash
cd android
./gradlew assembleRelease
```

4. Upload ke Google Play Console

---

## 🐛 Troubleshooting

### APK tidak bisa install
- Enable "Install from unknown sources"
- Check apakah HP Android 5.0+ (minimum API 21)

### Geolocation tidak jalan
- Buka Settings → Permissions → Location → Allow

### Camera tidak jalan
- Buka Settings → Permissions → Camera → Allow

### Build gagal
```bash
# Clean build
cd android
./gradlew clean
./gradlew assembleDebug
```

### Port already in use
```bash
# Kill process di port 5173/5174
netstat -ano | findstr :5174
taskkill /PID [PID_NUMBER] /F
```

---

## 📚 Resources

- **Capacitor Docs:** https://capacitorjs.com/docs
- **Vue.js Docs:** https://vuejs.org
- **Vuetify Components:** https://vuetifyjs.com/components
- **Material Design:** https://m3.material.io

---

**Last Updated:** Feb 9, 2026
