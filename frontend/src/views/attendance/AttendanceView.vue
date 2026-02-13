<template>
  <div>
    <!-- Page Header -->
    <v-row class="mb-6">
      <v-col>
        <h1 class="text-h4 font-weight-bold">{{ $t('nav.attendance') }}</h1>
        <p class="text-subtitle-1 text-medium-emphasis">{{ currentDate }}</p>
      </v-col>
    </v-row>

    <!-- Today's Attendance Status Card -->
    <v-row v-if="todayAttendance">
      <v-col cols="12">
        <v-card elevation="3" class="attendance-status-card">
          <v-card-text>
            <v-row align="center">
              <v-col cols="12" md="3">
                <div class="text-center">
                  <v-icon size="80" :color="todayAttendance.check_out ? 'success' : 'primary'">
                    {{ todayAttendance.check_out ? 'mdi-check-circle' : 'mdi-clock-check' }}
                  </v-icon>
                  <h3 class="text-h6 mt-2">
                    {{ todayAttendance.check_out ? 'Sudah Check-out' : 'Sudah Check-in' }}
                  </h3>
                  <v-chip 
                    :color="getStatusColor(todayAttendance.status)" 
                    size="small" 
                    class="mt-2"
                  >
                    {{ getStatusText(todayAttendance.status) }}
                  </v-chip>
                </div>
              </v-col>
              
              <v-col cols="12" md="9">
                <v-row>
                  <v-col cols="12" sm="6">
                    <div class="info-item">
                      <v-icon color="primary" class="mr-2">mdi-login</v-icon>
                      <div>
                        <p class="text-caption text-medium-emphasis mb-0">Check-in</p>
                        <p class="text-h6 font-weight-bold mb-0">
                          {{ formatTime(todayAttendance.check_in) }}
                        </p>
                        <p class="text-caption">{{ todayAttendance.location?.name || 'Lokasi' }}</p>
                      </div>
                    </div>
                  </v-col>
                  
                  <v-col cols="12" sm="6">
                    <div class="info-item">
                      <v-icon color="error" class="mr-2">mdi-logout</v-icon>
                      <div>
                        <p class="text-caption text-medium-emphasis mb-0">Check-out</p>
                        <p class="text-h6 font-weight-bold mb-0">
                          {{ todayAttendance.check_out ? formatTime(todayAttendance.check_out) : '-' }}
                        </p>
                        <p class="text-caption">
                          {{ todayAttendance.work_duration ? `${Math.floor(todayAttendance.work_duration / 60)}h ${todayAttendance.work_duration % 60}m` : '-' }}
                        </p>
                      </div>
                    </div>
                  </v-col>
                </v-row>
              </v-col>
            </v-row>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Check-in/Check-out Card -->
    <v-row>
      <v-col cols="12" md="8">
        <v-card elevation="2">
          <v-card-title>
            <v-icon class="mr-2">mdi-fingerprint</v-icon>
            {{ todayAttendance?.check_out ? 'Presensi Hari Ini Selesai' : todayAttendance ? 'Check-out' : 'Check-in' }}
          </v-card-title>
          
          <v-card-text>
            <!-- Loading State -->
            <div v-if="loading" class="text-center py-8">
              <v-progress-circular indeterminate color="primary" size="64"></v-progress-circular>
              <p class="mt-4">{{ loadingMessage }}</p>
            </div>

            <!-- Error State -->
            <v-alert v-if="error" type="error" variant="tonal" closable @click:close="error = ''" class="mb-4">
              {{ error }}
            </v-alert>

            <!-- Success State (Already checked in and out) -->
            <div v-if="!loading && todayAttendance?.check_out" class="text-center py-8">
              <v-icon size="100" color="success">mdi-check-circle-outline</v-icon>
              <h3 class="text-h5 mt-4">Presensi Hari Ini Sudah Selesai</h3>
              <p class="text-medium-emphasis">Terima kasih sudah bekerja hari ini!</p>
              <v-btn 
                color="primary" 
                variant="outlined" 
                class="mt-4"
                to="/attendance/record"
              >
                Lihat Riwayat Presensi
              </v-btn>
            </div>

            <!-- Check-in/Check-out Form -->
            <div v-else-if="!loading">
              <!-- Location Info -->
              <v-card variant="outlined" class="mb-4" v-if="nearestLocation">
                <v-card-text>
                  <div class="d-flex align-center">
                    <v-icon color="primary" size="40" class="mr-3">mdi-map-marker</v-icon>
                    <div class="flex-grow-1">
                      <h4>{{ nearestLocation.name }}</h4>
                      <p class="text-caption mb-0">{{ nearestLocation.address }}</p>
                      <v-chip 
                        size="x-small" 
                        :color="isWithinRadius ? 'success' : 'error'"
                        class="mt-1"
                      >
                        {{ Math.round(nearestLocation.distance) }}m dari lokasi
                      </v-chip>
                    </div>
                  </div>
                </v-card-text>
              </v-card>

              <!-- Map Display -->
              <v-card variant="outlined" class="mb-4" v-if="nearestLocation && userLocation">
                <v-card-text class="pa-0">
                  <div id="attendanceMap" class="attendance-map"></div>
                  <div class="pa-3">
                    <div class="d-flex align-center">
                      <v-icon size="small" color="success" class="mr-2">mdi-circle</v-icon>
                      <span class="text-caption">Lokasi Anda</span>
                      <v-spacer></v-spacer>
                      <v-icon size="small" color="primary" class="mr-2">mdi-office-building</v-icon>
                      <span class="text-caption">Kantor</span>
                    </div>
                  </div>
                </v-card-text>
              </v-card>

              <!-- Camera Preview -->
              <v-card variant="outlined" class="mb-4">
                <v-card-text class="pa-4">
                  <div v-if="!cameraStarted && !photoData" class="text-center pa-8">
                    <v-icon size="80" color="primary">mdi-camera</v-icon>
                    <p class="mt-2 text-medium-emphasis">Pilih metode presensi</p>
                    
                    <!-- Face Recognition Button (Primary) -->
                    <v-btn 
                      color="secondary" 
                      variant="flat" 
                      size="large"
                      @click="startFaceRecognition"
                      :disabled="!isWithinRadius"
                      class="mb-3"
                      block
                    >
                      <v-icon left>mdi-face-recognition</v-icon>
                      Gunakan Face Recognition
                    </v-btn>
                    
                    <v-divider class="my-3">
                      <span class="text-caption text-medium-emphasis px-2">Atau</span>
                    </v-divider>
                    
                    <!-- Manual Photo Button (Fallback) -->
                    <v-btn 
                      color="primary" 
                      variant="outlined" 
                      size="small"
                      @click="startCamera"
                      :disabled="!isWithinRadius"
                      class="mb-2"
                    >
                      <v-icon left>mdi-camera</v-icon>
                      Ambil Foto Manual
                    </v-btn>
                    <br>
                    <v-btn 
                      color="secondary" 
                      variant="text" 
                      size="x-small"
                      @click="uploadPhoto"
                      :disabled="!isWithinRadius"
                    >
                      <v-icon left size="small">mdi-upload</v-icon>
                      Upload Foto
                    </v-btn>
                    <input 
                      ref="fileInput" 
                      type="file" 
                      accept="image/*" 
                      capture="user"
                      style="display: none" 
                      @change="handleFileUpload"
                    >
                    <p v-if="!isWithinRadius" class="text-caption text-error mt-2">
                      Anda harus berada di dalam radius kantor untuk presensi
                    </p>
                  </div>

                  <!-- Video Stream (Manual Mode) -->
                  <div v-if="cameraStarted && !photoData && !faceRecognitionMode" class="camera-container">
                    <video ref="videoElement" autoplay playsinline class="camera-preview"></video>
                    <div class="camera-overlay">
                      <div class="face-guide"></div>
                    </div>
                    <div class="camera-actions mt-3 text-center">
                      <v-btn
                        color="primary"
                        size="large"
                        rounded="pill"
                        @click="capturePhoto"
                      >
                        <v-icon size="large">mdi-camera</v-icon>
                      </v-btn>
                      <v-btn
                        color="error"
                        variant="text"
                        class="ml-2"
                        @click="stopCamera"
                      >
                        Batal
                      </v-btn>
                    </div>
                  </div>

                  <!-- Video Stream (Face Recognition Mode) -->
                  <div v-if="cameraStarted && !photoData && faceRecognitionMode" class="camera-container">
                    <div class="position-relative">
                      <video ref="videoElement" autoplay playsinline class="camera-preview"></video>
                      <canvas ref="faceCanvas" class="face-canvas-overlay"></canvas>
                      <div class="face-status-overlay" :class="{'face-detected': faceDetected, 'face-verified': faceVerified}">
                        <v-chip 
                          v-if="faceProcessing"
                          color="info" 
                          variant="flat"
                          prepend-icon="mdi-loading mdi-spin"
                        >
                          Memproses wajah...
                        </v-chip>
                        <v-chip 
                          v-else-if="faceDetected && faceVerified"
                          color="success" 
                          variant="flat"
                          prepend-icon="mdi-check-circle"
                        >
                          Wajah Terverifikasi ({{ faceMatchScore }}%)
                        </v-chip>
                        <v-chip 
                          v-else-if="faceDetected && !faceVerified"
                          color="warning" 
                          variant="flat"
                          prepend-icon="mdi-alert"
                        >
                          {{ faceMatchScore > 0 ? `Wajah Tidak Cocok (${faceMatchScore}%)` : 'Wajah Tidak Cocok' }}
                        </v-chip>
                        <v-chip 
                          v-else
                          color="grey" 
                          variant="flat"
                          prepend-icon="mdi-face-recognition"
                        >
                          Posisikan wajah di kamera...
                        </v-chip>
                      </div>
                      
                      <!-- Location Info Overlay -->
                      <div v-if="nearestLocation" class="location-info-overlay">
                        <v-chip size="small" color="primary" variant="flat">
                          <v-icon start size="small">mdi-map-marker</v-icon>
                          {{ nearestLocation.name }} ({{ Math.round(nearestLocation.distance) }}m)
                        </v-chip>
                      </div>
                    </div>
                    <div class="camera-actions mt-3 text-center">
                      <v-btn
                        v-if="faceVerified"
                        color="success"
                        size="large"
                        rounded="pill"
                        @click="confirmFaceCheckIn"
                      >
                        <v-icon left>mdi-check</v-icon>
                        Lanjutkan Presensi
                      </v-btn>
                      <v-btn
                        v-else
                        color="error"
                        @click="stopCamera"
                      >
                        <v-icon left>mdi-close</v-icon>
                        Batal
                      </v-btn>
                      <v-btn
                        v-if="!faceVerified"
                        color="warning"
                        class="ml-2"
                        variant="outlined"
                        @click="switchToManualPhoto"
                      >
                        <v-icon left>mdi-camera</v-icon>
                        Gunakan Foto Manual
                      </v-btn>
                    </div>
                  </div>

                  <!-- Captured Photo Preview -->
                  <div v-if="photoData" class="photo-preview-container">
                    <img :src="photoData" alt="Foto Presensi" class="photo-preview">
                    
                    <!-- Face Verification Status -->
                    <v-alert
                      v-if="faceMessage"
                      :type="faceDescriptor ? 'success' : 'warning'"
                      variant="tonal"
                      density="compact"
                      class="mt-3"
                    >
                      <v-icon size="small" class="mr-2">
                        {{ faceDescriptor ? 'mdi-face-recognition' : 'mdi-alert' }}
                      </v-icon>
                      {{ faceMessage }}
                    </v-alert>

                    <div class="photo-actions mt-3 text-center">
                      <v-btn
                        color="success"
                        variant="tonal"
                        class="mr-2"
                      >
                        <v-icon left>mdi-check</v-icon>
                        Foto Siap
                      </v-btn>
                      <v-btn
                        color="error"
                        variant="text"
                        @click="retakePhoto"
                      >
                        <v-icon left>mdi-camera-retake</v-icon>
                        Ambil Ulang
                      </v-btn>
                    </div>
                  </div>
                </v-card-text>
              </v-card>

              <!-- Notes Input -->
              <v-textarea
                v-model="notes"
                label="Catatan (opsional)"
                variant="outlined"
                rows="3"
                :disabled="loading"
                class="mb-4"
              ></v-textarea>

              <!-- Action Button -->
              <v-btn
                block
                size="x-large"
                :color="todayAttendance ? 'error' : 'primary'"
                :loading="loading"
                :disabled="!canSubmit"
                @click="handleSubmit"
              >
                <v-icon left>{{ todayAttendance ? 'mdi-logout' : 'mdi-fingerprint' }}</v-icon>
                {{ todayAttendance ? 'Check-out Sekarang' : 'Check-in Sekarang' }}
              </v-btn>

              <p class="text-caption text-center mt-2 text-medium-emphasis">
                <v-icon size="small" class="mr-1">mdi-information</v-icon>
                {{ photoData ? 'Siap untuk presensi' : 'Ambil foto dan pastikan GPS aktif' }}
              </p>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <!-- Stats Sidebar -->
      <v-col cols="12" md="4">
        <v-card elevation="2" class="mb-4">
          <v-card-title>
            <v-icon class="mr-2">mdi-chart-box</v-icon>
            Statistik Bulan Ini
          </v-card-title>
          <v-card-text>
            <div v-if="stats">
              <div class="stat-item mb-3">
                <div class="d-flex justify-space-between align-center">
                  <span class="text-medium-emphasis">Total Hari</span>
                  <span class="text-h6 font-weight-bold">{{ stats.total_days }}</span>
                </div>
              </div>
              <div class="stat-item mb-3">
                <div class="d-flex justify-space-between align-center">
                  <span class="text-medium-emphasis">Tepat Waktu</span>
                  <span class="text-h6 font-weight-bold text-success">{{ stats.present }}</span>
                </div>
              </div>
              <div class="stat-item mb-3">
                <div class="d-flex justify-space-between align-center">
                  <span class="text-medium-emphasis">Terlambat</span>
                  <span class="text-h6 font-weight-bold text-warning">{{ stats.late }}</span>
                </div>
              </div>
              <div class="stat-item">
                <div class="d-flex justify-space-between align-center">
                  <span class="text-medium-emphasis">Rata-rata Jam Kerja</span>
                  <span class="text-h6 font-weight-bold">{{ stats.avg_work_hours }}h</span>
                </div>
              </div>
            </div>
            <v-skeleton-loader v-else type="list-item@4"></v-skeleton-loader>
          </v-card-text>
        </v-card>

        <!-- Quick Actions -->
        <v-card elevation="2">
          <v-card-title>
            <v-icon class="mr-2">mdi-lightning-bolt</v-icon>
            Aksi Cepat
          </v-card-title>
          <v-list density="compact">
            <v-list-item 
              prepend-icon="mdi-history"
              title="Riwayat Presensi"
              to="/attendance/record"
            ></v-list-item>
            <v-list-item 
              prepend-icon="mdi-map-marker-multiple"
              title="Lokasi Kantor"
              to="/attendance/locations"
              v-if="canAccessLocations"
            ></v-list-item>
            <v-list-item 
              prepend-icon="mdi-file-excel"
              title="Export Excel"
              @click="exportToExcel"
            ></v-list-item>
          </v-list>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, onUnmounted, nextTick } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useAppStore } from '@/stores/app'
