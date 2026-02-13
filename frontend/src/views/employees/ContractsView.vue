<template>
  <v-container fluid>
    <v-row>
      <v-col cols="12">
        <v-card elevation="2">
          <v-card-title class="d-flex align-center pa-4">
            <v-icon icon="mdi-file-document-outline" class="mr-2" color="primary"></v-icon>
            <span class="text-h5">Manajemen Kontrak Kerja</span>
          </v-card-title>

          <v-divider></v-divider>

          <v-card-text>
            <!-- Filters -->
            <v-row class="mb-3">
              <v-col cols="12" md="4">
                <v-text-field
                  v-model="search"
                  prepend-inner-icon="mdi-magnify"
                  label="Cari karyawan..."
                  variant="outlined"
                  density="compact"
                  hide-details
                  clearable
                ></v-text-field>
              </v-col>
              <v-col cols="12" md="3">
                <v-select
                  v-model="filterContractType"
                  :items="contractTypes"
                  label="Tipe Kontrak"
                  variant="outlined"
                  density="compact"
                  hide-details
                  clearable
                ></v-select>
              </v-col>
              <v-col cols="12" md="3">
                <v-select
                  v-model="filterStatus"
                  :items="statusOptions"
                  label="Status"
                  variant="outlined"
                  density="compact"
                  hide-details
                  clearable
                ></v-select>
              </v-col>
            </v-row>

            <!-- Data Table -->
            <v-data-table
              :headers="headers"
              :items="filteredEmployees"
              :search="search"
              :loading="loading"
              class="elevation-1"
            >
              <template v-slot:item.employee="{ item }">
                <div class="d-flex align-center py-2">
                  <v-avatar size="40" color="primary" class="mr-3">
                    <v-img v-if="item.avatar" :src="`http://localhost:8080/${item.avatar}`"></v-img>
                    <span v-else>{{ item.full_name?.charAt(0) }}</span>
                  </v-avatar>
                  <div>
                    <div class="font-weight-bold">{{ item.full_name }}</div>
                    <div class="text-caption text-grey">{{ item.nip }}</div>
                  </div>
                </div>
              </template>

              <template v-slot:item.contract_type="{ item }">
                <v-chip :color="getContractTypeColor(item.contract_type)" size="small" variant="flat">
                  {{ item.contract_type || '-' }}
                </v-chip>
              </template>

              <template v-slot:item.contract_period="{ item }">
                <div v-if="item.contract_type === 'PKWTT'">
                  <div class="text-body-2">{{ formatDate(item.contract_start) }}</div>
                  <div class="text-caption text-success">Kontrak Tetap</div>
                </div>
                <div v-else-if="item.contract_start">
                  <div class="text-body-2">{{ formatDate(item.contract_start) }}</div>
                  <div class="text-caption text-grey">s/d {{ formatDate(item.contract_end) }}</div>
                </div>
                <span v-else class="text-grey">-</span>
              </template>

              <template v-slot:item.basic_salary="{ item }">
                <div>
                  <div class="text-body-2 font-weight-medium">{{ formatCurrency(item.basic_salary) }}</div>
                  <div class="text-caption text-grey" v-if="item.daily_salary && item.daily_salary > 0">
                    + Harian: {{ formatCurrency(item.daily_salary) }}
                  </div>
                </div>
              </template>

              <template v-slot:item.status="{ item }">
                <v-chip :color="getStatusColor(item)" size="small" variant="flat">
                  {{ getStatusText(item) }}
                </v-chip>
              </template>

              <template v-slot:item.contract_file="{ item }">
                <v-btn
                  v-if="item.contract_file"
                  icon="mdi-download"
                  size="small"
                  variant="text"
                  color="primary"
                  @click="downloadContract(item.contract_file)"
                ></v-btn>
                <span v-else class="text-grey">-</span>
              </template>

              <template v-slot:item.actions="{ item }">
                <v-btn
                  icon="mdi-pencil"
                  size="small"
                  variant="text"
                  color="primary"
                  @click="openDialog(item)"
                ></v-btn>
                <v-btn
                  icon="mdi-eye"
                  size="small"
                  variant="text"
                  color="info"
                  @click="$router.push(`/employees/${item.id}`)"
                ></v-btn>
              </template>
            </v-data-table>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Edit Contract Dialog -->
    <v-dialog v-model="dialog" max-width="800px" persistent>
      <v-card>
        <v-card-title class="bg-primary">
          <span class="text-h5 text-white">
            Edit Kontrak - {{ editedItem.full_name }}
          </span>
        </v-card-title>

        <v-card-text class="pt-6">
          <v-form ref="form">
            <v-row>
              <v-col cols="12" md="6">
                <v-select
                  v-model="editedItem.contract_type"
                  :items="contractTypes"
                  label="Tipe Kontrak"
                  prepend-inner-icon="mdi-file-outline"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model.number="editedItem.basic_salary"
                  label="Gaji Tetap (Fixed)"
                  prepend-inner-icon="mdi-cash"
                  variant="outlined"
                  type="number"
                  prefix="Rp"
                  hint="Gaji yang tidak terpotong absensi"
                  persistent-hint
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model.number="editedItem.daily_salary"
                  label="Gaji Harian (Daily)"
                  prepend-inner-icon="mdi-cash-multiple"
                  variant="outlined"
                  type="number"
                  prefix="Rp"
                  hint="Gaji yang terpotong absensi"
                  persistent-hint
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="editedItem.salary_type"
                  label="Tipe Gaji"
                  prepend-inner-icon="mdi-cash-check"
                  variant="outlined"
                  :items="salaryTypes"
                  item-title="label"
                  item-value="value"
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="editedItem.ptkp_status"
                  label="Status PTKP (Pajak)"
                  prepend-inner-icon="mdi-file-document"
                  variant="outlined"
                  :items="ptkpStatuses"
                  hint="Penghasilan Tidak Kena Pajak"
                  persistent-hint
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.contract_start"
                  label="Tanggal Mulai"
                  prepend-inner-icon="mdi-calendar"
                  variant="outlined"
                  type="date"
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.contract_end"
                  label="Tanggal Selesai"
                  prepend-inner-icon="mdi-calendar"
                  variant="outlined"
                  type="date"
                  :disabled="editedItem.contract_type === 'PKWTT'"
                  :rules="editedItem.contract_type === 'PKWTT' ? [] : [rules.required]"
                  :hint="editedItem.contract_type === 'PKWTT' ? 'Kontrak tetap tidak memiliki tanggal selesai' : ''"
                  persistent-hint
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.join_date"
                  label="Tanggal Bergabung"
                  prepend-inner-icon="mdi-calendar-check"
                  variant="outlined"
                  type="date"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.leave_quota"
                  label="Kuota Cuti (Hari)"
                  prepend-inner-icon="mdi-calendar-blank"
                  variant="outlined"
                  type="number"
                ></v-text-field>
              </v-col>

              <!-- File upload akan ditambahkan nanti setelah backend siap -->
              <v-col cols="12" v-if="editedItem.contract_file">
                <v-alert type="info" variant="tonal" density="compact">
                  <template v-slot:prepend>
                    <v-icon>mdi-file-pdf-box</v-icon>
                  </template>
                  File kontrak saat ini: {{ editedItem.contract_file }}
                </v-alert>
              </v-col>
            </v-row>
          </v-form>
        </v-card-text>

        <v-divider></v-divider>

        <v-card-actions class="pa-4">
          <v-spacer></v-spacer>
          <v-btn color="grey" variant="text" @click="closeDialog">
            Batal
          </v-btn>
          <v-btn color="primary" variant="flat" @click="save" :loading="saving">
            Simpan
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Snackbar -->
    <v-snackbar v-model="snackbar" :color="snackbarColor" timeout="3000">
      {{ snackbarText }}
    </v-snackbar>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'

