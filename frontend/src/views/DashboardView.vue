<template>
  <div class="dashboard-container">
    <!-- Welcome Section with Gradient -->
    <v-card class="welcome-card mb-6" elevation="0">
      <v-card-text class="pa-8">
        <v-row align="center">
          <v-col cols="12" md="8">
            <div class="d-flex align-center mb-2">
              <v-avatar size="64" class="mr-4 pulse-avatar">
                <v-icon size="40" color="white">mdi-hand-wave</v-icon>
              </v-avatar>
              <div>
                <h1 class="text-h3 font-weight-bold mb-1">
                  {{ $t('dashboard.welcome') }}, {{ user?.full_name }}!
                </h1>
                <p class="text-h6 text-medium-emphasis mb-0">{{ currentDate }}</p>
                <v-chip size="small" color="success" class="mt-2">
                  <v-icon start size="small">mdi-circle</v-icon>
                  Ready to work
                </v-chip>
              </div>
            </div>
          </v-col>
          <v-col cols="12" md="4" class="text-right">
            <v-btn
              color="primary"
              size="x-large"
              elevation="8"
              rounded="lg"
              class="modern-btn"
              :to="'/attendance'"
            >
              <v-icon left size="large">mdi-fingerprint</v-icon>
              Presensi Masuk
            </v-btn>
          </v-col>
        </v-row>
      </v-card-text>
    </v-card>

    <!-- Modern Stats Cards with Gradients -->
    <v-row>
      <v-col cols="12" sm="6" md="3">
        <v-card class="modern-stat-card blue-gradient" elevation="0">
          <v-card-text class="pa-6">
            <div class="d-flex justify-space-between align-center">
              <div>
                <p class="text-subtitle-2 font-weight-medium mb-2 text-white opacity-90">
                  Total Karyawan
                </p>
                <h2 class="text-h3 font-weight-bold text-white mb-1">{{ stats.totalEmployees }}</h2>
                <v-chip size="x-small" color="white" variant="outlined" class="opacity-80">
                  <v-icon start size="x-small">mdi-trending-up</v-icon>
                  +12% bulan ini
                </v-chip>
              </div>
              <v-avatar size="72" color="white" variant="flat" class="stat-icon">
                <v-icon size="40" color="primary">mdi-account-group</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" sm="6" md="3">
        <v-card class="modern-stat-card green-gradient" elevation="0">
          <v-card-text class="pa-6">
            <div class="d-flex justify-space-between align-center">
              <div>
                <p class="text-subtitle-2 font-weight-medium mb-2 text-white opacity-90">
                  Hadir Hari Ini
                </p>
                <h2 class="text-h3 font-weight-bold text-white mb-1">{{ stats.presentToday }}</h2>
                <v-chip size="x-small" color="white" variant="outlined" class="opacity-80">
                  <v-icon start size="x-small">mdi-check</v-icon>
                  95% hadir
                </v-chip>
              </div>
              <v-avatar size="72" color="white" variant="flat" class="stat-icon">
                <v-icon size="40" color="success">mdi-check-circle</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" sm="6" md="3">
        <v-card class="modern-stat-card orange-gradient" elevation="0">
          <v-card-text class="pa-6">
            <div class="d-flex justify-space-between align-center">
              <div>
                <p class="text-subtitle-2 font-weight-medium mb-2 text-white opacity-90">
                  Terlambat
                </p>
                <h2 class="text-h3 font-weight-bold text-white mb-1">{{ stats.lateToday }}</h2>
                <v-chip size="x-small" color="white" variant="outlined" class="opacity-80">
                  <v-icon start size="x-small">mdi-clock-alert</v-icon>
                  -3 dari kemarin
                </v-chip>
              </div>
              <v-avatar size="72" color="white" variant="flat" class="stat-icon">
                <v-icon size="40" color="warning">mdi-clock-alert-outline</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" sm="6" md="3">
        <v-card class="modern-stat-card purple-gradient" elevation="0">
          <v-card-text class="pa-6">
            <div class="d-flex justify-space-between align-center">
              <div>
                <p class="text-subtitle-2 font-weight-medium mb-2 text-white opacity-90">
                  Cuti/Izin
                </p>
                <h2 class="text-h3 font-weight-bold text-white mb-1">{{ stats.onLeave }}</h2>
                <v-chip size="x-small" color="white" variant="outlined" class="opacity-80">
                  <v-icon start size="x-small">mdi-calendar</v-icon>
                  2 approved
                </v-chip>
              </div>
              <v-avatar size="72" color="white" variant="flat" class="stat-icon">
                <v-icon size="40" color="purple">mdi-calendar-clock</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Charts and Activities -->
    <v-row class="mt-4">
      <v-col cols="12" md="8">
        <v-card class="modern-card" elevation="0">
          <v-card-title class="pa-6">
            <div class="d-flex align-center">
              <v-avatar size="40" color="primary" variant="tonal" class="mr-3">
                <v-icon>mdi-chart-line</v-icon>
              </v-avatar>
              <div>
                <div class="text-h6 font-weight-bold">Grafik Kehadiran</div>
                <div class="text-caption text-medium-emphasis">7 hari terakhir</div>
              </div>
            </div>
          </v-card-title>
          <v-card-text class="pa-6">
            <div class="chart-container">
              <p class="text-center text-h6 text-medium-emphasis">Chart will be rendered here (Chart.js)</p>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="4">
        <v-card class="modern-card" elevation="0">
          <v-card-title class="pa-6">
            <div class="d-flex align-center">
              <v-avatar size="40" color="success" variant="tonal" class="mr-3">
                <v-icon>mdi-lightning-bolt</v-icon>
              </v-avatar>
              <div>
                <div class="text-h6 font-weight-bold">Aksi Cepat</div>
                <div class="text-caption text-medium-emphasis">Shortcut menu</div>
              </div>
            </div>
          </v-card-title>
          <v-card-text class="pa-4">
            <v-list class="modern-action-list">
              <v-list-item
                v-for="action in quickActions"
                :key="action.title"
                :to="action.to"
                class="modern-action-item"
                rounded="lg"
              >
                <template v-slot:prepend>
                  <v-avatar :color="action.color" variant="tonal" size="40">
                    <v-icon>{{ action.icon }}</v-icon>
                  </v-avatar>
                </template>
                <v-list-item-title class="font-weight-medium">{{ action.title }}</v-list-item-title>
                <template v-slot:append>
                  <v-icon size="small">mdi-chevron-right</v-icon>
                </template>
              </v-list-item>
            </v-list>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Recent Activities -->
    <v-row class="mt-4">
      <v-col cols="12">
        <v-card class="modern-card" elevation="0">
          <v-card-title class="pa-6">
            <div class="d-flex align-center justify-space-between">
              <div class="d-flex align-center">
                <v-avatar size="40" color="info" variant="tonal" class="mr-3">
                  <v-icon>mdi-history</v-icon>
                </v-avatar>
                <div>
                  <div class="text-h6 font-weight-bold">Aktivitas Terbaru</div>
                  <div class="text-caption text-medium-emphasis">Update realtime</div>
                </div>
              </div>
              <v-btn variant="text" size="small">Lihat Semua</v-btn>
            </div>
          </v-card-title>
          <v-card-text class="pa-6">
            <v-timeline density="compact" align="start" side="end" class="modern-timeline">
              <v-timeline-item
                v-for="activity in recentActivities"
                :key="activity.id"
                :dot-color="activity.color"
                size="small"
                class="mb-4"
              >
                <template v-slot:icon>
                  <v-icon size="small">{{ activity.icon || 'mdi-circle' }}</v-icon>
                </template>
                <v-card class="activity-card" elevation="0">
                  <v-card-text class="pa-4">
                    <div class="d-flex justify-space-between align-center">
                      <div>
                        <div class="font-weight-bold mb-1">{{ activity.title }}</div>
                        <p class="text-caption text-medium-emphasis mb-0">{{ activity.description }}</p>
                      </div>
                      <v-chip size="x-small" variant="tonal">{{ activity.time }}</v-chip>
                    </div>
                  </v-card-text>
                </v-card>
              </v-timeline-item>
            </v-timeline>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { storeToRefs } from 'pinia'

