<template>
  <v-container fluid>
    <!-- Header with Stats -->
    <v-row>
      <v-col cols="12">
        <div class="d-flex justify-space-between align-center mb-4">
          <div>
            <h2 class="text-h4 font-weight-bold">Pengajuan Cuti</h2>
            <p class="text-grey">Ajukan dan kelola cuti Anda</p>
          </div>
          <v-btn
            color="primary"
            size="large"
            prepend-icon="mdi-plus"
            @click="openRequestDialog"
          >
            Ajukan Cuti
          </v-btn>
        </div>
      </v-col>
    </v-row>

    <!-- Statistics Cards -->
    <v-row>
      <v-col cols="12" md="3">
        <v-card class="stat-card blue-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="48" class="mr-4">mdi-file-document-multiple</v-icon>
              <div>
                <div class="text-h4 font-weight-bold">{{ statistics.total_requests }}</div>
                <div class="text-body-2">Total Pengajuan</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
      
      <v-col cols="12" md="3">
        <v-card class="stat-card orange-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="48" class="mr-4">mdi-clock-outline</v-icon>
              <div>
                <div class="text-h4 font-weight-bold">{{ statistics.pending }}</div>
                <div class="text-body-2">Menunggu</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
      
      <v-col cols="12" md="3">
        <v-card class="stat-card green-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="48" class="mr-4">mdi-check-circle</v-icon>
              <div>
                <div class="text-h4 font-weight-bold">{{ statistics.approved }}</div>
                <div class="text-body-2">Disetujui</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
      
      <v-col cols="12" md="3">
        <v-card class="stat-card red-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="48" class="mr-4">mdi-close-circle</v-icon>
              <div>
                <div class="text-h4 font-weight-bold">{{ statistics.rejected }}</div>
                <div class="text-body-2">Ditolak</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Filters -->
    <v-row class="mt-4">
      <v-col cols="12" md="4">
        <v-select
          v-model="filters.status"
          label="Status"
          :items="statusOptions"
          clearable
          variant="outlined"
          density="comfortable"
        />
      </v-col>
      <v-col cols="12" md="4">
        <v-select
          v-model="filters.year"
          label="Tahun"
          :items="yearOptions"
          variant="outlined"
          density="comfortable"
        />
      </v-col>
    </v-row>

    <!-- Requests Table -->
    <v-card class="mt-4" elevation="0">
      <v-card-title>
        <v-icon class="mr-2">mdi-format-list-bulleted</v-icon>
        Riwayat Pengajuan Cuti
      </v-card-title>
      
      <v-card-text>
        <v-data-table
          :headers="headers"
          :items="myRequests"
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
          
          <template #item.actions="{ item }">
            <v-btn
              icon="mdi-eye"
              size="small"
              variant="text"
              @click="viewRequest(item)"
            />
            <v-btn
              v-if="item.status === 'pending'"
              icon="mdi-close"
              size="small"
              variant="text"
              color="error"
              @click="confirmCancel(item)"
            />
          </template>
        </v-data-table>
      </v-card-text>
    </v-card>

    <!-- Request Dialog -->
    <v-dialog v-model="requestDialog" max-width="600">
      <v-card>
        <v-card-title class="bg-primary">
          <v-icon class="mr-2">mdi-file-document-edit</v-icon>
          Ajukan Cuti Baru
        </v-card-title>
        
        <v-card-text class="pt-4">
          <v-form ref="requestFormRef" @submit.prevent="submitRequest">
            <v-select
              v-model="requestForm.leave_type_id"
              label="Jenis Cuti"
              :items="leaveTypes"
              item-title="name"
              item-value="id"
              variant="outlined"
              :rules="[v => !!v || 'Jenis cuti wajib dipilih']"
              required
            >
              <template #item="{ props, item }">
                <v-list-item v-bind="props">
                  <template #prepend>
                    <v-chip :color="item.raw.color" size="x-small" class="mr-2" />
                  </template>
                  <v-list-item-title>{{ item.raw.name }}</v-list-item-title>
                  <v-list-item-subtitle v-if="item.raw.max_days">
                    Maksimal: {{ item.raw.max_days }} hari
                  </v-list-item-subtitle>
                </v-list-item>
              </template>
            </v-select>
            
            <v-row>
              <v-col cols="6">
                <v-text-field
                  v-model="requestForm.start_date"
                  label="Tanggal Mulai"
                  type="date"
                  variant="outlined"
                  :rules="[v => !!v || 'Tanggal mulai wajib diisi']"
                  required
                />
              </v-col>
              <v-col cols="6">
                <v-text-field
                  v-model="requestForm.end_date"
                  label="Tanggal Selesai"
                  type="date"
                  variant="outlined"
                  :rules="[v => !!v || 'Tanggal selesai wajib diisi']"
                  :min="requestForm.start_date"
                  required
                />
              </v-col>
            </v-row>
            
            <v-alert v-if="calculatedDays > 0" type="info" variant="tonal" class="mb-4">
              Total: <strong>{{ calculatedDays }} hari kerja</strong>
            </v-alert>
            
            <v-textarea
              v-model="requestForm.reason"
              label="Alasan Cuti"
              variant="outlined"
              rows="3"
              :rules="[
                v => !!v || 'Alasan wajib diisi',
                v => (v && v.length >= 10) || 'Alasan minimal 10 karakter'
              ]"
              required
            />
            
            <v-file-input
              v-model="requestForm.attachmentFile"
              label="Lampiran (opsional)"
              variant="outlined"
              prepend-icon="mdi-paperclip"
              accept="image/*,application/pdf"
              hint="Format: JPG, PNG, atau PDF (max 2MB)"
              persistent-hint
              @change="handleFileUpload"
            />
          </v-form>
        </v-card-text>
        
        <v-card-actions>
          <v-spacer />
          <v-btn @click="requestDialog = false">Batal</v-btn>
          <v-btn color="primary" :loading="loading" @click="submitRequest">
            Ajukan
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Detail Dialog -->
    <v-dialog v-model="detailDialog" max-width="600">
      <v-card v-if="selectedRequest">
        <v-card-title class="bg-primary">
          <v-icon class="mr-2">mdi-information</v-icon>
          Detail Pengajuan Cuti
        </v-card-title>
        
        <v-card-text class="pt-4">
          <v-list>
            <v-list-item>
              <template #prepend>
                <v-icon>mdi-tag</v-icon>
              </template>
              <v-list-item-title>Jenis Cuti</v-list-item-title>
              <v-list-item-subtitle>
                <v-chip :color="selectedRequest.leave_type_color" size="small">
                  {{ selectedRequest.leave_type_name }}
                </v-chip>
              </v-list-item-subtitle>
            </v-list-item>
            
            <v-list-item>
              <template #prepend>
                <v-icon>mdi-calendar-range</v-icon>
              </template>
              <v-list-item-title>Periode</v-list-item-title>
              <v-list-item-subtitle>
                {{ formatDate(selectedRequest.start_date) }} s/d {{ formatDate(selectedRequest.end_date) }}
                ({{ selectedRequest.total_days }} hari)
              </v-list-item-subtitle>
            </v-list-item>
            
            <v-list-item>
              <template #prepend>
                <v-icon>mdi-text</v-icon>
              </template>
              <v-list-item-title>Alasan</v-list-item-title>
              <v-list-item-subtitle>{{ selectedRequest.reason }}</v-list-item-subtitle>
            </v-list-item>
            
            <v-list-item>
              <template #prepend>
                <v-icon>{{ getStatusIcon(selectedRequest.status) }}</v-icon>
              </template>
              <v-list-item-title>Status</v-list-item-title>
              <v-list-item-subtitle>
                <v-chip :color="getStatusColor(selectedRequest.status)" size="small">
                  {{ getStatusText(selectedRequest.status) }}
                </v-chip>
              </v-list-item-subtitle>
            </v-list-item>
            
            <v-list-item v-if="selectedRequest.approved_by_name">
              <template #prepend>
                <v-icon>mdi-account-check</v-icon>
              </template>
              <v-list-item-title>Disetujui Oleh</v-list-item-title>
              <v-list-item-subtitle>{{ selectedRequest.approved_by_name }}</v-list-item-subtitle>
            </v-list-item>
            
            <v-list-item v-if="selectedRequest.approval_notes">
              <template #prepend>
                <v-icon>mdi-note-text</v-icon>
              </template>
              <v-list-item-title>Catatan Approval</v-list-item-title>
              <v-list-item-subtitle>{{ selectedRequest.approval_notes }}</v-list-item-subtitle>
            </v-list-item>
            
            <v-list-item v-if="selectedRequest.attachment">
              <template #prepend>
                <v-icon>mdi-paperclip</v-icon>
              </template>
              <v-list-item-title>Lampiran</v-list-item-title>
              <v-list-item-subtitle>
                <v-btn
                  :href="`${apiBaseUrl}/${selectedRequest.attachment}`"
                  target="_blank"
                  size="small"
                  variant="outlined"
                >
                  Lihat Lampiran
                </v-btn>
              </v-list-item-subtitle>
            </v-list-item>
          </v-list>
        </v-card-text>
        
        <v-card-actions>
          <v-spacer />
          <v-btn @click="detailDialog = false">Tutup</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Confirm Cancel Dialog -->
    <v-dialog v-model="cancelDialog" max-width="400">
      <v-card>
        <v-card-title class="bg-error">
          <v-icon class="mr-2">mdi-alert</v-icon>
          Konfirmasi Pembatalan
        </v-card-title>
        
        <v-card-text class="pt-4">
          Apakah Anda yakin ingin membatalkan pengajuan cuti ini?
        </v-card-text>
        
        <v-card-actions>
          <v-spacer />
          <v-btn @click="cancelDialog = false">Tidak</v-btn>
          <v-btn color="error" :loading="loading" @click="cancelRequest">
            Ya, Batalkan
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Snackbar -->
    <v-snackbar v-model="snackbar" :color="snackbarColor" :timeout="3000">
      {{ snackbarText }}
    </v-snackbar>
  </v-container>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useLeaveStore } from '@/stores/leave'