import axios from '@/services/api'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import * as faceapi from 'face-api.js'
import { loadModels, extractFaceDescriptor } from '@/utils/faceRecognition'
import { faceService } from '@/services/faceService'

const authStore = useAuthStore()
const appStore = useAppStore()

const todayAttendance = ref(null)
const nearestLocation = ref(null)
const stats = ref(null)
const notes = ref('')
const loading = ref(false)
const loadingMessage = ref('Memuat...')
const error = ref('')
const userLocation = ref(null)
const photoData = ref(null)
const cameraStarted = ref(false)
const videoElement = ref(null)
const mediaStream = ref(null)
const fileInput = ref(null)
const map = ref(null)
const mapMarkers = ref([])

// Face recognition
const faceDescriptor = ref(null)
const faceVerified = ref(false)
const faceMessage = ref('')
const modelsLoaded = ref(false)
const faceRecognitionMode = ref(false)
const faceDetected = ref(false)
const faceProcessing = ref(false)
const faceMatchScore = ref(0)
const faceCanvas = ref(null)
const detectionInterval = ref(null)

const currentDate = computed(() => {
  return new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
})

const isWithinRadius = computed(() => {
  if (!nearestLocation.value) return false
  return nearestLocation.value.distance <= nearestLocation.value.radius
})

