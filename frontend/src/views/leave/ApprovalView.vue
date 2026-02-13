<template>
  <v-container fluid>
    <!-- Header -->
    <v-row>
      <v-col cols="12">
        <div class="mb-4">
          <h2 class="text-h4 font-weight-bold">Persetujuan Cuti</h2>
          <p class="text-grey">Kelola persetujuan pengajuan cuti karyawan</p>
        </div>
      </v-col>
    </v-row>

    <!-- Stats Card -->
    <v-row>
      <v-col cols="12" md="4">
        <v-card class="stat-card orange-gradient">
          <v-card-text>
            <div class="d-flex align-center">
              <v-icon size="56" class="mr-4">mdi-clock-alert</v-icon>
              <div>
                <div class="text-h3 font-weight-bold">{{ pendingRequests.length }}</div>
                <div class="text-body-1">Menunggu Persetujuan</div>
              </div>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Tabs -->
    <v-tabs v-model="tab" class="mt-6" bg-color="transparent">
      <v-tab value="pending">
        <v-icon start>mdi-clock-outline</v-icon>
        Menunggu Approval
        <v-badge v-if="pendingRequests.length" :content="pendingRequests.length" color="error" class="ml-2" />
      </v-tab>
      <v-tab value="all">
        <v-icon start>mdi-format-list-bulleted</v-icon>
        Semua Pengajuan
      </v-tab>
    </v-tabs>

    <v-window v-model="tab">
      <!-- Pending Tab -->
      <v-window-item value="pending">
        <v-card class="mt-4" elevation="0">
          <v-card-title>
            <v-icon class="mr-2">mdi-clock-alert</v-icon>
            Pengajuan Menunggu Persetujuan
          </v-card-title>
          
          <v-card-text>
            <v-data-table
              :headers="pendingHeaders"
              :items="pendingRequests"
              :loading="loading"
              :items-per-page="10"
              class="elevation-0"
            >
              <template #item.employee="{ item }">
                <div class="d-flex align-center py-2">
                  <v-avatar color="primary" class="mr-3">
                    <span class="text-white">{{ getInitials(item.user_name) }}</span>
                  </v-avatar>
                  <div>
                    <div class="font-weight-medium">{{ item.user_name }}</div>
                    <div class="text-caption text-grey">{{ item.user_nip }}</div>
                  </div>
                </div>
              </template>
              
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
              
              <template #item.actions="{ item }">
                <v-btn
                  icon="mdi-eye"
                  size="small"
                  variant="text"
                  @click="viewRequest(item)"
                />
                <v-btn
                  icon="mdi-check"
                  size="small"
                  variant="text"
                  color="success"
                  @click="confirmApprove(item)"
                />
                <v-btn
                  icon="mdi-close"
                  size="small"
                  variant="text"
                  color="error"
                  @click="confirmReject(item)"
                />
              </template>
            </v-data-table>
          </v-card-text>
        </v-card>
      </v-window-item>

      <!-- All Requests Tab -->
      <v-window-item value="all">
        <v-card class="mt-4" elevation="0">
          <v-card-title>
            <v-icon class="mr-2">mdi-format-list-bulleted</v-icon>
            Semua Pengajuan Cuti
          </v-card-title>
          
          <v-card-text>
            <!-- Filters -->
            <v-row class="mb-4">
              <v-col cols="12" md="3">
                <v-select
                  v-model="allFilters.status"
                  label="Status"
                  :items="statusOptions"
                  clearable
                  variant="outlined"
                  density="comfortable"
                />
              </v-col>
              <v-col cols="12" md="3">
                <v-select
                  v-model="allFilters.year"
                  label="Tahun"
                  :items="yearOptions"
                  variant="outlined"
                  density="comfortable"
                />
              </v-col>
            </v-row>
            
            <v-data-table
              :headers="allHeaders"
              :items="allRequests"
              :loading="loading"
              :items-per-page="10"
              class="elevation-0"
            >
              <template #item.employee="{ item }">
                <div class="d-flex align-center py-2">
                  <v-avatar color="primary" size="32" class="mr-2">
                    <span class="text-white text-caption">{{ getInitials(item.user_name) }}</span>
                  </v-avatar>
                  <div>
                    <div class="font-weight-medium">{{ item.user_name }}</div>
                  </div>
                </div>
              </template>
              
              <template #item.leave_type_name="{ item }">
                <v-chip :color="item.leave_type_color" size="small">
                  {{ item.leave_type_name }}
                </v-chip>
              </template>
              
              <template #item.dates="{ item }">
                <div>
                  <div>{{ formatDate(item.start_date) }}</div>
                  <div class="text-caption text-grey">{{ formatDate(item.end_date) }}</div>
                </div>
              </template>
              
              <template #item.total_days="{ item }">
                <div class="text-center">
                  <v-chip size="small" variant="outlined">{{ item.total_days }}</v-chip>
                </div>
              </template>
              
              <template #item.status="{ item }">
                <v-chip :color="getStatusColor(item.status)" size="small">
                  <v-icon start size="small">{{ getStatusIcon(item.status) }}</v-icon>
                  {{ getStatusText(item.status) }}
                </v-chip>
              </template>
              
              <template #item.approved_by_name="{ item }">
                <span v-if="item.approved_by_name">{{ item.approved_by_name }}</span>
                <span v-else class="text-grey">-</span>
              </template>
              
              <template #item.actions="{ item }">
                <v-btn
                  icon="mdi-eye"
                  size="small"
                  variant="text"
                  @click="viewRequest(item)"
                />
              </template>
            </v-data-table>
          </v-card-text>
        </v-card>
      </v-window-item>
    </v-window>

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
                <v-icon>mdi-account</v-icon>
              </template>
              <v-list-item-title>Karyawan</v-list-item-title>
              <v-list-item-subtitle>{{ selectedRequest.user_name }} ({{ selectedRequest.user_nip }})</v-list-item-subtitle>
            </v-list-item>
            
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
              <v-list-item-title>Catatan</v-list-item-title>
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
          <v-btn
            v-if="selectedRequest.status === 'pending'"
            color="error"
            @click="detailDialog = false; confirmReject(selectedRequest)"
          >
            Tolak
          </v-btn>
          <v-btn
            v-if="selectedRequest.status === 'pending'"
            color="success"
            @click="detailDialog = false; confirmApprove(selectedRequest)"
          >
            Setujui
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Approve Dialog -->
    <v-dialog v-model="approveDialog" max-width="500">
      <v-card>
        <v-card-title class="bg-success">
          <v-icon class="mr-2">mdi-check-circle</v-icon>
          Setujui Pengajuan Cuti
        </v-card-title>
        
        <v-card-text class="pt-4">
          <p class="mb-4">Apakah Anda yakin ingin menyetujui pengajuan cuti ini?</p>
          
          <v-textarea
            v-model="approvalNotes"
            label="Catatan (opsional)"
            variant="outlined"
            rows="3"
            hint="Tambahkan catatan atau pesan untuk karyawan"
          />
        </v-card-text>
        
        <v-card-actions>
          <v-spacer />
          <v-btn @click="approveDialog = false">Batal</v-btn>
          <v-btn color="success" :loading="loading" @click="approveRequest">
            Setujui
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Reject Dialog -->
    <v-dialog v-model="rejectDialog" max-width="500">
      <v-card>
        <v-card-title class="bg-error">
          <v-icon class="mr-2">mdi-close-circle</v-icon>
          Tolak Pengajuan Cuti
        </v-card-title>
        
        <v-card-text class="pt-4">
          <p class="mb-4">Apakah Anda yakin ingin menolak pengajuan cuti ini?</p>
          
          <v-textarea
            v-model="rejectionNotes"
            label="Alasan Penolakan *"
            variant="outlined"
            rows="3"
            hint="Berikan alasan mengapa pengajuan ditolak"
            :rules="[v => !!v || 'Alasan penolakan wajib diisi']"
            required
          />
        </v-card-text>
        
        <v-card-actions>
          <v-spacer />
          <v-btn @click="rejectDialog = false">Batal</v-btn>
          <v-btn color="error" :loading="loading" @click="rejectRequest">
            Tolak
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
const { pendingRequests, allRequests, loading } = storeToRefs(leaveStore)