const authStore = useAuthStore()
const { user } = storeToRefs(authStore)

const currentDate = computed(() => {
  return new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
})

const stats = ref({
  totalEmployees: 0,
  presentToday: 0,
  lateToday: 0,
  onLeave: 0
})

const quickActions = ref([
  { title: 'Presensi', icon: 'mdi-fingerprint', to: '/attendance', color: 'primary' },
  { title: 'Ajukan Cuti', icon: 'mdi-calendar-plus', to: '/leave/request', color: 'success' },
  { title: 'Lihat Slip Gaji', icon: 'mdi-file-document', to: '/payroll/payslips', color: 'info' },
  { title: 'Data Karyawan', icon: 'mdi-account-group', to: '/employees', color: 'purple' },
])

const recentActivities = ref([
  {
    id: 1,
    title: 'Presensi Masuk',
    description: 'Anda melakukan presensi masuk',
    time: '2 jam lalu',
    color: 'success',
    icon: 'mdi-login'
  },
  {
    id: 2,
    title: 'Cuti Disetujui',
    description: 'Pengajuan cuti Anda telah disetujui',
    time: '1 hari lalu',
    color: 'info',
    icon: 'mdi-check-circle'
  },
])

onMounted(async () => {
  // Load dashboard data
  // In real app, fetch from API
  stats.value = {
    totalEmployees: 150,
    presentToday: 142,
    lateToday: 8,
    onLeave: 5
  }
})
</script>