const canSubmit = computed(() => {
  return userLocation.value && isWithinRadius.value && photoData.value && !loading.value
})

const canAccessLocations = computed(() => {
  return authStore.hasRole(['owner', 'admin'])
})

onMounted(async () => {
  await fetchTodayAttendance()
  await fetchStats()
  
  if (!todayAttendance.value?.check_out) {
    await getUserLocation()
  }
})

async function fetchTodayAttendance() {
  try {
    const response = await axios.get('/attendance/today')
    todayAttendance.value = response.data.data
  } catch (err) {
    console.error('Error fetching today attendance:', err)
  }
}

async function fetchStats() {
  try {
    const response = await axios.get('/attendance/stats')
    stats.value = response.data.data
  } catch (err) {
    console.error('Error fetching stats:', err)
  }
}

async function getUserLocation() {
  loadingMessage.value = 'Mendapatkan lokasi Anda...'
  loading.value = true
  error.value = ''
  
  try {
    // Check if geolocation is supported
    if (!navigator.geolocation) {
      throw new Error('Geolocation tidak didukung oleh browser Anda')
    }

    const position = await new Promise((resolve, reject) => {
      navigator.geolocation.getCurrentPosition(resolve, reject, {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 0
      })
    })

    userLocation.value = {
      latitude: position.coords.latitude,
      longitude: position.coords.longitude
    }

    // Get nearest location
    const response = await axios.post('/attendance/nearest-location', userLocation.value)
    nearestLocation.value = response.data.data

    if (!isWithinRadius.value) {
      error.value = `Anda berada ${Math.round(nearestLocation.value.distance)}m dari kantor. Maksimal jarak ${nearestLocation.value.radius}m. Mohon datang ke kantor untuk melakukan presensi.`
    }

    // Initialize map after getting location with delay
    setTimeout(() => {
      initMap()
    }, 300)
  } catch (err) {
    if (err.code === 1) {
      // PERMISSION_DENIED
      error.value = 'Izin lokasi ditolak. Silakan aktifkan izin lokasi di pengaturan browser Anda.'
    } else if (err.code === 2) {
      // POSITION_UNAVAILABLE
      error.value = 'Lokasi tidak tersedia. Pastikan GPS aktif dan sinyal baik.'
    } else if (err.code === 3) {
      // TIMEOUT
      error.value = 'Waktu tunggu habis. Silakan coba lagi.'
    } else {
      error.value = err.response?.data?.message || err.message || 'Tidak dapat mengakses lokasi GPS. Pastikan GPS diaktifkan dan izin lokasi diberikan.'
    }
    console.error('Geolocation error:', err)
  } finally {
    loading.value = false
  }
}

