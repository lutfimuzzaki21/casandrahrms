<template>
  <v-container fluid>
    <!-- Header -->
    <v-row>
      <v-col cols="12">
        <div class="d-flex justify-space-between align-center mb-4">
          <div>
            <h2 class="text-h4 font-weight-bold">Saldo Cuti</h2>
            <p class="text-grey">Lihat sisa kuota cuti Anda</p>
          </div>
          <v-select
            v-model="selectedYear"
            :items="yearOptions"
            label="Tahun"
            variant="outlined"
            density="comfortable"
            style="max-width: 150px"
          />
        </div>
      </v-col>
    </v-row>

    <!-- Summary Cards -->
    <v-row v-if="activeBalance.length > 0">
      <v-col cols="12" md="4">
        <v-card class="stat-card blue-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="56" class="mr-4">mdi-calendar-check</v-icon>
              <div>
                <div class="text-h3 font-weight-bold">{{ totalMax }}</div>
                <div class="text-body-1">Total Kuota</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
      
      <v-col cols="12" md="4">
        <v-card class="stat-card red-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="56" class="mr-4">mdi-calendar-remove</v-icon>
              <div>
                <div class="text-h3 font-weight-bold">{{ totalUsed }}</div>
                <div class="text-body-1">Sudah Digunakan</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
      
      <v-col cols="12" md="4">
        <v-card class="stat-card green-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="56" class="mr-4">mdi-calendar-blank</v-icon>
              <div>
                <div class="text-h3 font-weight-bold">{{ totalRemaining }}</div>
                <div class="text-body-1">Sisa Kuota</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Balance Cards -->
    <v-row class="mt-4">
      <v-col
        v-for="item in activeBalance"
        :key="item.leave_type_id"
        cols="12"
        md="6"
        lg="4"
      >
        <v-card class="balance-card" :style="{ borderTop: `4px solid ${item.color}` }">
          <v-card-text>
            <div class="d-flex justify-space-between align-center mb-4">
              <div class="flex-grow-1">
                <div class="d-flex align-center mb-1">
                  <v-chip :color="item.color" size="x-small" class="mr-2" />
                  <h3 class="text-h6 font-weight-bold mb-0">{{ item.name }}</h3>
                </div>
                <p class="text-caption text-grey mb-0">{{ item.code }}</p>
              </div>
              <v-chip :color="item.color" variant="tonal" size="small">
                <span class="font-weight-bold">{{ item.remaining_days }}</span>
                <span class="mx-1">/</span>
                <span>{{ item.max_days || '∞' }}</span>
              </v-chip>
            </div>

            <!-- Progress Bar -->
            <div v-if="item.max_days" class="mb-2">
              <v-progress-linear
                :model-value="getProgressPercentage(item)"
                :color="getProgressColor(item)"
                height="8"
                rounded
              />
              <div class="d-flex justify-space-between mt-1">
                <span class="text-caption">{{ item.used_days }} digunakan</span>
                <span class="text-caption font-weight-bold">{{ getProgressPercentage(item) }}%</span>
              </div>
            </div>

            <!-- Stats Grid -->
            <v-row dense class="mt-4">
              <v-col cols="6">
                <div class="stat-box" :style="{ borderLeft: `3px solid ${item.color}` }">
                  <div class="text-caption text-grey mb-1">Kuota Awal</div>
                  <div class="text-h5 font-weight-bold" :style="{ color: item.color }">{{ item.max_days || '∞' }}</div>
                  <div class="text-caption">hari</div>
                </div>
              </v-col>
              <v-col cols="6">
                <div class="stat-box" style="border-left: 3px solid #f44336">
                  <div class="text-caption text-grey mb-1">Terpakai</div>
                  <div class="text-h5 font-weight-bold text-error">{{ item.used_days }}</div>
                  <div class="text-caption">hari</div>
                </div>
              </v-col>
            </v-row>

            <v-divider class="my-3" />

            <!-- Remaining Days -->
            <div class="remaining-box" :style="{ background: `linear-gradient(135deg, ${item.color}15 0%, ${item.color}05 100%)` }">
              <div class="text-caption text-grey mb-1">Sisa Kuota Cuti</div>
              <div class="d-flex align-center justify-center">
                <div class="text-h3 font-weight-bold" :style="{ color: item.color }">
                  {{ item.remaining_days }}
                </div>
                <div class="text-body-1 ml-2 text-grey">hari</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <!-- Empty State -->
      <v-col v-if="!loading && activeBalance.length === 0" cols="12">
        <v-card elevation="0">
          <v-card-text class="text-center py-12">
            <v-icon size="64" color="grey">mdi-calendar-blank</v-icon>
            <h3 class="text-h6 mt-4">Tidak Ada Data Saldo Cuti</h3>
            <p class="text-grey">Belum ada data saldo cuti untuk tahun ini</p>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Loading State -->
    <v-row v-if="loading">
      <v-col
        v-for="i in 3"
        :key="i"
        cols="12"
        md="6"
        lg="4"
      >
        <v-skeleton-loader type="card" />
      </v-col>
    </v-row>

    <!-- Leave History Table -->
    <v-card v-if="activeBalance.length > 0" class="mt-6" elevation="0">
      <v-card-title>
        <v-icon class="mr-2">mdi-history</v-icon>
        Riwayat Penggunaan Cuti
      </v-card-title>
      
      <v-card-text>
        <v-data-table
          :headers="headers"
          :items="leaveHistory"
          :loading="loading"
          :items-per-page="10"
          class="elevation-0"
        >
          <template #item.leave_type_name="{ item }">
            <v-chip :color="item.leave_type_color" size="small">
              {{ item.leave_type_name }}
            </v-chip>
          </template>
          
          <template #item.dates="{ item }">
            <div>
              <div class="font-weight-medium">{{ formatDate(item.start_date) }}</div>
              <div class="text-grey text-caption">s/d {{ formatDate(item.end_date) }}</div>
            </div>
          </template>
          
          <template #item.total_days="{ item }">
            <div class="text-center">
              <v-chip size="small" variant="outlined">{{ item.total_days }} hari</v-chip>
            </div>
          </template>
          
          <template #item.status="{ item }">
            <v-chip :color="getStatusColor(item.status)" size="small">
              <v-icon start size="small">{{ getStatusIcon(item.status) }}</v-icon>
              {{ getStatusText(item.status) }}
            </v-chip>
          </template>
        </v-data-table>
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useLeaveStore } from '@/stores/leave'
import { storeToRefs } from 'pinia'

