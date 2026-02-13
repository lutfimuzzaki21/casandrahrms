<template>
  <v-container fluid>
    <v-row>
      <v-col cols="12">
        <v-card>
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2">mdi-clipboard-text</v-icon>
            <span>{{ $t('nav.attendanceRecord') }}</span>
            <v-spacer></v-spacer>
            <v-btn
              color="primary"
              prepend-icon="mdi-download"
              @click="exportData"
            >
              Export
            </v-btn>
          </v-card-title>

          <!-- Filters -->
          <v-card-text>
            <v-row>
              <v-col cols="12" md="3">
                <v-text-field
                  v-model="filters.search"
                  prepend-inner-icon="mdi-magnify"
                  label="Cari karyawan..."
                  hide-details
                  clearable
                  @input="loadRecords"
                ></v-text-field>
              </v-col>
              <v-col cols="12" md="3">
                <v-select
                  v-model="filters.department"
                  :items="departments"
                  item-title="name"
                  item-value="id"
                  label="Departemen"
                  hide-details
                  clearable
                  @update:model-value="loadRecords"
                ></v-select>
              </v-col>
              <v-col cols="12" md="3">
                <v-text-field
                  v-model="filters.dateFrom"
                  type="date"
                  label="Dari Tanggal"
                  hide-details
                  @change="loadRecords"
                ></v-text-field>
              </v-col>
              <v-col cols="12" md="3">
                <v-text-field
                  v-model="filters.dateTo"
                  type="date"
                  label="Sampai Tanggal"
                  hide-details
                  @change="loadRecords"
                  :max="new Date().toISOString().split('T')[0]"
                ></v-text-field>
              </v-col>
            </v-row>
          </v-card-text>

          <!-- Statistics Cards -->
          <v-card-text>
            <v-row>
              <v-col cols="12" md="3">
                <v-card color="primary" dark>
                  <v-card-text>
                    <div class="text-h6">{{ stats.totalPresent }}</div>
                    <div class="text-caption">Total Hadir</div>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="12" md="3">
                <v-card color="success" dark>
                  <v-card-text>
                    <div class="text-h6">{{ stats.onTime }}</div>
                    <div class="text-caption">Tepat Waktu</div>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="12" md="3">
                <v-card color="warning" dark>
                  <v-card-text>
                    <div class="text-h6">{{ stats.late }}</div>
                    <div class="text-caption">Terlambat</div>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="12" md="3">
                <v-card color="error" dark>
                  <v-card-text>
                    <div class="text-h6">{{ stats.absent }}</div>
                    <div class="text-caption">Tidak Hadir</div>
                  </v-card-text>
                </v-card>
              </v-col>
            </v-row>
          </v-card-text>

          <!-- Data Table -->
          <v-data-table
            :headers="headers"
            :items="records"
            :loading="loading"
            :items-per-page="10"
            class="elevation-0"
          >
            <template v-slot:item.employee_name="{ item }">
              <div class="d-flex align-center">
                <v-avatar size="32" class="mr-2">
                  <v-img
                    v-if="item.employee_photo"
                    :src="item.employee_photo"
                  ></v-img>
                  <v-icon v-else>mdi-account</v-icon>
                </v-avatar>
                <div>
                  <div class="font-weight-medium">{{ item.employee_name }}</div>
                  <div class="text-caption text-grey">{{ item.employee_id }}</div>
                </div>
              </div>
            </template>

            <template v-slot:item.date="{ item }">
              {{ formatDate(item.date) }}
            </template>

            <template v-slot:item.check_in="{ item }">
              <div v-if="item.check_in">
                <v-icon size="small" :color="item.is_late ? 'warning' : 'success'">
                  mdi-clock-in
                </v-icon>
                {{ item.check_in }}
                <v-chip
                  v-if="item.is_late"
                  size="x-small"
                  color="warning"
                  class="ml-1"
                >
                  Terlambat
                </v-chip>
              </div>
              <span v-else class="text-grey">-</span>
            </template>

            <template v-slot:item.check_out="{ item }">
              <div v-if="item.check_out">
                <v-icon size="small" color="error">mdi-clock-out</v-icon>
                {{ item.check_out }}
              </div>
              <span v-else class="text-grey">-</span>
            </template>

            <template v-slot:item.work_hours="{ item }">
              <v-chip
                v-if="item.work_hours"
                :color="item.work_hours >= 8 ? 'success' : 'warning'"
                size="small"
              >
                {{ item.work_hours }} jam
              </v-chip>
              <span v-else class="text-grey">-</span>
            </template>

            <template v-slot:item.status="{ item }">
              <v-chip
                :color="getStatusColor(item.status)"
                size="small"
                dark
              >
                {{ item.status }}
              </v-chip>
            </template>

            <template v-slot:item.actions="{ item }">
              <v-btn
                icon="mdi-eye"
                size="small"
                variant="text"
                @click="viewDetail(item)"
              ></v-btn>
            </template>
          </v-data-table>
        </v-card>
      </v-col>
    </v-row>

    <!-- Detail Dialog -->
    <v-dialog v-model="detailDialog" max-width="600">
      <v-card v-if="selectedRecord">
        <v-card-title>
          Detail Presensi
          <v-spacer></v-spacer>
          <v-btn icon="mdi-close" variant="text" @click="detailDialog = false"></v-btn>
        </v-card-title>
        <v-divider></v-divider>
        <v-card-text>
          <v-row>
            <v-col cols="12" class="text-center">
              <v-avatar size="80">
                <v-img
                  v-if="selectedRecord.employee_photo"
                  :src="selectedRecord.employee_photo"
                ></v-img>
                <v-icon v-else size="40">mdi-account</v-icon>
              </v-avatar>
              <div class="text-h6 mt-2">{{ selectedRecord.employee_name }}</div>
              <div class="text-caption text-grey">{{ selectedRecord.employee_id }}</div>
            </v-col>

            <v-col cols="12">
              <v-list>
                <v-list-item>
                  <template v-slot:prepend>
                    <v-icon>mdi-calendar</v-icon>
                  </template>
                  <v-list-item-title>Tanggal</v-list-item-title>
                  <v-list-item-subtitle>{{ formatDate(selectedRecord.date) }}</v-list-item-subtitle>
                </v-list-item>

                <v-list-item>
                  <template v-slot:prepend>
                    <v-icon>mdi-clock-in</v-icon>
                  </template>
                  <v-list-item-title>Check In</v-list-item-title>
                  <v-list-item-subtitle>{{ selectedRecord.check_in || '-' }}</v-list-item-subtitle>
                </v-list-item>

                <v-list-item>
                  <template v-slot:prepend>
                    <v-icon>mdi-clock-out</v-icon>
                  </template>
                  <v-list-item-title>Check Out</v-list-item-title>
                  <v-list-item-subtitle>{{ selectedRecord.check_out || '-' }}</v-list-item-subtitle>
                </v-list-item>

                <v-list-item>
                  <template v-slot:prepend>
                    <v-icon>mdi-clock</v-icon>
                  </template>
                  <v-list-item-title>Jam Kerja</v-list-item-title>
                  <v-list-item-subtitle>{{ selectedRecord.work_hours || '0' }} jam</v-list-item-subtitle>
                </v-list-item>

                <v-list-item>
                  <template v-slot:prepend>
                    <v-icon>mdi-map-marker</v-icon>
                  </template>
                  <v-list-item-title>Lokasi</v-list-item-title>
                  <v-list-item-subtitle>{{ selectedRecord.location_name || '-' }}</v-list-item-subtitle>
                </v-list-item>

                <v-list-item>
                  <template v-slot:prepend>
                    <v-icon>mdi-check-circle</v-icon>
                  </template>
                  <v-list-item-title>Status</v-list-item-title>
                  <v-list-item-subtitle>
                    <v-chip :color="getStatusColor(selectedRecord.status)" size="small" dark>
                      {{ selectedRecord.status }}
                    </v-chip>
                  </v-list-item-subtitle>
                </v-list-item>

                <v-list-item v-if="selectedRecord.notes">
                  <template v-slot:prepend>
                    <v-icon>mdi-note-text</v-icon>
                  </template>
                  <v-list-item-title>Catatan</v-list-item-title>
                  <v-list-item-subtitle>{{ selectedRecord.notes }}</v-list-item-subtitle>
                </v-list-item>
              </v-list>
            </v-col>

            <v-col cols="12" v-if="selectedRecord.check_in_photo || selectedRecord.check_out_photo">
              <v-divider class="mb-3"></v-divider>
              <div class="text-subtitle-2 mb-2">Foto Presensi</div>
              <v-row>
                <v-col cols="6" v-if="selectedRecord.check_in_photo">
                  <div class="text-caption mb-1">Check In</div>
                  <v-img
                    :src="`http://localhost:8080/${selectedRecord.check_in_photo}`"
                    aspect-ratio="1"
                    class="rounded"
                    cover
                  ></v-img>
                </v-col>
                <v-col cols="6" v-if="selectedRecord.check_out_photo">
                  <div class="text-caption mb-1">Check Out</div>
                  <v-img
                    :src="`http://localhost:8080/${selectedRecord.check_out_photo}`"
                    aspect-ratio="1"
                    class="rounded"
                    cover
                  ></v-img>
                </v-col>
              </v-row>
            </v-col>
          </v-row>
        </v-card-text>
      </v-card>
    </v-dialog>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '@/services/api'
