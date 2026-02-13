<template>
  <div class="employees-container">
    <!-- Page Header -->
    <v-card class="mb-6 header-card" elevation="0">
      <v-card-text class="pa-6">
        <div class="d-flex align-center justify-space-between">
          <div class="d-flex align-center">
            <v-avatar size="48" class="gradient-avatar mr-4">
              <v-icon size="28" color="white">mdi-account-group</v-icon>
            </v-avatar>
            <div>
              <h2 class="text-h4 font-weight-bold">Data Karyawan</h2>
              <p class="text-subtitle-1 text-medium-emphasis mb-0">
                Kelola data karyawan perusahaan
              </p>
            </div>
          </div>
          <v-btn
            color="primary"
            size="large"
            prepend-icon="mdi-plus"
            @click="openAddDialog"
          >
            Tambah Karyawan
          </v-btn>
        </div>
      </v-card-text>
    </v-card>

    <!-- Statistics Cards -->
    <v-row class="mb-6">
      <v-col cols="12" md="3">
        <v-card class="stat-card blue-gradient" elevation="0">
          <v-card-text class="pa-4">
            <div class="d-flex align-center justify-space-between">
              <div>
                <div class="text-caption text-white mb-1">Total Karyawan</div>
                <div class="text-h4 text-white font-weight-bold">{{ stats.total }}</div>
              </div>
              <v-avatar color="white" size="48">
                <v-icon color="primary">mdi-account-multiple</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="3">
        <v-card class="stat-card green-gradient" elevation="0">
          <v-card-text class="pa-4">
            <div class="d-flex align-center justify-space-between">
              <div>
                <div class="text-caption text-white mb-1">Aktif</div>
                <div class="text-h4 text-white font-weight-bold">{{ stats.active }}</div>
              </div>
              <v-avatar color="white" size="48">
                <v-icon color="success">mdi-check-circle</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="3">
        <v-card class="stat-card orange-gradient" elevation="0">
          <v-card-text class="pa-4">
            <div class="d-flex align-center justify-space-between">
              <div>
                <div class="text-caption text-white mb-1">Karyawan Baru</div>
                <div class="text-h4 text-white font-weight-bold">{{ stats.new_this_month }}</div>
              </div>
              <v-avatar color="white" size="48">
                <v-icon color="warning">mdi-account-plus</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="3">
        <v-card class="stat-card red-gradient" elevation="0">
          <v-card-text class="pa-4">
            <div class="d-flex align-center justify-space-between">
              <div>
                <div class="text-caption text-white mb-1">Tidak Aktif</div>
                <div class="text-h4 text-white font-weight-bold">{{ stats.inactive + stats.terminated }}</div>
              </div>
              <v-avatar color="white" size="48">
                <v-icon color="error">mdi-account-off</v-icon>
              </v-avatar>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Filters & Data Table -->
    <v-card elevation="0">
      <!-- Filters -->
      <v-card-text class="pb-0">
        <v-row>
          <v-col cols="12" md="4">
            <v-text-field
              v-model="filters.search"
              prepend-inner-icon="mdi-magnify"
              label="Cari karyawan..."
              variant="outlined"
              density="comfortable"
              hide-details
              clearable
              @input="loadEmployees"
            ></v-text-field>
          </v-col>
          <v-col cols="12" md="3">
            <v-select
              v-model="filters.department_id"
              :items="departments"
              item-title="name"
              item-value="id"
              label="Departemen"
              variant="outlined"
              density="comfortable"
              hide-details
              clearable
              @update:model-value="loadEmployees"
            ></v-select>
          </v-col>
          <v-col cols="12" md="2">
            <v-select
              v-model="filters.status"
              :items="statusOptions"
              label="Status"
              variant="outlined"
              density="comfortable"
              hide-details
              clearable
              @update:model-value="loadEmployees"
            ></v-select>
          </v-col>
          <v-col cols="12" md="3">
            <v-select
              v-model="filters.contract_type"
              :items="contractTypes"
              label="Tipe Kontrak"
              variant="outlined"
              density="comfortable"
              hide-details
              clearable
              @update:model-value="loadEmployees"
            ></v-select>
          </v-col>
        </v-row>
      </v-card-text>

      <!-- Data Table -->
      <v-data-table
        :headers="headers"
        :items="employees"
        :loading="loading"
        :items-per-page="10"
        class="elevation-0"
      >
        <template v-slot:item.avatar="{ item }">
          <v-avatar size="40" class="my-2">
            <v-img v-if="item.avatar" :src="`http://localhost:8080/${item.avatar}`"></v-img>
            <span v-else class="text-h6">{{ item.full_name?.charAt(0) }}</span>
          </v-avatar>
        </template>

        <template v-slot:item.full_name="{ item }">
          <div>
            <div class="font-weight-medium">{{ item.full_name }}</div>
            <div class="text-caption text-medium-emphasis">{{ item.nip }}</div>
          </div>
        </template>

        <template v-slot:item.department_name="{ item }">
          <v-chip size="small" variant="tonal" color="primary">
            {{ item.department_name || '-' }}
          </v-chip>
        </template>

        <template v-slot:item.position_name="{ item }">
          <span class="text-body-2">{{ item.position_name || '-' }}</span>
        </template>

        <template v-slot:item.status="{ item }">
          <v-chip
            :color="getStatusColor(item.user_status || item.status)"
            size="small"
            variant="flat"
          >
            {{ getStatusText(item.user_status || item.status) }}
          </v-chip>
        </template>

        <template v-slot:item.actions="{ item }">
          <v-btn
            icon="mdi-eye"
            size="small"
            variant="text"
            @click="viewEmployee(item)"
          ></v-btn>
          <v-btn
            icon="mdi-pencil"
            size="small"
            variant="text"
            color="primary"
            @click="editEmployee(item)"
          ></v-btn>
          <v-btn
            icon="mdi-delete"
            size="small"
            variant="text"
            color="error"
            @click="confirmDelete(item)"
          ></v-btn>
        </template>
      </v-data-table>
    </v-card>

    <!-- Add/Edit Dialog -->
    <v-dialog v-model="dialog" max-width="900px" scrollable>
      <v-card>
        <v-card-title class="pa-6 bg-primary">
          <span class="text-h5 text-white">
            {{ editMode ? 'Edit Karyawan' : 'Tambah Karyawan' }}
          </span>
        </v-card-title>

        <v-card-text class="pa-6">
          <v-form ref="form">
            <v-tabs v-model="tab" color="primary">
              <v-tab value="personal">Data Pribadi</v-tab>
              <v-tab value="employment">Data Kepegawaian</v-tab>
              <v-tab value="financial">Data Keuangan</v-tab>
            </v-tabs>

            <v-window v-model="tab" class="mt-6">
              <!-- Personal Data Tab -->
              <v-window-item value="personal">
                <v-row>
                  <v-col cols="12" class="text-center">
                    <v-avatar size="120" class="mb-4">
                      <v-img v-if="formData.avatar" :src="formData.avatar"></v-img>
                      <v-icon v-else size="60">mdi-account</v-icon>
                    </v-avatar>
                    <div>
                      <v-btn
                        color="primary"
                        prepend-icon="mdi-upload"
                        @click="$refs.avatarInput.click()"
                        variant="tonal"
                      >
                        Upload Foto
                      </v-btn>
                      <input
                        ref="avatarInput"
                        type="file"
                        accept="image/*"
                        style="display: none"
                        @change="handleAvatarUpload"
                      />
                    </div>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.full_name"
                      label="Nama Lengkap *"
                      prepend-inner-icon="mdi-account"
                      variant="outlined"
                      :rules="[rules.required]"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.email"
                      label="Email *"
                      prepend-inner-icon="mdi-email"
                      variant="outlined"
                      type="email"
                      :rules="[rules.required, rules.email]"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.phone"
                      label="Telepon"
                      prepend-inner-icon="mdi-phone"
                      variant="outlined"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.birth_date"
                      label="Tanggal Lahir"
                      prepend-inner-icon="mdi-calendar"
                      variant="outlined"
                      type="date"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.birth_place"
                      label="Tempat Lahir"
                      prepend-inner-icon="mdi-map-marker"
                      variant="outlined"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-select
                      v-model="formData.gender"
                      :items="genderOptions"
                      label="Jenis Kelamin"
                      prepend-inner-icon="mdi-gender-male-female"
                      variant="outlined"
                    ></v-select>
                  </v-col>

                  <v-col cols="12">
                    <v-textarea
                      v-model="formData.address"
                      label="Alamat"
                      prepend-inner-icon="mdi-home"
                      variant="outlined"
                      rows="3"
                    ></v-textarea>
                  </v-col>
                </v-row>
              </v-window-item>

              <!-- Employment Data Tab -->
              <v-window-item value="employment">
                <v-row>
                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.nip"
                      label="NIP *"
                      prepend-inner-icon="mdi-identifier"
                      variant="outlined"
                      :rules="[rules.required]"
                      :disabled="editMode"
                    >
                      <template v-slot:append>
                        <v-btn
                          v-if="!editMode"
                          icon="mdi-refresh"
                          size="small"
                          @click="generateEmployeeId"
                        ></v-btn>
                      </template>
                    </v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-select
                      v-model="formData.department_id"
                      :items="departments"
                      item-title="name"
                      item-value="id"
                      label="Departemen"
                      prepend-inner-icon="mdi-office-building"
                      variant="outlined"
                    ></v-select>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-select
                      v-model="formData.position_id"
                      :items="positions"
                      item-title="name"
                      item-value="id"
                      label="Jabatan"
                      prepend-inner-icon="mdi-briefcase"
                      variant="outlined"
                    ></v-select>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-select
                      v-model="formData.contract_type"
                      :items="contractTypes"
                      label="Tipe Kontrak *"
                      prepend-inner-icon="mdi-file-document"
                      variant="outlined"
                      :rules="[rules.required]"
                    ></v-select>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.join_date"
                      label="Tanggal Bergabung *"
                      prepend-inner-icon="mdi-calendar-check"
                      variant="outlined"
                      type="date"
                      :rules="[rules.required]"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.contract_start"
                      label="Tanggal Mulai Kontrak"
                      prepend-inner-icon="mdi-calendar-start"
                      variant="outlined"
                      type="date"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.contract_end"
                      label="Tanggal Akhir Kontrak"
                      prepend-inner-icon="mdi-calendar-end"
                      variant="outlined"
                      type="date"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.nik"
                      label="NIK (KTP)"
                      prepend-inner-icon="mdi-card-account-details"
                      variant="outlined"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.npwp"
                      label="NPWP"
                      prepend-inner-icon="mdi-file-document"
                      variant="outlined"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.bpjs_kesehatan"
                      label="BPJS Kesehatan"
                      prepend-inner-icon="mdi-medical-bag"
                      variant="outlined"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model="formData.bpjs_ketenagakerjaan"
                      label="BPJS Ketenagakerjaan"
                      prepend-inner-icon="mdi-badge-account"
                      variant="outlined"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-select
                      v-model="formData.status"
                      :items="statusOptions"
                      label="Status *"
                      prepend-inner-icon="mdi-account-check"
                      variant="outlined"
                      :rules="[rules.required]"
                    ></v-select>
                  </v-col>
                </v-row>
              </v-window-item>

              <!-- Financial Data Tab -->
              <v-window-item value="financial">
                <v-row>
                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model.number="formData.basic_salary"
                      label="Gaji Tetap (Fixed)"
                      prepend-inner-icon="mdi-cash"
                      variant="outlined"
                      type="number"
                      prefix="Rp"
                      hint="Gaji yang tidak terpotong absensi"
                      persistent-hint
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model.number="formData.daily_salary"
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
                      v-model="formData.salary_type"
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
                      v-model="formData.ptkp_status"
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
                      v-model.number="formData.leave_quota"
                      label="Kuota Cuti (hari/tahun)"
                      prepend-inner-icon="mdi-calendar-clock"
                      variant="outlined"
                      type="number"
                    ></v-text-field>
                  </v-col>

                  <v-col cols="12" md="6">
                    <v-text-field
                      v-model.number="formData.leave_used"
                      label="Cuti Terpakai"
                      prepend-inner-icon="mdi-calendar-check"
                      variant="outlined"
                      type="number"
                      :disabled="true"
                    ></v-text-field>
                  </v-col>
                </v-row>
              </v-window-item>
            </v-window>
          </v-form>
        </v-card-text>

        <v-divider></v-divider>

        <v-card-actions class="pa-6">
          <v-spacer></v-spacer>
          <v-btn
            variant="text"
            @click="dialog = false"
          >
            Batal
          </v-btn>
          <v-btn
            color="primary"
            variant="flat"
            :loading="saving"
            @click="saveEmployee"
          >
            Simpan
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Delete Confirmation Dialog -->
    <v-dialog v-model="deleteDialog" max-width="400">
      <v-card>
        <v-card-title class="text-h6">Konfirmasi Hapus</v-card-title>
        <v-card-text>
          Apakah Anda yakin ingin menghapus karyawan <strong>{{ selectedEmployee?.full_name }}</strong>?
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="deleteDialog = false">Batal</v-btn>
          <v-btn color="error" variant="flat" @click="deleteEmployee">Hapus</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Snackbar -->
    <v-snackbar
      v-model="snackbar"
      :color="snackbarColor"
      :timeout="3000"
      location="top right"
    >
      {{ snackbarText }}
      <template v-slot:actions>
        <v-btn icon="mdi-close" size="small" @click="snackbar = false"></v-btn>
      </template>
    </v-snackbar>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()