function initMap() {
  try {
    // Clean up existing map
    if (map.value) {
      map.value.remove()
      map.value = null
    }
    
    const mapElement = document.getElementById('attendanceMap')
    if (!mapElement || !userLocation.value || !nearestLocation.value) {
      console.log('Map element or locations not ready', { 
        hasMapElement: !!mapElement, 
        hasUserLocation: !!userLocation.value, 
        hasNearestLocation: !!nearestLocation.value 
      })
      return
    }

    console.log('Initializing map with:', {
      userLat: userLocation.value.latitude,
      userLng: userLocation.value.longitude,
      officeLat: nearestLocation.value.latitude,
      officeLng: nearestLocation.value.longitude
    })

    // Create map centered between user and office
    const centerLat = (userLocation.value.latitude + parseFloat(nearestLocation.value.latitude)) / 2
    const centerLng = (userLocation.value.longitude + parseFloat(nearestLocation.value.longitude)) / 2

    map.value = L.map('attendanceMap', {
      center: [centerLat, centerLng],
      zoom: 15,
      zoomControl: true,
      attributionControl: true,
      preferCanvas: true
    })

    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '© OpenStreetMap'
    }).addTo(map.value)

    // Fix Leaflet default icon issue
    delete L.Icon.Default.prototype._getIconUrl
    L.Icon.Default.mergeOptions({
      iconRetinaUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon-2x.png',
      iconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon.png',
      shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
    })

    // Create custom icons
    const officeIcon = L.divIcon({
      html: '<div style="background-color: #1976D2; width: 40px; height: 40px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"><div style="transform: rotate(45deg); margin-top: 8px; text-align: center; color: white; font-size: 20px;">🏢</div></div>',
      className: 'custom-marker',
      iconSize: [40, 40],
      iconAnchor: [20, 40]
    })

    const userIcon = L.divIcon({
      html: '<div style="background-color: #4CAF50; width: 30px; height: 30px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"><div style="text-align: center; line-height: 24px; color: white; font-size: 16px;">📍</div></div>',
      className: 'custom-marker',
      iconSize: [30, 30],
      iconAnchor: [15, 15]
    })

    // Add office marker
    const officeMarker = L.marker(
      [parseFloat(nearestLocation.value.latitude), parseFloat(nearestLocation.value.longitude)],
      { icon: officeIcon }
    ).addTo(map.value)
    
    officeMarker.bindPopup(`
      <div style="padding: 8px;">
        <b>${nearestLocation.value.name}</b><br>
        <small>${nearestLocation.value.address}</small>
      </div>
    `)

    // Add user marker
    const userMarker = L.marker(
      [userLocation.value.latitude, userLocation.value.longitude],
      { icon: userIcon }
    ).addTo(map.value)
    
    userMarker.bindPopup(`
      <div style="padding: 8px;">
        <b>Lokasi Anda</b><br>
        <small>Jarak: ${Math.round(nearestLocation.value.distance)}m dari kantor</small>
      </div>
    `)

    // Add radius circle around office
    const circle = L.circle(
      [parseFloat(nearestLocation.value.latitude), parseFloat(nearestLocation.value.longitude)],
      {
        color: isWithinRadius.value ? '#4CAF50' : '#F44336',
        fillColor: isWithinRadius.value ? '#4CAF50' : '#F44336',
        fillOpacity: 0.15,
        radius: nearestLocation.value.radius
      }
    ).addTo(map.value)

    circle.bindPopup(`
      <div style="padding: 8px;">
        <b>Radius Presensi</b><br>
        <small>Maksimal ${nearestLocation.value.radius}m dari kantor</small>
      </div>
    `)

    // Fit bounds to show all markers
    const group = L.featureGroup([officeMarker, userMarker, circle])
    map.value.fitBounds(group.getBounds().pad(0.2))

    // Force map to invalidate size after layout
    setTimeout(() => {
      if (map.value) {
        map.value.invalidateSize()
      }
    }, 100)

    console.log('Map initialized successfully')
  } catch (err) {
    console.error('Error initializing map:', err)
    appStore.showSnackbar({
      message: 'Gagal memuat peta: ' + err.message,
      color: 'error'
    })
  }
}