<style scoped>
/* Dashboard Container */
.dashboard-container {
  animation: fadeIn 0.5s ease-in;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Welcome Card */
.welcome-card {
  background: linear-gradient(135deg, 
    rgba(var(--v-theme-primary), 0.1) 0%, 
    rgba(var(--v-theme-secondary), 0.05) 100%);
  border-radius: 20px !important;
  border: 1px solid rgba(var(--v-theme-primary), 0.1);
  overflow: hidden;
  position: relative;
}

.welcome-card::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -50%;
  width: 200%;
  height: 200%;
  background: radial-gradient(circle, rgba(var(--v-theme-primary), 0.1) 0%, transparent 70%);
  animation: rotate 30s linear infinite;
}

@keyframes rotate {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.pulse-avatar {
  background: linear-gradient(135deg, rgb(var(--v-theme-primary)) 0%, rgb(var(--v-theme-secondary)) 100%);
  animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {
  0%, 100% {
    transform: scale(1);
    box-shadow: 0 0 0 0 rgba(var(--v-theme-primary), 0.7);
  }
  50% {
    transform: scale(1.05);
    box-shadow: 0 0 0 10px rgba(var(--v-theme-primary), 0);
  }
}

.modern-btn {
  box-shadow: 0 8px 24px rgba(var(--v-theme-primary), 0.35) !important;
  transition: all 0.3s ease !important;
}

.modern-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 32px rgba(var(--v-theme-primary), 0.45) !important;
}

/* Modern Stat Cards */
.modern-stat-card {
  border-radius: 20px !important;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  overflow: hidden;
  position: relative;
}

.modern-stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: 150px;
  height: 150px;
  background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
  border-radius: 50%;
  transform: translate(30%, -30%);
}

.modern-stat-card:hover {
  transform: translateY(-8px) scale(1.02);
  box-shadow: 0 20px 40px rgba(0,0,0,0.15) !important;
}

.blue-gradient {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.green-gradient {
  background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
}

.orange-gradient {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.purple-gradient {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.stat-icon {
  transition: all 0.3s ease;
  box-shadow: 0 8px 16px rgba(0,0,0,0.1);
}

.modern-stat-card:hover .stat-icon {
  transform: rotate(10deg) scale(1.1);
}

/* Modern Cards */
.modern-card {
  border-radius: 20px !important;
  border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  transition: all 0.3s ease;
}

.modern-card:hover {
  border-color: rgba(var(--v-theme-primary), 0.3);
  box-shadow: 0 8px 24px rgba(var(--v-theme-primary), 0.12) !important;
}

.chart-container {
  min-height: 300px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, rgba(var(--v-theme-surface-variant), 0.3) 0%, transparent 100%);
  border-radius: 12px;
  padding: 24px;
}

/* Modern Action List */
.modern-action-list {
  background: transparent !important;
}

.modern-action-item {
  margin-bottom: 8px;
  transition: all 0.3s ease;
}

.modern-action-item:hover {
  background: rgba(var(--v-theme-primary), 0.08) !important;
  transform: translateX(8px);
}

/* Modern Timeline */
.modern-timeline {
  padding-left: 24px;
}

.activity-card {
  background: rgba(var(--v-theme-surface-variant), 0.5);
  border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  border-radius: 12px;
  transition: all 0.3s ease;
}

.activity-card:hover {
  background: rgba(var(--v-theme-primary), 0.05);
  border-color: rgba(var(--v-theme-primary), 0.2);
  transform: translateX(4px);
}

/* Smooth Animations */
* {
  transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
}
</style>