const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8080'

// Tab
const tab = ref('pending')

// Filters for all requests
const allFilters = ref({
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

// Table Headers
const pendingHeaders = [
  { title: 'Karyawan', key: 'employee', sortable: true },
  { title: 'Jenis Cuti', key: 'leave_type_name', sortable: true },
  { title: 'Tanggal', key: 'dates', sortable: false },
  { title: 'Durasi', key: 'total_days', align: 'center', sortable: true },
  { title: 'Aksi', key: 'actions', align: 'center', sortable: false }
]

const allHeaders = [
  { title: 'Karyawan', key: 'employee', sortable: true },
  { title: 'Jenis Cuti', key: 'leave_type_name', sortable: true },
  { title: 'Tanggal', key: 'dates', sortable: false },
  { title: 'Durasi', key: 'total_days', align: 'center', sortable: true },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'Disetujui Oleh', key: 'approved_by_name', sortable: true },
  { title: 'Aksi', key: 'actions', align: 'center', sortable: false }
]

// Dialogs
const detailDialog = ref(false)
const approveDialog = ref(false)
const rejectDialog = ref(false)
const selectedRequest = ref(null)

// Form
const approvalNotes = ref('')
const rejectionNotes = ref('')

// Snackbar
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

// Methods
const getInitials = (name) => {
  if (!name) return '?'
  return name
    .split(' ')
    .map(n => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2)
}

const viewRequest = (request) => {
  selectedRequest.value = request
  detailDialog.value = true
}

const confirmApprove = (request) => {
  selectedRequest.value = request
  approvalNotes.value = ''
  approveDialog.value = true
}

const confirmReject = (request) => {
  selectedRequest.value = request
  rejectionNotes.value = ''
  rejectDialog.value = true
}

const approveRequest = async () => {
  if (!selectedRequest.value) return
  
  try {
    await leaveStore.updateRequestStatus(
      selectedRequest.value.id,
      'approved',
      approvalNotes.value
    )
    showSnackbar('Pengajuan cuti berhasil disetujui', 'success')
    approveDialog.value = false
  } catch (error) {
    showSnackbar(error.response?.data?.message || 'Gagal menyetujui cuti', 'error')
  }
}

const rejectRequest = async () => {
  if (!selectedRequest.value) return
  if (!rejectionNotes.value) {
    showSnackbar('Alasan penolakan wajib diisi', 'error')
    return
  }
  
  try {
    await leaveStore.updateRequestStatus(
      selectedRequest.value.id,
      'rejected',
      rejectionNotes.value
    )
    showSnackbar('Pengajuan cuti berhasil ditolak', 'success')
    rejectDialog.value = false
  } catch (error) {
    showSnackbar(error.response?.data?.message || 'Gagal menolak cuti', 'error')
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
watch(allFilters, () => {
  leaveStore.fetchAllRequests(allFilters.value)
}, { deep: true })

// Lifecycle
onMounted(async () => {
  await leaveStore.fetchPendingRequests()
  await leaveStore.fetchAllRequests(allFilters.value)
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

.orange-gradient {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  color: white;
}

</style>