async function startCamera() {
  console.log('Starting camera...')
  
  try {
    // Check if getUserMedia is supported
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      throw new Error('Browser tidak mendukung akses kamera. Pastikan menggunakan HTTPS atau localhost.')
    }

    // Set camera started first to show video element
    cameraStarted.value = true
    
    // Wait for video element to mount
    await new Promise(resolve => setTimeout(resolve, 200))
    
    if (!videoElement.value) {
      console.error('Video element not found')
      cameraStarted.value = false
      throw new Error('Video element tidak ditemukan')
    }

    // Request camera permission and start stream
    const constraints = {
      video: {
        facingMode: 'user',
        width: { ideal: 1280 },
        height: { ideal: 720 }
      },
      audio: false
    }

    console.log('Requesting camera access...')
    mediaStream.value = await navigator.mediaDevices.getUserMedia(constraints)
    console.log('Camera access granted')
    
    videoElement.value.srcObject = mediaStream.value
    
    // Wait for video to start playing
    await new Promise((resolve) => {
      videoElement.value.onloadedmetadata = () => {
        videoElement.value.play()
        resolve()
      }
    })
    
    appStore.showSnackbar({
      message: 'Kamera berhasil diaktifkan',
      color: 'success'
    })
  } catch (err) {
    console.error('Camera error:', err)
    cameraStarted.value = false
    
    let errorMessage = 'Gagal mengakses kamera'
    
    if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
      errorMessage = 'Izin kamera ditolak. Silakan aktifkan izin kamera di pengaturan browser.'
    } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
      errorMessage = 'Kamera tidak ditemukan. Pastikan perangkat memiliki kamera.'
    } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
      errorMessage = 'Kamera sedang digunakan aplikasi lain.'
    } else if (err.name === 'OverconstrainedError') {
      errorMessage = 'Kamera tidak mendukung pengaturan yang diminta.'
    } else if (err.name === 'TypeError') {
      errorMessage = 'Browser tidak mendukung akses kamera. Gunakan HTTPS atau localhost.'
    } else {
      errorMessage = err.message || 'Gagal mengakses kamera'
    }
    
    appStore.showSnackbar({
      message: errorMessage,
      color: 'error',
      timeout: 5000
    })
  }
}

function uploadPhoto() {
  fileInput.value?.click()
}

function handleFileUpload(event) {
  const file = event.target.files?.[0]
  if (!file) return
  
  if (!file.type.startsWith('image/')) {
    appStore.showSnackbar({
      message: 'Hanya file gambar yang diperbolehkan',
      color: 'error'
    })
    return
  }
  
  const reader = new FileReader()
  reader.onload = (e) => {
    photoData.value = e.target.result
    appStore.showSnackbar({
      message: 'Foto berhasil diupload',
      color: 'success'
    })
  }
  reader.readAsDataURL(file)
}