const loading = ref(false)
const saving = ref(false)
const dialog = ref(false)
const deleteDialog = ref(false)
const editMode = ref(false)
const tab = ref('personal')

const employees = ref([])
const departments = ref([])
const positions = ref([])
const stats = ref({
  total: 0,
  active: 0,
  inactive: 0,
  terminated: 0,
  new_this_month: 0
})

const filters = ref({
  search: '',
  department_id: null,
  status: null,
  contract_type: null
})

const formData = ref({
  // User data
  nip: '',
  email: '',
  username: '',
  password: 'password123',
  full_name: '',
  phone: '',
  role: 'employee',
  status: 'active',
  avatar: null,
  // Employee data
  department_id: null,
  position_id: null,
  location_id: null,
  manager_id: null,
  nik: '',
  npwp: '',
  bpjs_kesehatan: '',
  bpjs_ketenagakerjaan: '',
  birth_date: '',
  birth_place: '',
  gender: 'male',
  address: '',
  join_date: '',
  contract_type: 'PKWT',
  contract_start: '',
  contract_end: '',
  contract_file: null,
  basic_salary: 0,
  daily_salary: 0,
  salary_type: 'mixed',
  ptkp_status: 'TK/0',
  leave_quota: 12,
  leave_used: 0
})

const selectedEmployee = ref(null)
const avatarInput = ref(null)
const form = ref(null)