const search = ref('')
const filterContractType = ref(null)
const filterStatus = ref(null)
const loading = ref(false)
const saving = ref(false)
const dialog = ref(false)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const form = ref(null)
const employees = ref([])
const users = ref([])

const editedItem = ref({
  id: null,
  full_name: '',
  contract_type: 'PKWT',
  contract_start: '',
  contract_end: '',
  contract_file: '',
  basic_salary: 0,
  daily_salary: 0,
  salary_type: 'mixed',
  ptkp_status: 'TK/0',
  join_date: '',
  leave_quota: 12
})

const headers = [
  { title: 'Karyawan', key: 'employee', sortable: true },
  { title: 'Tipe Kontrak', key: 'contract_type', sortable: true },
  { title: 'Periode Kontrak', key: 'contract_period', sortable: false },
  { title: 'Gaji (Fixed + Harian)', key: 'basic_salary', sortable: true },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'File', key: 'contract_file', sortable: false, align: 'center' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'center' }
]

const salaryTypes = [
  { label: 'Gaji Tetap Saja', value: 'fixed' },
  { label: 'Gaji Harian Saja', value: 'daily' },
  { label: 'Gaji Tetap + Harian', value: 'mixed' }
]

const ptkpStatuses = [
  'TK/0',  // Tidak Kawin, tanpa tanggungan
  'TK/1',  // Tidak Kawin, 1 tanggungan
  'TK/2',  // Tidak Kawin, 2 tanggungan
  'TK/3',  // Tidak Kawin, 3 tanggungan
  'K/0',   // Kawin, tanpa tanggungan
  'K/1',   // Kawin, 1 tanggungan
  'K/2',   // Kawin, 2 tanggungan
  'K/3'    // Kawin, 3 tanggungan
]

const contractTypes = [
  { title: 'PKWT (Kontrak)', value: 'PKWT' },
  { title: 'PKWTT (Tetap)', value: 'PKWTT' },
  { title: 'Probation', value: 'Probation' },
  { title: 'Magang', value: 'Internship' }
]