async function capturePhoto() {
  if (!videoElement.value) return
  
  try {
    // Load face models if not loaded yet
    if (!modelsLoaded.value) {
      loadingMessage.value = 'Memuat models...'
      loading.value = true
      await loadModels()
      modelsLoaded.value = true
      loading.value = false
    }

    // Create canvas to capture image
    const canvas = document.createElement('canvas')
    canvas.width = videoElement.value.videoWidth
    canvas.height = videoElement.value.videoHeight
    
    const context = canvas.getContext('2d')
    context.drawImage(videoElement.value, 0, 0, canvas.width, canvas.height)
    
    // Convert to base64
    photoData.value = canvas.toDataURL('image/jpeg', 0.8)
    
    // Stop camera
    stopCamera()

    // Extract face descriptor for verification
    faceMessage.value = 'Mengekstrak data wajah...'
    loading.value = true
    
    try {
      // Create image element from base64
      const img = new Image()
      img.src = photoData.value
      
      await new Promise((resolve, reject) => {
        img.onload = resolve
        img.onerror = reject
      })

      // Extract face descriptor
      const descriptor = await extractFaceDescriptor(img)
      faceDescriptor.value = descriptor
      
      appStore.showSnackbar({
        message: 'Foto berhasil diambil dan wajah terdeteksi',
        color: 'success'
      })
    } catch (faceErr) {
      console.warn('Face detection error:', faceErr)
      // Face detection gagal, tapi foto tetap bisa digunakan (optional face recognition)
      faceDescriptor.value = null
      appStore.showSnackbar({
        message: 'Foto diambil, namun wajah tidak terdeteksi',
        color: 'warning'
      })
    } finally {
      faceMessage.value = ''
      loading.value = false
    }
  } catch (err) {
    console.error('Capture error:', err)
    faceMessage.value = ''
    loading.value = false
    appStore.showSnackbar({
      message: 'Gagal mengambil foto',
      color: 'error'
    })
  }
}

function stopCamera() {
  // Stop detection interval if running
  if (detectionInterval.value) {
    clearInterval(detectionInterval.value)
    detectionInterval.value = null
  }
  
  // Stop media stream
  if (mediaStream.value) {
    mediaStream.value.getTracks().forEach(track => track.stop())
    mediaStream.value = null
  }
  
  cameraStarted.value = false
  faceRecognitionMode.value = false
}

function retakePhoto() {
  photoData.value = null
  faceDescriptor.value = null
  faceVerified.value = false
  faceMessage.value = ''
  startCamera()
}

// Face Recognition Mode Functions
async function startFaceRecognition() {
  console.log('Starting face recognition mode...')
  
  try {
    // Reset states
    faceDetected.value = false
    faceVerified.value = false
    faceMatchScore.value = 0
    faceDescriptor.value = null
    
    // Load models first
    if (!modelsLoaded.value) {
      loadingMessage.value = 'Memuat models face recognition...'
      loading.value = true
      await loadModels()
      modelsLoaded.value = true
      loading.value = false
    }

    // Start camera
    faceRecognitionMode.value = true
    await startCamera()
    
    // Wait for video to be fully ready with actual dimensions
    await new Promise(resolve => setTimeout(resolve, 500))
    
    // Start face detection loop
    startFaceDetectionLoop()
    
    appStore.showSnackbar({
      message: 'Posisikan wajah Anda di depan kamera',
      color: 'info'
    })
  } catch (err) {
    console.error('Face recognition start error:', err)
    loading.value = false
    faceRecognitionMode.value = false
    
    // Show detailed error message
    const errorMsg = err.message || 'Gagal memulai face recognition'
    appStore.showSnackbar({
      message: errorMsg,
      color: 'error',
      timeout: 5000
    })
    
    // Show fallback option
    setTimeout(() => {
      appStore.showSnackbar({
        message: 'Silakan gunakan foto manual untuk presensi',
        color: 'info',
        timeout: 3000
      })
    }, 1000)
  }
}