const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const headers = [
  { title: 'Foto', key: 'avatar', sortable: false },
  { title: 'Nama', key: 'full_name' },
  { title: 'Email', key: 'email' },
  { title: 'Departemen', key: 'department_name' },
  { title: 'Jabatan', key: 'position_name' },
  { title: 'Status', key: 'status' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'center' }
]

const statusOptions = [
  { title: 'Aktif', value: 'active' },
  { title: 'Tidak Aktif', value: 'inactive' },
  { title: 'Resign', value: 'resigned' }
]

const contractTypes = [
  { title: 'PKWT (Kontrak)', value: 'PKWT' },
  { title: 'PKWTT (Tetap)', value: 'PKWTT' },
  { title: 'Probation (Percobaan)', value: 'Probation' },
  { title: 'Internship (Magang)', value: 'Internship' }
]

const genderOptions = [
  { title: 'Laki-laki', value: 'male' },
  { title: 'Perempuan', value: 'female' }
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

const employmentTypes = [
  'Tetap',
  'Kontrak',
  'Magang',
  'Freelance',
  'Paruh Waktu'
]

const rules = {
  required: value => !!value || 'Wajib diisi',
  email: value => /.+@.+\..+/.test(value) || 'Email tidak valid'
}

const loadEmployees = async () => {
  loading.value = true
  try {
    const params = {
      search: filters.value.search,
      department_id: filters.value.department_id,
      status: filters.value.status,
      contract_type: filters.value.contract_type
    }
    
    const response = await api.get('/employees', { params })
    employees.value = response.data.data || []
  } catch (error) {
    console.error('Error loading employees:', error)
    showSnackbar('Gagal memuat data karyawan', 'error')
  } finally {
    loading.value = false
  }
}

const loadStatistics = async () => {
  try {
    const response = await api.get('/employees/statistics')
    stats.value = response.data.data
  } catch (error) {
    console.error('Error loading statistics:', error)
  }
}

const loadDepartments = async () => {
  try {
    const response = await api.get('/departments')
    departments.value = response.data.data || []
  } catch (error) {
    console.error('Error loading departments:', error)
  }
}

const loadPositions = async () => {
  try {
    const response = await api.get('/positions')
    positions.value = response.data.data || []
  } catch (error) {
    console.error('Error loading positions:', error)
  }
}

const generateEmployeeId = async () => {
  try {
    const response = await api.get('/employees/generate-id')
    formData.value.nip = response.data.data.nip
  } catch (error) {
    console.error('Error generating NIP:', error)
  }
}

const handleAvatarUpload = (event) => {
  const file = event.target.files[0]
  if (!file) return

  if (file.size > 2 * 1024 * 1024) {
    showSnackbar('Ukuran file maksimal 2MB', 'error')
    return
  }

  const reader = new FileReader()
  reader.onload = (e) => {
    formData.value.avatar = e.target.result
  }
  reader.readAsDataURL(file)
}

const openAddDialog = async () => {
  editMode.value = false
  formData.value = {
    // User data
    nip: '',
    email: '',
    username: '',
    password: 'password123',
    full_name: '',
    phone: '',
    role: 'employee',
    status: 'active',
    avatar: null,
    // Employee data
    department_id: null,
    position_id: null,
    location_id: null,
    manager_id: null,
    nik: '',
    npwp: '',
    bpjs_kesehatan: '',
    bpjs_ketenagakerjaan: '',
    birth_date: '',
    birth_place: '',
    gender: 'male',
    address: '',
    join_date: new Date().toISOString().split('T')[0],
    contract_type: 'PKWT',
    contract_start: '',
    contract_end: '',
    contract_file: null,
    basic_salary: 0,
    daily_salary: 0,
    salary_type: 'mixed',
    ptkp_status: 'TK/0',
    leave_quota: 12,
    leave_used: 0
  }
  await generateEmployeeId()
  dialog.value = true
}

const editEmployee = (employee) => {
  editMode.value = true
  formData.value = { ...employee }
  if (employee.avatar) {
    formData.value.avatar = `http://localhost:8080/${employee.avatar}`
  }
  dialog.value = true
}

const viewEmployee = (employee) => {
  router.push(`/employees/${employee.id}`)
}

const saveEmployee = async () => {
  const { valid } = await form.value.validate()
  if (!valid) return

  saving.value = true
  try {
    if (editMode.value) {
      await api.put(`/employees/${formData.value.id}`, formData.value)
      showSnackbar('Data karyawan berhasil diupdate', 'success')
    } else {
      await api.post('/employees', formData.value)
      showSnackbar('Karyawan berhasil ditambahkan', 'success')
    }
    
    dialog.value = false
    loadEmployees()
    loadStatistics()
  } catch (error) {
    console.error('Error saving employee:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menyimpan data', 'error')
  } finally {
    saving.value = false
  }
}

const confirmDelete = (employee) => {
  selectedEmployee.value = employee
  deleteDialog.value = true
}

const deleteEmployee = async () => {
  try {
    await api.delete(`/employees/${selectedEmployee.value.id}`)
    showSnackbar('Karyawan berhasil dihapus', 'success')
    deleteDialog.value = false
    loadEmployees()
    loadStatistics()
  } catch (error) {
    console.error('Error deleting employee:', error)
    showSnackbar('Gagal menghapus karyawan', 'error')
  }
}

const getStatusColor = (status) => {
  const colors = {
    active: 'success',
    inactive: 'warning',
    terminated: 'error'
  }
  return colors[status] || 'grey'
}

const getStatusText = (status) => {
  const texts = {
    active: 'Aktif',
    inactive: 'Tidak Aktif',
    resigned: 'Resign',
    terminated: 'Resign'
  }
  return texts[status] || status
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

onMounted(() => {
  loadEmployees()
  loadStatistics()
  loadDepartments()
  loadPositions()
})
</script>

<style scoped>
.employees-container {
  max-width: 1400px;
  margin: 0 auto;
}

.header-card {
  background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.1) 0%, rgba(var(--v-theme-primary), 0.05) 100%);
  border: 1px solid rgba(var(--v-theme-primary), 0.1);
}

.gradient-avatar {
  background: linear-gradient(135deg, rgb(var(--v-theme-primary)) 0%, rgb(var(--v-theme-secondary)) 100%);
  box-shadow: 0 4px 12px rgba(var(--v-theme-primary), 0.3);
}

.stat-card {
  border-radius: 16px;
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.blue-gradient {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.green-gradient {
  background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);
}

.orange-gradient {
  background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.red-gradient {
  background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
}
</style>