import { storeToRefs } from 'pinia'

const leaveStore = useLeaveStore()
const { myRequests, leaveTypes, loading, statistics } = storeToRefs(leaveStore)

const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8080'

// Filters
const filters = ref({
  status: null,
  year: new Date().getFullYear()
})

const statusOptions = [
  { title: 'Semua Status', value: null },
  { title: 'Menunggu', value: 'pending' },
  { title: 'Disetujui', value: 'approved' },
  { title: 'Ditolak', value: 'rejected' },
  { title: 'Dibatalkan', value: 'cancelled' }
]

const yearOptions = computed(() => {
  const currentYear = new Date().getFullYear()
  return [currentYear - 1, currentYear, currentYear + 1]
})

// Table
const headers = [
  { title: 'Jenis Cuti', key: 'leave_type_name', sortable: true },
  { title: 'Tanggal', key: 'dates', sortable: false },
  { title: 'Durasi', key: 'total_days', align: 'center', sortable: true },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'Aksi', key: 'actions', align: 'center', sortable: false }
]

// Dialogs
const requestDialog = ref(false)
const detailDialog = ref(false)
const cancelDialog = ref(false)
const selectedRequest = ref(null)

// Form
const requestForm = ref({
  leave_type_id: null,
  start_date: '',
  end_date: '',
  reason: '',
  attachment: null,
  attachmentFile: null
})