async function startFaceDetectionLoop() {
  if (!videoElement.value || !faceCanvas.value || !faceRecognitionMode.value) {
    console.warn('Cannot start detection loop: missing elements')
    return
  }

  // Clear previous interval
  if (detectionInterval.value) {
    clearInterval(detectionInterval.value)
    detectionInterval.value = null
  }

  const canvas = faceCanvas.value
  const video = videoElement.value
  
  // Wait until video is actually ready with real dimensions
  if (!video.videoWidth || !video.videoHeight) {
    console.log('Video not ready, waiting...')
    setTimeout(() => startFaceDetectionLoop(), 200)
    return
  }

  // CRITICAL FIX: Use displayed video size (getBoundingClientRect) not actual video size
  // This ensures canvas matches exactly what user sees on screen
  const videoRect = video.getBoundingClientRect()
  canvas.width = videoRect.width
  canvas.height = videoRect.height
  
  console.log('Video display size:', videoRect.width, 'x', videoRect.height)
  console.log('Video actual size:', video.videoWidth, 'x', video.videoHeight)
  
  const displaySize = { width: canvas.width, height: canvas.height }

  // Detection loop every 1000ms (lebih lambat untuk stabilitas)
  detectionInterval.value = setInterval(async () => {
    if (!faceRecognitionMode.value || !videoElement.value || faceProcessing.value) {
      return
    }

    try {
      faceProcessing.value = true
      
      // Detect face with lower score threshold for better detection
      const detection = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({
          inputSize: 416,
          scoreThreshold: 0.3
        }))
        .withFaceLandmarks()
        .withFaceDescriptor()

      // Clear canvas
      const ctx = canvas.getContext('2d')
      ctx.clearRect(0, 0, canvas.width, canvas.height)

      if (detection) {
        faceDetected.value = true
        
        // CRITICAL: Scale detection results from video size to display size
        const scaleX = canvas.width / video.videoWidth
        const scaleY = canvas.height / video.videoHeight
        
        const scaledDetection = {
          detection: {
            box: {
              x: detection.detection.box.x * scaleX,
              y: detection.detection.box.y * scaleY,
              width: detection.detection.box.width * scaleX,
              height: detection.detection.box.height * scaleY
            },
            score: detection.detection.score
          },
          landmarks: detection.landmarks,
          descriptor: detection.descriptor
        }
        
        // Scale landmarks
        if (scaledDetection.landmarks) {
          scaledDetection.landmarks = {
            positions: detection.landmarks.positions.map(pos => ({
              x: pos.x * scaleX,
              y: pos.y * scaleY
            })),
            shift: detection.landmarks.shift
          }
        }
        
        // Draw custom green box
        const box = scaledDetection.detection.box
        ctx.strokeStyle = '#4CAF50'
        ctx.lineWidth = 3
        ctx.strokeRect(box.x, box.y, box.width, box.height)
        
        // Draw landmarks if available
        if (scaledDetection.landmarks && scaledDetection.landmarks.positions) {
          ctx.fillStyle = '#4CAF50'
          scaledDetection.landmarks.positions.forEach(point => {
            ctx.beginPath()
            ctx.arc(point.x, point.y, 2, 0, 2 * Math.PI)
            ctx.fill()
          })
        }
        
        // Verify face only every 3 detections to avoid spam
        if (!faceVerified.value) {
          const descriptor = Array.from(detection.descriptor)
          try {
            const response = await faceService.verifyFace(descriptor)
            
            console.log('Face verify response:', response.data)
            console.log('Match:', response.data.match, 'Confidence:', response.data.confidence, 'Distance:', response.data.distance)
            
            // Accept if backend says match OR confidence > 30%
            const confidence = response.data.confidence || 0
            const distance = response.data.distance || 999
            
            if (response.data.match || confidence >= 0.3) {
              faceVerified.value = true
              faceMatchScore.value = Math.round(confidence * 100)
              faceDescriptor.value = descriptor
              
              // Stop detection when verified
              clearInterval(detectionInterval.value)
              detectionInterval.value = null
              
              appStore.showSnackbar({
                message: `Wajah terverifikasi! Confidence: ${faceMatchScore.value}%, Distance: ${distance.toFixed(3)}`,
                color: 'success',
                timeout: 4000
              })
            } else {
              faceVerified.value = false
              faceMatchScore.value = Math.round(confidence * 100)
              
              // Show debug info
              console.warn('Face not matched:', {
                distance: distance,
                confidence: confidence,
                threshold: response.data.threshold
              })
            }
          } catch (verifyErr) {
            console.warn('Face verification error:', verifyErr)
            if (verifyErr.response?.status === 404) {
              // Belum ada face data terdaftar
              appStore.showSnackbar({
                message: 'Wajah belum terdaftar. Silakan daftar wajah di Profile terlebih dahulu.',
                color: 'warning',
                timeout: 5000
              })
              stopCamera()
            }
            faceVerified.value = false
          }
        }
      } else {
        faceDetected.value = false
        faceVerified.value = false
      }
    } catch (err) {
      console.error('Face detection error:', err)
    } finally {
      faceProcessing.value = false
    }
  }, 500)
}

function switchToManualPhoto() {
  // Stop face recognition mode
  stopFaceRecognition()
  
  // Start manual camera
  faceRecognitionMode.value = false
  startCamera()
}

function stopFaceRecognition() {
  if (detectionInterval.value) {
    clearInterval(detectionInterval.value)
    detectionInterval.value = null
  }
  
  faceRecognitionMode.value = false
  faceDetected.value = false
  faceVerified.value = false
  faceProcessing.value = false
  faceMatchScore.value = 0
  stopCamera()
}

async function confirmFaceCheckIn() {
  if (!faceVerified.value || !faceDescriptor.value) {
    appStore.showSnackbar({
      message: 'Wajah belum terverifikasi',
      color: 'warning'
    })
    return
  }

  try {
    // Capture snapshot from video for records
    if (videoElement.value) {
      const canvas = document.createElement('canvas')
      canvas.width = videoElement.value.videoWidth
      canvas.height = videoElement.value.videoHeight
      
      const context = canvas.getContext('2d')
      context.drawImage(videoElement.value, 0, 0, canvas.width, canvas.height)
      
      // Convert to base64
      photoData.value = canvas.toDataURL('image/jpeg', 0.8)
    }
    
    // Stop camera and face recognition
    stopFaceRecognition()
    
    // Continue with check-in
    await handleSubmit()
  } catch (err) {
    console.error('Confirm face check-in error:', err)
    appStore.showSnackbar({
      message: 'Gagal melakukan presensi',
      color: 'error'
    })
  }
}

// Cleanup on unmount
onUnmounted(() => {
  stopCamera()
  if (map.value) {
    map.value.remove()
    map.value = null
  }
})

