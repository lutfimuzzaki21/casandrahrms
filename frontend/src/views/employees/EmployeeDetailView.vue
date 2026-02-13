<template>
  <v-container fluid>
    <v-row v-if="loading">
      <v-col cols="12" class="text-center">
        <v-progress-circular indeterminate color="primary"></v-progress-circular>
      </v-col>
    </v-row>

    <template v-else-if="employee">
      <!-- Employee Header -->
      <v-row>
        <v-col cols="12">
          <v-card elevation="2" class="mb-4">
            <v-card-text class="pa-6">
              <div class="d-flex align-center">
                <v-avatar size="100" class="mr-6" color="primary">
                  <v-img v-if="employee.avatar" :src="`http://localhost:8080/${employee.avatar}`"></v-img>
                  <span v-else class="text-h3">{{ employee.full_name?.charAt(0) }}</span>
                </v-avatar>
                <div class="flex-grow-1">
                  <h2 class="text-h4 font-weight-bold mb-2">{{ employee.full_name }}</h2>
                  <div class="d-flex flex-wrap gap-2">
                    <v-chip color="primary" variant="flat">
                      <v-icon start>mdi-identifier</v-icon>
                      {{ employee.nip }}
                    </v-chip>
                    <v-chip color="info" variant="flat">
                      <v-icon start>mdi-briefcase</v-icon>
                      {{ employee.position_name || '-' }}
                    </v-chip>
                    <v-chip color="success" variant="flat">
                      <v-icon start>mdi-office-building</v-icon>
                      {{ employee.department_name || '-' }}
                    </v-chip>
                    <v-chip :color="getRoleColor(employee.role)" variant="flat">
                      <v-icon start>mdi-shield-account</v-icon>
                      {{ getRoleText(employee.role) }}
                    </v-chip>
                  </div>
                </div>
                <v-btn
                  color="primary"
                  prepend-icon="mdi-pencil"
                  @click="$router.push(`/employees/${employee.id}/edit`)"
                >
                  Edit
                </v-btn>
              </div>
            </v-card-text>
          </v-card>
        </v-col>
      </v-row>

      <!-- Tabs -->
      <v-row>
        <v-col cols="12">
          <v-card elevation="2">
            <v-tabs v-model="tab" bg-color="primary" dark>
              <v-tab value="info">
                <v-icon start>mdi-account</v-icon>
                Informasi Pribadi
              </v-tab>
              <v-tab value="structure">
                <v-icon start>mdi-sitemap</v-icon>
                Struktur Organisasi
              </v-tab>
              <v-tab value="contract">
                <v-icon start>mdi-file-document</v-icon>
                Kontrak Kerja
              </v-tab>
              <v-tab value="attendance">
                <v-icon start>mdi-calendar-check</v-icon>
                Riwayat Presensi
              </v-tab>
              <v-tab value="salary">
                <v-icon start>mdi-cash-multiple</v-icon>
                Komponen Gaji
              </v-tab>
            </v-tabs>

            <v-window v-model="tab">
              <!-- Personal Info Tab -->
              <v-window-item value="info">
                <v-card-text class="pa-6">
                  <v-row>
                    <v-col cols="12" md="6">
                      <h3 class="text-h6 mb-4">Data Pribadi</h3>
                      <v-table density="comfortable">
                        <tbody>
                          <tr>
                            <td class="font-weight-bold" width="180">Nama Lengkap</td>
                            <td>{{ employee.full_name }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Email</td>
                            <td>{{ employee.email }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Telepon</td>
                            <td>{{ employee.phone || '-' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">NIK (KTP)</td>
                            <td>{{ employee.nik || '-' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Jenis Kelamin</td>
                            <td>{{ employee.gender === 'male' ? 'Laki-laki' : 'Perempuan' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Tempat, Tanggal Lahir</td>
                            <td>{{ employee.birth_place }}, {{ formatDate(employee.birth_date) }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Alamat</td>
                            <td>{{ employee.address || '-' }}</td>
                          </tr>
                        </tbody>
                      </v-table>
                    </v-col>

                    <v-col cols="12" md="6">
                      <h3 class="text-h6 mb-4">Data Kepegawaian</h3>
                      <v-table density="comfortable">
                        <tbody>
                          <tr>
                            <td class="font-weight-bold" width="180">NIP</td>
                            <td>{{ employee.nip }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Departemen</td>
                            <td>{{ employee.department_name || '-' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Jabatan</td>
                            <td>{{ employee.position_name || '-' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">Lokasi Kerja</td>
                            <td>{{ employee.location_name || '-' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">NPWP</td>
                            <td>{{ employee.npwp || '-' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">BPJS Kesehatan</td>
                            <td>{{ employee.bpjs_kesehatan || '-' }}</td>
                          </tr>
                          <tr>
                            <td class="font-weight-bold">BPJS Ketenagakerjaan</td>
                            <td>{{ employee.bpjs_ketenagakerjaan || '-' }}</td>
                          </tr>
                        </tbody>
                      </v-table>
                    </v-col>
                  </v-row>
                </v-card-text>
              </v-window-item>

              <!-- Organization Structure Tab -->
              <v-window-item value="structure">
                <v-card-text class="pa-6">
                  <h3 class="text-h6 mb-4">Struktur Organisasi</h3>
                  
                  <v-row>
                    <!-- Department Card -->
                    <v-col cols="12" md="4">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-center">
                            <v-icon size="48" color="primary" class="mb-3">mdi-office-building</v-icon>
                            <h4 class="text-subtitle-1 text-grey">Departemen</h4>
                            <p class="text-h6 font-weight-bold">{{ employee.department_name || '-' }}</p>
                            <v-chip v-if="department" color="primary" variant="tonal" size="small" class="mt-2">
                              {{ department.code }}
                            </v-chip>
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <!-- Position Card -->
                    <v-col cols="12" md="4">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-center">
                            <v-icon size="48" color="info" class="mb-3">mdi-briefcase</v-icon>
                            <h4 class="text-subtitle-1 text-grey">Jabatan</h4>
                            <p class="text-h6 font-weight-bold">{{ employee.position_name || '-' }}</p>
                            <v-chip v-if="position" :color="getLevelColor(position.level)" variant="tonal" size="small" class="mt-2">
                              {{ position.level }}
                            </v-chip>
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <!-- Location Card -->
                    <v-col cols="12" md="4">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-center">
                            <v-icon size="48" color="success" class="mb-3">mdi-map-marker</v-icon>
                            <h4 class="text-subtitle-1 text-grey">Lokasi Kerja</h4>
                            <p class="text-h6 font-weight-bold">{{ employee.location_name || '-' }}</p>
                            <v-chip v-if="location" color="success" variant="tonal" size="small" class="mt-2">
                              {{ location.type }}
                            </v-chip>
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>
                  </v-row>

                  <!-- Manager Info -->
                  <v-row class="mt-4" v-if="department && department.manager_id">
                    <v-col cols="12">
                      <v-card variant="outlined">
                        <v-card-title>
                          <v-icon class="mr-2">mdi-account-tie</v-icon>
                          Manager Departemen
                        </v-card-title>
                        <v-card-text>
                          <div class="d-flex align-center">
                            <v-avatar size="60" color="primary" class="mr-4">
                              <span class="text-h6">M</span>
                            </v-avatar>
                            <div>
                              <p class="text-h6 mb-1">Manager Name</p>
                              <p class="text-caption text-grey">{{ department.name }}</p>
                            </div>
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>
                  </v-row>
                </v-card-text>
              </v-window-item>

              <!-- Contract Tab -->
              <v-window-item value="contract">
                <v-card-text class="pa-6">
                  <div class="d-flex justify-space-between align-center mb-4">
                    <h3 class="text-h6">Informasi Kontrak Kerja</h3>
                    <v-btn 
                      color="primary" 
                      prepend-icon="mdi-pencil" 
                      @click="$router.push('/employees/contracts')"
                    >
                      Edit Kontrak
                    </v-btn>
                  </div>

                  <v-row v-if="employee.contract_type">
                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Tipe Kontrak</div>
                          <v-chip :color="getContractTypeColor(employee.contract_type)" variant="flat" size="large">
                            <v-icon start>mdi-file-document</v-icon>
                            {{ employee.contract_type }}
                          </v-chip>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Gaji Tetap (Fixed)</div>
                          <div class="text-h5 font-weight-bold text-success">
                            {{ formatCurrency(employee.basic_salary) }}
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Gaji Harian (Daily)</div>
                          <div class="text-h5 font-weight-bold text-primary">
                            {{ formatCurrency(employee.daily_salary || 0) }}
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Status PTKP</div>
                          <div class="text-h6">
                            <v-icon class="mr-2">mdi-file-document</v-icon>
                            {{ employee.ptkp_status || 'TK/0' }}
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Tanggal Bergabung</div>
                          <div class="text-h6">
                            <v-icon class="mr-2">mdi-calendar-check</v-icon>
                            {{ formatDate(employee.join_date) || '-' }}
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Periode Kontrak</div>
                          <div class="text-h6">
                            <v-icon class="mr-2">mdi-calendar-range</v-icon>
                            <div v-if="employee.contract_type === 'PKWTT'" class="text-success">
                              Kontrak Tetap
                            </div>
                            <div v-else>
                              {{ formatDate(employee.contract_start) }} - {{ formatDate(employee.contract_end) }}
                            </div>
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Status Kontrak</div>
                          <v-chip :color="getEmployeeContractStatus()" size="large" variant="flat">
                            <v-icon start>mdi-check-circle</v-icon>
                            {{ getEmployeeContractStatusText() }}
                          </v-chip>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" md="6">
                      <v-card variant="outlined" class="h-100">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Kuota Cuti Tahunan</div>
                          <div class="text-h6">
                            <v-icon class="mr-2">mdi-calendar-blank</v-icon>
                            {{ employee.leave_quota || 12 }} hari (Terpakai: {{ employee.leave_used || 0 }})
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>

                    <v-col cols="12" v-if="employee.contract_file">
                      <v-card variant="outlined">
                        <v-card-text>
                          <div class="text-caption text-grey mb-2">Dokumen Kontrak</div>
                          <v-btn
                            color="primary"
                            prepend-icon="mdi-file-pdf-box"
                            @click="downloadContract(employee.contract_file)"
                          >
                            Download Kontrak
                          </v-btn>
                        </v-card-text>
                      </v-card>
                    </v-col>
                  </v-row>

                  <v-alert v-else type="info" variant="tonal">
                    Belum ada data kontrak kerja untuk karyawan ini. Silakan isi data kontrak melalui menu 
                    <strong>Karyawan → Kontrak Kerja</strong>.
                  </v-alert>
                </v-card-text>
              </v-window-item>

              <!-- Attendance History Tab -->
              <v-window-item value="attendance">
                <v-card-text class="pa-6">
                  <h3 class="text-h6 mb-4">Riwayat Presensi (7 Hari Terakhir)</h3>
                  
                  <v-alert v-if="attendances.length === 0" type="info" variant="tonal">
                    Belum ada data presensi untuk karyawan ini.
                  </v-alert>

                  <v-table v-else>
                    <thead>
                      <tr>
                        <th>Tanggal</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Durasi Kerja</th>
                        <th>Status</th>
                        <th>Lokasi</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="att in attendances" :key="att.id">
                        <td>{{ formatDate(att.date) }}</td>
                        <td>{{ formatTime(att.check_in) }}</td>
                        <td>{{ formatTime(att.check_out) }}</td>
                        <td>{{ formatWorkHours(att.work_hours) }}</td>
                        <td>
                          <v-chip :color="getStatusColor(att.status)" size="small" variant="flat">
                            {{ getStatusText(att.status) }}
                          </v-chip>
                        </td>
                        <td>{{ att.location_name || '-' }}</td>
                      </tr>
                    </tbody>
                  </v-table>
                </v-card-text>
              </v-window-item>

              <!-- Salary Components Tab -->
              <v-window-item value="salary">
                <v-card-text class="pa-6">
                  <div class="d-flex justify-space-between align-center mb-4">
                    <h3 class="text-h6">Komponen Gaji Karyawan</h3>
                    <v-btn color="primary" prepend-icon="mdi-plus" @click="openComponentDialog()">
                      Tambah Komponen
                    </v-btn>
                  </div>

                  <v-alert v-if="salaryComponents.length === 0" type="info" variant="tonal" class="mb-4">
                    Belum ada komponen gaji khusus untuk karyawan ini. Sistem akan menggunakan komponen gaji universal.
                  </v-alert>

                  <v-row v-else>
                    <v-col cols="12" md="6" v-for="component in salaryComponents" :key="component.id">
                      <v-card elevation="1" :color="component.type === 'allowance' ? 'success-lighten-5' : 'error-lighten-5'">
                        <v-card-text>
                          <div class="d-flex justify-space-between align-center">
                            <div class="flex-grow-1">
                              <div class="d-flex align-center mb-2">
                                <v-icon :color="component.type === 'allowance' ? 'success' : 'error'" class="mr-2">
                                  {{ component.type === 'allowance' ? 'mdi-plus-circle' : 'mdi-minus-circle' }}
                                </v-icon>
                                <h4>{{ component.name }}</h4>
                              </div>
                              <p class="text-caption mb-1">Kode: {{ component.code }}</p>
                              <p class="text-h6 font-weight-bold mb-1">
                                {{ formatCurrency(component.amount) }}
                              </p>
                              <p class="text-caption text-medium-emphasis">
                                Efektif: {{ formatDate(component.effective_date) }}
                              </p>
                              <v-chip size="x-small" :color="component.is_taxable ? 'orange' : 'grey'" class="mt-1">
                                {{ component.is_taxable ? 'Kena Pajak' : 'Non-Pajak' }}
                              </v-chip>
                            </div>
                            <div class="ml-2">
                              <v-btn icon="mdi-pencil" size="small" variant="text" @click="openComponentDialog(component)"></v-btn>
                              <v-btn icon="mdi-delete" size="small" variant="text" color="error" @click="deleteComponent(component)"></v-btn>
                            </div>
                          </div>
                        </v-card-text>
                      </v-card>
                    </v-col>
                  </v-row>
                </v-card-text>
              </v-window-item>
            </v-window>
          </v-card>
        </v-col>
      </v-row>
    </template>

    <!-- Salary Component Dialog -->
    <v-dialog v-model="componentDialog" max-width="600">
      <v-card>
        <v-card-title class="bg-primary">
          <span class="text-white">{{ editingComponent ? 'Edit' : 'Tambah' }} Komponen Gaji</span>
        </v-card-title>

        <v-card-text class="pt-4">
          <v-form>
            <v-select
              v-if="!editingComponent"
              v-model="componentForm.component_id"
              :items="availableComponents"
              item-title="name"
              item-value="id"
              label="Pilih Komponen"
              variant="outlined"
              :disabled="!!editingComponent"
            >
              <template v-slot:item="{ props, item }">
                <v-list-item v-bind="props">
                  <template v-slot:prepend>
                    <v-icon :color="item.raw.type === 'allowance' ? 'success' : 'error'">
                      {{ item.raw.type === 'allowance' ? 'mdi-plus-circle' : 'mdi-minus-circle' }}
                    </v-icon>
                  </template>
                  <template v-slot:subtitle>
                    <span class="text-caption">{{ item.raw.code }} - Default: {{ formatCurrency(item.raw.default_amount) }}</span>
                  </template>
                </v-list-item>
              </template>
            </v-select>

            <v-text-field
              v-model="componentForm.amount"
              label="Jumlah"
              variant="outlined"
              type="number"
              prefix="Rp"
              step="1000"
            ></v-text-field>

            <v-text-field
              v-model="componentForm.effective_date"
              label="Tanggal Efektif"
              variant="outlined"
              type="date"
            ></v-text-field>
          </v-form>
        </v-card-text>

        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="componentDialog = false">Batal</v-btn>
          <v-btn color="primary" variant="flat" @click="saveComponent">Simpan</v-btn>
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
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'

const route = useRoute()
const tab = ref('info')
const loading = ref(false)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const employee = ref(null)
const department = ref(null)
const position = ref(null)
const location = ref(null)
const attendances = ref([])
const salaryComponents = ref([])
const availableComponents = ref([])
const componentDialog = ref(false)
const componentForm = ref({
  component_id: null,
  amount: null,
  effective_date: new Date().toISOString().split('T')[0]
})
const editingComponent = ref(null)

const loadEmployee = async () => {
  loading.value = true
  try {
    const response = await api.get(`/employees/${route.params.id}`)
    employee.value = response.data.data

    // Load related data
    if (employee.value.department_id) {
      const deptResponse = await api.get(`/departments/${employee.value.department_id}`)
      department.value = deptResponse.data.data
    }
    if (employee.value.position_id) {
      const posResponse = await api.get(`/positions/${employee.value.position_id}`)
      position.value = posResponse.data.data
    }
    if (employee.value.location_id) {
      const locResponse = await api.get(`/attendance/locations/${employee.value.location_id}`)
      location.value = locResponse.data.data
    }
  } catch (error) {
    console.error('Error loading employee:', error)
    showSnackbar('Gagal memuat data karyawan', 'error')
  } finally {
    loading.value = false
  }
}

const loadAttendances = async () => {
  try {
    const response = await api.get(`/attendance/history`, {
      params: {
        user_id: employee.value.user_id,
        limit: 7
      }
    })
    attendances.value = response.data.data || []
  } catch (error) {
    console.error('Error loading attendances:', error)
  }
}

const loadSalaryComponents = async () => {
  try {
    const response = await api.get(`/employees/${route.params.id}/salary-components`)
    salaryComponents.value = response.data.data || []
  } catch (error) {
    console.error('Error loading salary components:', error)
    if (error.response) {
      console.error('Response data:', error.response.data)
      console.error('Response status:', error.response.status)
    }
    // Don't show error to user if it's just empty data
    salaryComponents.value = []
  }
}

const loadAvailableComponents = async () => {
  try {
    const response = await api.get(`/employees/${route.params.id}/available-components`)
    availableComponents.value = response.data.data || []
  } catch (error) {
    console.error('Error loading available components:', error)
    if (error.response) {
      console.error('Response data:', error.response.data)
      showSnackbar(error.response.data.message || 'Gagal memuat komponen yang tersedia', 'error')
    }
    availableComponents.value = []
  }
}

const openComponentDialog = (component = null) => {
  if (component) {
    // Edit mode
    editingComponent.value = component
    componentForm.value = {
      component_id: component.component_id,
      amount: component.amount,
      effective_date: component.effective_date || new Date().toISOString().split('T')[0]
    }
  } else {
    // Add mode
    editingComponent.value = null
    componentForm.value = {
      component_id: null,
      amount: null,
      effective_date: new Date().toISOString().split('T')[0]
    }
    loadAvailableComponents()
  }
  componentDialog.value = true
}

const saveComponent = async () => {
  try {
    if (editingComponent.value) {
      // Update
      await api.put(
        `/employees/${route.params.id}/salary-components/${editingComponent.value.id}`,
        componentForm.value
      )
      showSnackbar('Komponen gaji berhasil diupdate', 'success')
    } else {
      // Create
      await api.post(
        `/employees/${route.params.id}/salary-components`,
        componentForm.value
      )
      showSnackbar('Komponen gaji berhasil ditambahkan', 'success')
    }
    
    componentDialog.value = false
    loadSalaryComponents()
  } catch (error) {
    console.error('Error saving component:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menyimpan komponen gaji', 'error')
  }
}

const deleteComponent = async (component) => {
  if (!confirm('Yakin ingin menghapus komponen gaji ini?')) return
  
  try {
    await api.delete(`/employees/${route.params.id}/salary-components/${component.id}`)
    showSnackbar('Komponen gaji berhasil dihapus', 'success')
    loadSalaryComponents()
  } catch (error) {
    console.error('Error deleting component:', error)
    showSnackbar('Gagal menghapus komponen gaji', 'error')
  }
}

const getRoleColor = (role) => {
  const colors = {
    owner: 'purple',
    admin: 'indigo',
    manager: 'blue',
    employee: 'teal'
  }
  return colors[role] || 'grey'
}

const getRoleText = (role) => {
  const texts = {
    owner: 'Owner',
    admin: 'Admin',
    manager: 'Manager',
    employee: 'Employee'
  }
  return texts[role] || role
}

const getLevelColor = (level) => {
  const colors = {
    'Director': 'purple',
    'Manager': 'indigo',
    'Supervisor': 'blue',
    'Senior Staff': 'teal',
    'Staff': 'green',
    'Junior Staff': 'orange'
  }
  return colors[level] || 'grey'
}

const getStatusColor = (status) => {
  const colors = {
    present: 'success',
    late: 'warning',
    absent: 'error',
    leave: 'info'
  }
  return colors[status] || 'grey'
}

const getStatusText = (status) => {
  const texts = {
    present: 'Hadir',
    late: 'Terlambat',
    absent: 'Tidak Hadir',
    leave: 'Cuti'
  }
  return texts[status] || status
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

const getEmployeeContractStatus = () => {
  if (!employee.value) return 'success'
  
  // Cek status user
  if (employee.value.status === 'resigned') return 'error'
  
  // PKWTT selalu aktif
  if (employee.value.contract_type === 'PKWTT') return 'success'
  
  // Cek tanggal berakhir untuk kontrak lainnya
  if (!employee.value.contract_end) return 'success'
  
  const today = new Date()
  const endDate = new Date(employee.value.contract_end)
  const daysUntilEnd = Math.ceil((endDate - today) / (1000 * 60 * 60 * 24))

  if (daysUntilEnd < 0) return 'error'
  if (daysUntilEnd <= 30) return 'warning'
  return 'success'
}

const getEmployeeContractStatusText = () => {
  if (!employee.value) return 'Aktif'
  
  if (employee.value.status === 'resigned') return 'Berakhir (Resign)'
  
  if (employee.value.contract_type === 'PKWTT') return 'Aktif (Tetap)'
  
  if (!employee.value.contract_end) return 'Aktif'
  
  const today = new Date()
  const endDate = new Date(employee.value.contract_end)
  const daysUntilEnd = Math.ceil((endDate - today) / (1000 * 60 * 60 * 24))

  if (daysUntilEnd < 0) return 'Berakhir'
  if (daysUntilEnd <= 30) return `Akan Berakhir (${daysUntilEnd} hari lagi)`
  return 'Aktif'
}

const downloadContract = (filePath) => {
  window.open(`http://localhost:8080/${filePath}`, '_blank')
}

const formatDate = (dateString) => {
  if (!dateString) return '-'
  const date = new Date(dateString)
  return date.toLocaleDateString('id-ID', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatTime = (timeString) => {
  if (!timeString) return '-'
  const time = new Date(timeString)
  return time.toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit'
  })
}

const formatWorkHours = (hours) => {
  if (!hours) return '-'
  const numHours = parseFloat(hours)
  if (isNaN(numHours)) return '-'
  return numHours.toFixed(2) + ' jam'
}

const formatCurrency = (amount) => {
  if (!amount) return '-'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(amount)
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

onMounted(() => {
  loadEmployee()
  loadSalaryComponents()
  
  // Load attendances after employee data is loaded
  setTimeout(() => {
    if (employee.value?.user_id) {
      loadAttendances()
    }
  }, 500)
})
</script>

<style scoped>
.gap-2 {
  gap: 8px;
}

.h-100 {
  height: 100%;
}
</style>