import { useAppStore } from '@/stores/app'

const { t } = useI18n()
const appStore = useAppStore()

const loading = ref(false)
const records = ref([])
const departments = ref([])
const detailDialog = ref(false)
const selectedRecord = ref(null)

// Computed untuk tanggal default
const defaultDateFrom = computed(() => {
  const now = new Date()
  return new Date(now.getFullYear(), now.getMonth(), 1).toISOString().substr(0, 10)
})

const defaultDateTo = computed(() => {
  return new Date().toISOString().substr(0, 10)
})

const filters = ref({
  search: '',
  department: null,
  dateFrom: defaultDateFrom.value,
  dateTo: defaultDateTo.value
})

const stats = ref({
  totalPresent: 0,
  onTime: 0,
  late: 0,
  absent: 0
})

const headers = [
  { title: 'Karyawan', key: 'employee_name', sortable: true },
  { title: 'Tanggal', key: 'date', sortable: true },
  { title: 'Check In', key: 'check_in', sortable: true },
  { title: 'Check Out', key: 'check_out', sortable: true },
  { title: 'Jam Kerja', key: 'work_hours', sortable: true },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'Aksi', key: 'actions', sortable: false }
]

onMounted(async () => {
  await loadDepartments()
  await loadRecords()
})

async function loadDepartments() {
  try {
    const response = await api.get('/departments')
    departments.value = response.data.data || []
  } catch (error) {
    console.error('Error loading departments:', error)
  }
}

