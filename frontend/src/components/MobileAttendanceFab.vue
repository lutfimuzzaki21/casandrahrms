<template>
  <v-card
    class="attendance-fab-card"
    :class="{ 'expanded': expanded }"
    elevation="12"
  >
    <!-- Collapsed State - Floating Action Button -->
    <div v-if="!expanded" class="fab-container" @click="expanded = true">
      <v-avatar size="72" color="primary" class="fab-button">
        <v-icon size="36" color="white">mdi-fingerprint</v-icon>
      </v-avatar>
      <div class="fab-label">
        <div class="text-subtitle-2 font-weight-bold">Absensi</div>
        <div class="text-caption">{{ currentTime }}</div>
      </div>
    </div>

    <!-- Expanded State - Clock In/Out Interface -->
    <div v-else class="expanded-content">
      <!-- Header -->
      <div class="d-flex align-center pa-4 bg-primary">
        <v-icon size="32" color="white" class="mr-3">mdi-fingerprint</v-icon>
        <div class="flex-grow-1">
          <div class="text-h6 font-weight-bold text-white">Absensi</div>
          <div class="text-caption text-white opacity-80">{{ currentDate }}</div>
        </div>
        <v-btn icon size="small" variant="text" @click="expanded = false">
          <v-icon color="white">mdi-close</v-icon>
        </v-btn>
      </div>

      <v-divider></v-divider>

      <!-- Current Time -->
      <div class="text-center py-6 bg-gradient">
        <div class="text-h2 font-weight-bold primary--text mb-2">
          {{ currentTime }}
        </div>
        <div class="text-subtitle-1 text-medium-emphasis">
          {{ currentDay }}
        </div>
      </div>

      <v-divider></v-divider>

      <!-- Today's Status -->
      <div class="pa-4">
        <div class="d-flex align-center mb-3">
          <v-icon :color="todayStatus.clockIn ? 'success' : 'grey'" class="mr-2">
            mdi-login
          </v-icon>
          <div class="flex-grow-1">
            <div class="text-caption text-medium-emphasis">Clock In</div>
            <div class="text-subtitle-2 font-weight-medium">
              {{ todayStatus.clockIn || '-' }}
            </div>
          </div>
        </div>
        <div class="d-flex align-center">
          <v-icon :color="todayStatus.clockOut ? 'error' : 'grey'" class="mr-2">
            mdi-logout
          </v-icon>
          <div class="flex-grow-1">
            <div class="text-caption text-medium-emphasis">Clock Out</div>
            <div class="text-subtitle-2 font-weight-medium">
              {{ todayStatus.clockOut || '-' }}
            </div>
          </div>
        </div>
      </div>

      <v-divider></v-divider>

      <!-- Location (if available) -->
      <div v-if="currentLocation" class="pa-4">
        <div class="d-flex align-center">
          <v-icon color="primary" class="mr-2">mdi-map-marker</v-icon>
          <div class="flex-grow-1">
            <div class="text-caption text-medium-emphasis">Lokasi</div>
            <div class="text-body-2">{{ currentLocation }}</div>
          </div>
          <v-chip size="small" color="success" variant="flat">
            <v-icon start size="small">mdi-check</v-icon>
            Valid
          </v-chip>
        </div>
      </div>

      <v-divider></v-divider>

      <!-- Action Buttons -->
      <div class="pa-4">
        <v-btn
          v-if="!todayStatus.clockIn"
          block
          size="x-large"
          color="success"
          variant="elevated"
          class="mb-2"
          @click="handleClockIn"
          :loading="loading"
        >
          <v-icon start size="large">mdi-login</v-icon>
          <span class="text-h6">Clock In</span>
        </v-btn>

        <v-btn
          v-else-if="!todayStatus.clockOut"
          block
          size="x-large"
          color="error"
          variant="elevated"
          class="mb-2"
          @click="handleClockOut"
          :loading="loading"
        >
          <v-icon start size="large">mdi-logout</v-icon>
          <span class="text-h6">Clock Out</span>
        </v-btn>

        <v-btn
          v-else
          block
          size="x-large"
          color="grey"
          variant="outlined"
          disabled
        >
          <v-icon start>mdi-check-circle</v-icon>
          Absensi Selesai
        </v-btn>
      </div>
    </div>
  </v-card>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  todayStatus: {
    type: Object,
    default: () => ({
      clockIn: null,
      clockOut: null
    })
  }
})

