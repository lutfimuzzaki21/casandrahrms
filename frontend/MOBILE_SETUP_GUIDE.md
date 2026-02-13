# 📱 Panduan Setup Mobile Development

## ✅ Status Setup Saat Ini
- [x] Capacitor terinstall
- [x] Platform iOS & Android ditambahkan
- [x] 9 Plugin Capacitor terinstall
- [x] Build Vue.js berhasil
- [x] Sync ke platform mobile berhasil

---

## 🔧 Opsi 1: Android Studio (REKOMENDASI untuk Windows)

### Download & Install

1. **Download Android Studio**
   - Link: https://developer.android.com/studio
   - File: ~1 GB
   - Klik "Download Android Studio"

2. **Install Android Studio**
   - Jalankan installer
   - Pilih "Standard" installation
   - Accept semua licenses
   - Tunggu download SDK (~3-4 GB)

3. **Setup Android SDK**
   - Buka Android Studio
   - Go to: `Tools` → `SDK Manager`
   - Install:
     - ✅ Android 13.0 (Tiramisu) - API 33
     - ✅ Android 12.0 (S) - API 31
     - ✅ Android SDK Build-Tools
     - ✅ Android Emulator
     - ✅ Android SDK Platform-Tools

4. **Setup Emulator**
   - Go to: `Tools` → `Device Manager`
   - Klik `Create Device`
   - Pilih: Pixel 5 atau Pixel 6
   - System Image: Android 13.0 (API 33)
   - Finish

### Environment Variables (PENTING!)

**Tambahkan ke Windows Environment Variables:**

```
ANDROID_HOME = C:\Users\[USERNAME]\AppData\Local\Android\Sdk
JAVA_HOME = C:\Program Files\Android\Android Studio\jbr
```

**Tambahkan ke PATH:**
```
%ANDROID_HOME%\platform-tools
%ANDROID_HOME%\tools
%JAVA_HOME%\bin
```

### Testing Aplikasi

1. **Start Emulator di Android Studio**
   - Buka Device Manager
   - Klik tombol ▶️ pada emulator

2. **Jalankan Aplikasi:**
   ```bash
   cd frontend
   npx cap run android
   ```

3. **Atau buka manual di Android Studio:**
   ```bash
   npx cap open android
   ```
   - Klik tombol ▶️ Run
   - Pilih emulator yang running

---

## 🌐 Opsi 2: Testing sebagai PWA (PALING MUDAH)

### Cara Cepat untuk Testing

Karena aplikasi Anda sudah PWA, bisa langsung test di browser:

```bash
cd frontend
npm run dev
```

Buka: http://localhost:5173

**Testing Mobile Mode:**
- Buka Chrome DevTools (F12)
- Klik icon 📱 "Toggle device toolbar"
- Pilih device: iPhone 12 Pro atau Pixel 5
- Test semua fitur

**Install sebagai PWA:**
- Di Chrome: Klik icon ⊕+ di address bar
- "Install Casandra HRMS"
- App akan jalan seperti native app

### Limitasi Mode PWA:
- ❌ Tidak bisa test plugin native (Camera, GPS, dll)
- ✅ Bisa test semua UI/UX
- ✅ Bisa test API calls
- ✅ Bisa test fitur web

---

## 📦 Opsi 3: Build APK untuk Testing di HP Fisik

### Tanpa Android Studio (Manual)

**Requirements:**
1. Install Java JDK 11+
   - Download: https://adoptium.net/
   - Install dan set JAVA_HOME

2. Install Gradle
   - Download: https://gradle.org/releases/
   - Extract dan tambahkan ke PATH

**Build APK:**

```bash
cd frontend

# Build production
npm run build
npx cap sync

# Build APK
cd android
gradlew assembleDebug

# APK location:
# android/app/build/outputs/apk/debug/app-debug.apk
```

**Install APK ke HP:**
1. Copy file APK ke HP via USB/WhatsApp
2. Install (enable "Install from unknown sources")
3. Test langsung di device fisik

---

## ☁️ Opsi 4: Cloud Build Service (Berbayar)

### Ionic Appflow
- Link: https://ionic.io/appflow
- Build iOS & Android di cloud
- Tidak perlu Mac/Xcode
- **Harga:** ~$499/tahun

### Expo EAS Build (hanya untuk React Native)
- Tidak kompatibel dengan Capacitor

---

## 🎯 Rekomendasi Berdasarkan Kebutuhan

| Kebutuhan | Rekomendasi | Waktu Setup |
|-----------|-------------|-------------|
| Test cepat UI/UX | **PWA di Browser** | 2 menit |
| Test fitur native | **Android Studio** | 30 menit |
| Test di HP fisik | **Build APK manual** | 15 menit |
| Production iOS + Android | **Hire developer** atau **Cloud service** | - |

---

## 📝 Checklist Setup

### Untuk Android Development:
- [ ] Install Android Studio
- [ ] Setup Android SDK (API 33)
- [ ] Create Emulator
- [ ] Set Environment Variables
- [ ] Test: `npx cap run android`

### Untuk Testing PWA:
- [ ] Run: `npm run dev`
- [ ] Buka Chrome DevTools
- [ ] Toggle device mode
- [ ] Test responsive design

### Build APK:
- [ ] Install Java JDK 11+
- [ ] Set JAVA_HOME
- [ ] Run: `gradlew assembleDebug`
- [ ] Transfer APK ke HP
- [ ] Install & test

---

## 🚀 Next Steps

1. **Pilih opsi** yang sesuai kebutuhan Anda
2. **Follow langkah-langkah** di atas
3. **Test aplikasi** di platform pilihan
4. **Report bugs** jika ada masalah

## 📞 Troubleshooting

### Error: ANDROID_HOME not set
```bash
# Set environment variable
setx ANDROID_HOME "C:\Users\[USERNAME]\AppData\Local\Android\Sdk"
```

### Error: Java not found
```bash
# Download JDK dari: https://adoptium.net/
# Set JAVA_HOME ke folder JDK
```

### Error: Gradle build failed
```bash
# Clean build
cd android
gradlew clean
gradlew assembleDebug
```

---

**Created:** Feb 9, 2026  
**Last Updated:** Feb 9, 2026