async function loadRecords() {
  loading.value = true
  try {
    const params = {
      search: filters.value.search,
      department_id: filters.value.department,
      date_from: filters.value.dateFrom,
      date_to: filters.value.dateTo
    }
    
    console.log('Loading records with params:', params)
    const response = await api.get('/attendance/records', { params })
    console.log('Response:', response.data)
    records.value = response.data.data || []
    console.log('Records:', records.value)
    
    // Calculate statistics
    calculateStats()
  } catch (error) {
    console.error('Error loading records:', error)
    console.error('Error response:', error.response)
    appStore.showSnackbar({
      message: error.response?.data?.message || 'Gagal memuat data rekap presensi',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

function calculateStats() {
  stats.value = {
    totalPresent: records.value.filter(r => r.status !== 'Tidak Hadir').length,
    onTime: records.value.filter(r => !r.is_late && r.check_in).length,
    late: records.value.filter(r => r.is_late).length,
    absent: records.value.filter(r => r.status === 'Tidak Hadir').length
  }
}

function formatDate(date) {
  if (!date) return '-'
  const d = new Date(date)
  return d.toLocaleDateString('id-ID', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

function getStatusColor(status) {
  const colors = {
    'Hadir': 'success',
    'Terlambat': 'warning',
    'Tidak Hadir': 'error',
    'Izin': 'info',
    'Cuti': 'purple',
    'Sakit': 'orange'
  }
  return colors[status] || 'grey'
}

function viewDetail(item) {
  selectedRecord.value = item
  detailDialog.value = true
}

async function exportData() {
  try {
    const params = {
      search: filters.value.search,
      department_id: filters.value.department,
      date_from: filters.value.dateFrom,
      date_to: filters.value.dateTo
    }
    
    const response = await axios.get('/api/attendance/records/export', {
      params,
      responseType: 'blob'
    })
    
    // Create download link
    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `rekap-presensi-${filters.value.dateFrom}-${filters.value.dateTo}.xlsx`)
    document.body.appendChild(link)
    link.click()
    link.remove()
    
    appStore.showSnackbar({
      message: 'Data berhasil diexport',
      color: 'success'
    })
  } catch (error) {
    console.error('Error exporting data:', error)
    appStore.showSnackbar({
      message: 'Gagal export data',
      color: 'error'
    })
  }
}
</script>

<style scoped>
.v-data-table {
  background-color: transparent;
}
</style>