const leaveStore = useLeaveStore()
const { balance, myRequests, loading } = storeToRefs(leaveStore)

// Year selector
const selectedYear = ref(new Date().getFullYear())
const yearOptions = computed(() => {
  const currentYear = new Date().getFullYear()
  return [currentYear - 1, currentYear, currentYear + 1]
})

// Computed
const totalMax = computed(() => {
  return activeBalance.value.reduce((sum, item) => {
    return sum + (item.max_days || 0)
  }, 0)
})

const totalUsed = computed(() => {
  return activeBalance.value.reduce((sum, item) => sum + item.used_days, 0)
})

const totalRemaining = computed(() => {
  return activeBalance.value.reduce((sum, item) => sum + item.remaining_days, 0)
})

const leaveHistory = computed(() => {
  return myRequests.value.filter(r => {
    const year = new Date(r.start_date).getFullYear()
    return year === selectedYear.value && r.status === 'approved'
  })
})

// Filter balance to only show active leave types
const activeBalance = computed(() => {
  return balance.value.filter(b => b.status === 'active')
})

// Table
const headers = [
  { title: 'Jenis Cuti', key: 'leave_type_name', sortable: true },
  { title: 'Tanggal', key: 'dates', sortable: false },
  { title: 'Durasi', key: 'total_days', align: 'center', sortable: true },
  { title: 'Status', key: 'status', sortable: true }
]

// Methods
const getProgressPercentage = (item) => {
  if (!item.max_days) return 0
  return Math.round((item.used_days / item.max_days) * 100)
}

const getProgressColor = (item) => {
  const percentage = getProgressPercentage(item)
  if (percentage >= 90) return 'error'
  if (percentage >= 70) return 'warning'
  return 'success'
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  })
}

const getStatusColor = (status) => {
  const colors = {
    pending: 'orange',
    approved: 'green',
    rejected: 'red',
    cancelled: 'grey'
  }
  return colors[status] || 'grey'
}

const getStatusIcon = (status) => {
  const icons = {
    pending: 'mdi-clock-outline',
    approved: 'mdi-check-circle',
    rejected: 'mdi-close-circle',
    cancelled: 'mdi-cancel'
  }
  return icons[status] || 'mdi-help-circle'
}

const getStatusText = (status) => {
  const texts = {
    pending: 'Menunggu',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    cancelled: 'Dibatalkan'
  }
  return texts[status] || status
}

// Watchers
watch(selectedYear, (newYear) => {
  leaveStore.fetchBalance(newYear)
  leaveStore.fetchMyRequests({ year: newYear })
})

// Lifecycle
onMounted(async () => {
  await leaveStore.fetchBalance(selectedYear.value)
  await leaveStore.fetchMyRequests({ year: selectedYear.value })
})
</script>

<style scoped>
.stat-card {
  border-radius: 16px;
  overflow: hidden;
  transition: all 0.3s;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.blue-gradient {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.red-gradient {
  background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
  color: white;
}

.green-gradient {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
}

.balance-card {
  border-radius: 16px;
  transition: all 0.3s;
  height: 100%;
}

.balance-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.stat-box {
  background: rgba(0, 0, 0, 0.02);
  padding: 16px;
  border-radius: 12px;
  text-align: center;
  transition: all 0.3s;
}

.stat-box:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.remaining-box {
  margin-top: 16px;
  padding: 20px;
  border-radius: 12px;
  text-align: center;
}

</style>