const statusOptions = [
  { title: 'Aktif', value: 'active' },
  { title: 'Akan Berakhir', value: 'expiring' },
  { title: 'Berakhir', value: 'expired' }
]

const rules = {
  required: value => !!value || 'Wajib diisi'
}

const allEmployees = computed(() => {
  return employees.value.map(emp => {
    const user = users.value.find(u => u.id === emp.user_id)
    return {
      ...emp,
      ...user,
      id: emp.id
    }
  })
})

const filteredEmployees = computed(() => {
  let result = allEmployees.value

  if (filterContractType.value) {
    result = result.filter(e => e.contract_type === filterContractType.value)
  }

  if (filterStatus.value) {
    result = result.filter(e => {
      const status = getContractStatus(e)
      return status === filterStatus.value
    })
  }

  return result
})

const getContractStatus = (employee) => {
  // Cek status user (jika resigned, kontrak berakhir)
  if (employee.status === 'resigned') return 'expired'
  
  // PKWTT (Tetap) selalu aktif selama belum resign
  if (employee.contract_type === 'PKWTT') return 'active'
  
  // Untuk PKWT, Probation, Internship, cek tanggal berakhir
  if (!employee.contract_end) return 'active'
  
  const today = new Date()
  const endDate = new Date(employee.contract_end)
  const daysUntilEnd = Math.ceil((endDate - today) / (1000 * 60 * 60 * 24))

  if (daysUntilEnd < 0) return 'expired'
  if (daysUntilEnd <= 30) return 'expiring'
  return 'active'
}

const getContractTypeColor = (type) => {
  const colors = {
    'PKWT': 'orange',
    'PKWTT': 'success',
    'Probation': 'warning',
    'Internship': 'info'
  }
  return colors[type] || 'grey'
}

const getStatusColor = (employee) => {
  const status = getContractStatus(employee)
  const colors = {
    active: 'success',
    expiring: 'warning',
    expired: 'error'
  }
  return colors[status] || 'grey'
}

const getStatusText = (employee) => {
  const status = getContractStatus(employee)
  const texts = {
    active: 'Aktif',
    expiring: 'Akan Berakhir',
    expired: 'Berakhir'
  }
  return texts[status] || 'Aktif'
}

const formatDate = (dateString) => {
  if (!dateString) return '-'
  const date = new Date(dateString)
  return date.toLocaleDateString('id-ID', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const formatCurrency = (amount) => {
  if (!amount) return '-'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(amount)
}

const loadEmployees = async () => {
  loading.value = true
  try {
    const response = await api.get('/employees')
    employees.value = response.data.data || []
  } catch (error) {
    console.error('Error loading employees:', error)
    showSnackbar('Gagal memuat data karyawan', 'error')
  } finally {
    loading.value = false
  }
}

const loadUsers = async () => {
  try {
    const response = await api.get('/users')
    users.value = response.data.data || []
  } catch (error) {
    console.error('Error loading users:', error)
  }
}

const openDialog = (item) => {
  editedItem.value = { ...item }
  dialog.value = true
}

const closeDialog = () => {
  dialog.value = false
  setTimeout(() => {
    form.value?.reset()
  }, 300)
}

const save = async () => {
  const { valid } = await form.value.validate()
  if (!valid) return

  saving.value = true
  try {
    const data = {
      contract_type: editedItem.value.contract_type,
      contract_start: editedItem.value.contract_start,
      basic_salary: editedItem.value.basic_salary,
      daily_salary: editedItem.value.daily_salary || 0,
      salary_type: editedItem.value.salary_type || 'mixed',
      ptkp_status: editedItem.value.ptkp_status || 'TK/0'
    }
    
    // Hanya tambahkan contract_end jika bukan PKWTT
    if (editedItem.value.contract_type !== 'PKWTT' && editedItem.value.contract_end) {
      data.contract_end = editedItem.value.contract_end
    } else if (editedItem.value.contract_type === 'PKWTT') {
      // Set contract_end ke NULL untuk PKWTT
      data.contract_end = null
    }

    if (editedItem.value.join_date) {
      data.join_date = editedItem.value.join_date
    }
    if (editedItem.value.leave_quota) {
      data.leave_quota = editedItem.value.leave_quota
    }

    // Update employee data
    await api.put(`/employees/${editedItem.value.id}`, data)
    
    showSnackbar('Kontrak berhasil diupdate', 'success')
    closeDialog()
    loadEmployees()
  } catch (error) {
    console.error('Error saving contract:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menyimpan kontrak', 'error')
  } finally {
    saving.value = false
  }
}

const downloadContract = (filePath) => {
  window.open(`http://localhost:8080/${filePath}`, '_blank')
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

onMounted(() => {
  loadUsers()
  loadEmployees()
})
</script>

<style scoped>
.v-data-table {
  border-radius: 8px;
}
</style>