const requestFormRef = ref(null)

// Snackbar
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

// Computed
const calculatedDays = computed(() => {
  if (!requestForm.value.start_date || !requestForm.value.end_date) return 0
  
  const start = new Date(requestForm.value.start_date)
  const end = new Date(requestForm.value.end_date)
  
  if (end < start) return 0
  
  let days = 0
  const current = new Date(start)
  
  while (current <= end) {
    const dayOfWeek = current.getDay()
    if (dayOfWeek !== 0 && dayOfWeek !== 6) {
      days++
    }
    current.setDate(current.getDate() + 1)
  }
  
  return days
})

// Methods
const openRequestDialog = () => {
  requestForm.value = {
    leave_type_id: null,
    start_date: '',
    end_date: '',
    reason: '',
    attachment: null,
    attachmentFile: null
  }
  requestDialog.value = true
}

const handleFileUpload = (event) => {
  const file = event.target?.files?.[0] || requestForm.value.attachmentFile?.[0]
  if (!file) {
    requestForm.value.attachment = null
    return
  }
  
  if (file.size > 2 * 1024 * 1024) {
    showSnackbar('Ukuran file maksimal 2MB', 'error')
    requestForm.value.attachmentFile = null
    return
  }
  
  const reader = new FileReader()
  reader.onload = (e) => {
    requestForm.value.attachment = e.target.result
  }
  reader.readAsDataURL(file)
}

const submitRequest = async () => {
  const { valid } = await requestFormRef.value.validate()
  if (!valid) return
  
  try {
    await leaveStore.createRequest(requestForm.value)
    showSnackbar('Pengajuan cuti berhasil dikirim')
    requestDialog.value = false
  } catch (error) {
    showSnackbar(error.response?.data?.message || 'Gagal mengajukan cuti', 'error')
  }
}

const viewRequest = (request) => {
  selectedRequest.value = request
  detailDialog.value = true
}

const confirmCancel = (request) => {
  selectedRequest.value = request
  cancelDialog.value = true
}

const cancelRequest = async () => {
  try {
    await leaveStore.cancelRequest(selectedRequest.value.id)
    showSnackbar('Pengajuan cuti berhasil dibatalkan')
    cancelDialog.value = false
  } catch (error) {
    showSnackbar(error.response?.data?.message || 'Gagal membatalkan cuti', 'error')
  }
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

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

// Watchers
watch(filters, () => {
  leaveStore.fetchMyRequests(filters.value)
}, { deep: true })

// Lifecycle
onMounted(async () => {
  await leaveStore.fetchActiveLeaveTypes()
  await leaveStore.fetchMyRequests(filters.value)
  await leaveStore.fetchStatistics()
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

.orange-gradient {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
}

.green-gradient {
  background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  color: white;
}

.red-gradient {
  background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
  color: white;
}

</style>