async function handleSubmit() {
  if (!canSubmit.value) return

  loading.value = true
  loadingMessage.value = todayAttendance.value ? 'Melakukan check-out...' : 'Melakukan check-in...'
  error.value = ''

  let scoreToSend = 0
  
  try {
    // Face verification (skip jika sudah terverifikasi di face recognition mode)
    if (faceDescriptor.value && !faceVerified.value) {
      loadingMessage.value = 'Memverifikasi wajah...'
      
      try {
        const verifyResult = await faceService.verifyFace(faceDescriptor.value)
        
        if (verifyResult.data && verifyResult.data.is_match) {
          scoreToSend = verifyResult.data.confidence
          faceVerified.value = true
          faceMatchScore.value = Math.round(scoreToSend * 100)
          faceMessage.value = `Wajah terverifikasi (${faceMatchScore.value}%)`
        } else {
          // Face tidak cocok tapi tetap bisa checkin (warning only)
          scoreToSend = verifyResult.data?.confidence || 0
          faceMatchScore.value = Math.round(scoreToSend * 100)
          faceMessage.value = 'Wajah tidak cocok dengan data terdaftar'
          console.warn('Face verification failed:', verifyResult)
        }
      } catch (faceErr) {
        console.warn('Face verification error:', faceErr)
        // Jika belum daftar face_data, lanjutkan tanpa verifikasi
        if (faceErr.response?.status === 404) {
          faceMessage.value = 'Data wajah belum terdaftar'
        } else {
          faceMessage.value = 'Gagal memverifikasi wajah, lanjutkan tanpa verifikasi'
        }
      }
    } else if (faceVerified.value) {
      // Sudah diverifikasi di face recognition mode
      scoreToSend = faceMatchScore.value / 100 // Convert percentage back to decimal
    }

    loadingMessage.value = todayAttendance.value ? 'Melakukan check-out...' : 'Melakukan check-in...'
    
    const endpoint = todayAttendance.value ? '/attendance/checkout' : '/attendance/checkin'
    
    const payload = {
      ...userLocation.value,
      notes: notes.value,
      photo: photoData.value,
      face_match_score: scoreToSend
    }

    if (!todayAttendance.value) {
      payload.location_id = nearestLocation.value.id
    }

    const response = await axios.post(endpoint, payload)

    appStore.showSnackbar({
      message: response.data.message + (faceVerified.value ? ' (Wajah Terverifikasi)' : ''),
      color: 'success'
    })

    // Refresh data
    await fetchTodayAttendance()
    await fetchStats()
    
    // Reset form
    notes.value = ''
    photoData.value = null
    faceDescriptor.value = null
    faceVerified.value = false
    faceMessage.value = ''
    stopCamera()
  } catch (err) {
    error.value = err.response?.data?.message || 'Terjadi kesalahan'
    console.error('Submit error:', err)
  } finally {
    loading.value = false
  }
}

function getStatusColor(status) {
  const colors = {
    present: 'success',
    late: 'warning',
    absent: 'error',
    leave: 'info',
    sick: 'purple'
  }
  return colors[status] || 'grey'
}

function getStatusText(status) {
  const texts = {
    present: 'Hadir',
    late: 'Terlambat',
    absent: 'Tidak Hadir',
    leave: 'Cuti',
    sick: 'Sakit'
  }
  return texts[status] || status
}

function formatTime(datetime) {
  return new Date(datetime).toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit'
  })
}

function exportToExcel() {
  appStore.showSnackbar({
    message: 'Fitur export akan segera tersedia',
    color: 'info'
  })
}
</script>

<style scoped>
.attendance-status-card {
  border-left: 5px solid rgb(var(--v-theme-primary));
}

.info-item {
  display: flex;
  align-items: flex-start;
  padding: 12px;
  background: rgba(var(--v-theme-surface-variant), 0.3);
  border-radius: 8px;
}

.stat-item {
  padding: 8px 0;
  border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.1);
}

.stat-item:last-child {
  border-bottom: none;
}

.attendance-map {
  width: 100%;
  height: 350px;
  z-index: 1;
}

.custom-marker {
  background: transparent;
  border: none;
}

.camera-container {
  position: relative;
  width: 100%;
  max-width: 600px;
  margin: 0 auto;
}

.camera-preview {
  width: 100%;
  height: auto;
  border-radius: 12px;
  background: #000;
  display: block;
}

.camera-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: none;
}

.face-guide {
  width: 200px;
  height: 260px;
  border: 3px solid rgba(255, 255, 255, 0.8);
  border-radius: 50%;
  box-shadow: 0 0 20px rgba(255, 255, 255, 0.3);
}

.camera-actions {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
}

.photo-preview-container {
  width: 100%;
  max-width: 600px;
  margin: 0 auto;
}

.photo-preview {
  width: 100%;
  height: auto;
  border-radius: 12px;
  display: block;
}

/* Face Recognition Styles */
.face-canvas-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  object-fit: contain; /* Match video's object-fit */
}

.face-status-overlay {
  position: absolute;
  top: 16px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 10;
  transition: all 0.3s ease;
}

.location-info-overlay {
  position: absolute;
  bottom: 16px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 10;
}

.face-status-overlay.face-detected {
  animation: pulse 1.5s ease-in-out infinite;
}

.face-status-overlay.face-verified {
  animation: none;
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
    transform: translateX(-50%) scale(1);
  }
  50% {
    opacity: 0.8;
    transform: translateX(-50%) scale(1.05);
  }
}

.photo-actions {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
}
</style>