const emit = defineEmits(['clock-in', 'clock-out'])

const expanded = ref(false)
const loading = ref(false)
const currentTime = ref('')
const currentDate = ref('')
const currentDay = ref('')
const currentLocation = ref(null)
let timeInterval = null

// Update time every second
const updateTime = () => {
  const now = new Date()
  currentTime.value = now.toLocaleTimeString('id-ID', { 
    hour: '2-digit', 
    minute: '2-digit',
    second: '2-digit'
  })
  currentDate.value = now.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
  currentDay.value = now.toLocaleDateString('id-ID', { weekday: 'long' })
}

// Get current location
const getCurrentLocation = () => {
  if ('geolocation' in navigator) {
    navigator.geolocation.getCurrentPosition(
      (position) => {
        currentLocation.value = `${position.coords.latitude.toFixed(6)}, ${position.coords.longitude.toFixed(6)}`
      },
      (error) => {
        console.error('Error getting location:', error)
        currentLocation.value = 'Lokasi tidak tersedia'
      }
    )
  }
}

const handleClockIn = async () => {
  loading.value = true
  try {
    const location = await getLocation()
    emit('clock-in', { location })
    expanded.value = false
  } catch (error) {
    console.error('Clock in failed:', error)
  } finally {
    loading.value = false
  }
}

const handleClockOut = async () => {
  loading.value = true
  try {
    const location = await getLocation()
    emit('clock-out', { location })
    expanded.value = false
  } catch (error) {
    console.error('Clock out failed:', error)
  } finally {
    loading.value = false
  }
}

const getLocation = () => {
  return new Promise((resolve, reject) => {
    if ('geolocation' in navigator) {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          resolve({
            latitude: position.coords.latitude,
            longitude: position.coords.longitude
          })
        },
        (error) => reject(error)
      )
    } else {
      reject(new Error('Geolocation not supported'))
    }
  })
}

onMounted(() => {
  updateTime()
  timeInterval = setInterval(updateTime, 1000)
  getCurrentLocation()
})

onUnmounted(() => {
  if (timeInterval) clearInterval(timeInterval)
})
</script>

<style scoped>
.attendance-fab-card {
  position: fixed;
  bottom: 80px;
  right: 16px;
  z-index: 1000;
  border-radius: 24px;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  background: white;
}

.attendance-fab-card.expanded {
  bottom: 50%;
  right: 50%;
  transform: translate(50%, 50%);
  width: 90vw;
  max-width: 400px;
  border-radius: 16px;
}

.fab-container {
  display: flex;
  align-items: center;
  padding: 12px 20px 12px 12px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.fab-container:hover {
  transform: scale(1.05);
}

.fab-button {
  box-shadow: 0 4px 12px rgba(var(--v-theme-primary), 0.4);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% {
    box-shadow: 0 4px 12px rgba(var(--v-theme-primary), 0.4);
  }
  50% {
    box-shadow: 0 4px 20px rgba(var(--v-theme-primary), 0.6);
  }
}

.fab-label {
  margin-left: 12px;
}

.expanded-content {
  width: 100%;
}

.bg-gradient {
  background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.05) 0%, rgba(var(--v-theme-primary), 0.1) 100%);
}

/* Touch-friendly buttons */
.v-btn {
  min-height: 48px;
  font-size: 16px;
  letter-spacing: 0.5px;
}

/* Smooth transitions */
.attendance-fab-card * {
  transition: all 0.3s ease;
}
</style>
