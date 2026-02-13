<template>
  <v-container fluid class="pa-6">
    <!-- Header -->
    <div class="d-flex align-center mb-6">
      <div>
        <h1 class="text-h4 font-weight-bold text-gradient mb-2">
          <v-icon icon="mdi-briefcase-clock" size="32" class="mr-2"></v-icon>
          Penggajian
        </h1>
        <p class="text-body-2 text-grey">Kelola proses penggajian karyawan</p>
      </div>
      <v-spacer></v-spacer>
      <v-btn
        color="primary"
        prepend-icon="mdi-plus-circle"
        @click="openGenerateDialog"
        elevation="2"
      >
        Generate Payroll
      </v-btn>
    </div>

    <!-- Summary Cards -->
    <v-row class="mb-6">
      <v-col cols="12" md="3">
        <v-card class="stat-card draft-card" elevation="2">
          <v-card-text>
            <div class="d-flex align-center justify-space-between mb-2">
              <v-icon icon="mdi-file-document-edit" size="40" color="orange"></v-icon>
              <div class="text-right">
                <div class="text-h4 font-weight-bold">{{ summary?.by_status?.draft?.total_employees || 0 }}</div>
                <div class="text-caption">Draft</div>
              </div>
            </div>
            <div class="text-subtitle-2 mt-2">
              {{ formatCurrency(summary?.by_status?.draft?.total_net || 0) }}
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="3">
        <v-card class="stat-card approved-card" elevation="2">
          <v-card-text>
            <div class="d-flex align-center justify-space-between mb-2">
              <v-icon icon="mdi-check-circle" size="40" color="success"></v-icon>
              <div class="text-right">
                <div class="text-h4 font-weight-bold">{{ summary?.by_status?.approved?.total_employees || 0 }}</div>
                <div class="text-caption">Disetujui</div>
              </div>
            </div>
            <div class="text-subtitle-2 mt-2">
              {{ formatCurrency(summary?.by_status?.approved?.total_net || 0) }}
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="3">
        <v-card class="stat-card paid-card" elevation="2">
          <v-card-text>
            <div class="d-flex align-center justify-space-between mb-2">
              <v-icon icon="mdi-cash-check" size="40" color="primary"></v-icon>
              <div class="text-right">
                <div class="text-h4 font-weight-bold">{{ summary?.by_status?.paid?.total_employees || 0 }}</div>
                <div class="text-caption">Dibayar</div>
              </div>
            </div>
            <div class="text-subtitle-2 mt-2">
              {{ formatCurrency(summary?.by_status?.paid?.total_net || 0) }}
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="3">
        <v-card class="stat-card total-card" elevation="2">
          <v-card-text>
            <div class="d-flex align-center justify-space-between mb-2">
              <v-icon icon="mdi-cash-multiple" size="40" color="indigo"></v-icon>
              <div class="text-right">
                <div class="text-h4 font-weight-bold">{{ summary?.total_employees || 0 }}</div>
                <div class="text-caption">Total</div>
              </div>
            </div>
            <div class="text-subtitle-2 mt-2">
              {{ formatCurrency(summary?.total_net || 0) }}
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Filters -->
    <v-card elevation="0" class="mb-4">
      <v-card-text>
        <v-row>
          <v-col cols="12" md="3">
            <v-select
              v-model="filters.month"
              :items="monthOptions"
              label="Bulan"
              @update:model-value="loadData"
            ></v-select>
          </v-col>
          <v-col cols="12" md="3">
            <v-select
              v-model="filters.year"
              :items="yearOptions"
              label="Tahun"
              @update:model-value="loadData"
            ></v-select>
          </v-col>
          <v-col cols="12" md="3">
            <v-select
              v-model="filters.status"
              :items="statusOptions"
              label="Status"
              clearable
              @update:model-value="loadData"
            ></v-select>
          </v-col>
        </v-row>
      </v-card-text>
    </v-card>

    <!-- Table -->
    <v-card elevation="0" class="glass-card">
      <v-data-table
        :headers="headers"
        :items="payrollStore.payrolls"
        :loading="loading"
        elevation="0"
      >
        <template #item.employee_name="{ item }">
          <div class="d-flex align-center">
            <v-avatar size="32" color="primary" class="mr-2">
              <span class="text-white text-caption">{{ getInitials(item.employee_name) }}</span>
            </v-avatar>
            <div>
              <div class="font-weight-medium">{{ item.employee_name }}</div>
              <div class="text-caption text-grey">{{ item.department_name }}</div>
            </div>
          </div>
        </template>

        <template #item.period="{ item }">
          {{ getMonthName(item.period_month) }} {{ item.period_year }}
        </template>

        <template #item.basic_salary="{ item }">
          {{ formatCurrency(item.basic_salary) }}
        </template>

        <template #item.total_allowances="{ item }">
          <span class="text-success">+{{ formatCurrency(item.total_allowances) }}</span>
        </template>

        <template #item.total_deductions="{ item }">
          <span class="text-error">-{{ formatCurrency(item.total_deductions) }}</span>
        </template>

        <template #item.net_salary="{ item }">
          <strong>{{ formatCurrency(item.net_salary) }}</strong>
        </template>

        <template #item.status="{ item }">
          <v-chip
            :color="getStatusColor(item.status)"
            size="small"
            label
          >
            {{ getStatusText(item.status) }}
          </v-chip>
        </template>

        <template #item.actions="{ item }">
          <v-menu>
            <template #activator="{ props }">
              <v-btn
                icon="mdi-dots-vertical"
                size="small"
                variant="text"
                v-bind="props"
              ></v-btn>
            </template>
            <v-list>
              <v-list-item @click="viewDetail(item)">
                <v-list-item-title>
                  <v-icon icon="mdi-eye" size="small" class="mr-2"></v-icon>
                  Lihat Detail
                </v-list-item-title>
              </v-list-item>
              
              <v-list-item
                v-if="item.status === 'draft'"
                @click="approvePayroll(item)"
              >
                <v-list-item-title>
                  <v-icon icon="mdi-check" size="small" class="mr-2"></v-icon>
                  Setujui
                </v-list-item-title>
              </v-list-item>

              <v-list-item
                v-if="item.status === 'approved'"
                @click="markAsPaid(item)"
              >
                <v-list-item-title>
                  <v-icon icon="mdi-cash-check" size="small" class="mr-2"></v-icon>
                  Tandai Dibayar
                </v-list-item-title>
              </v-list-item>
            </v-list>
          </v-menu>
        </template>
      </v-data-table>
    </v-card>

    <!-- Generate Dialog -->
    <v-dialog v-model="generateDialog" max-width="700">
      <v-card>
        <v-card-title class="d-flex align-center">
          <v-icon icon="mdi-plus-circle" class="mr-2"></v-icon>
          Generate Payroll
        </v-card-title>
        
        <v-card-text>
          <v-form ref="formRef">
            <v-row>
              <v-col cols="12" md="6">
                <v-select
                  v-model="generateForm.month"
                  :items="monthOptions"
                  label="Bulan"
                  :rules="[v => !!v || 'Bulan wajib dipilih']"
                  required
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="generateForm.year"
                  :items="yearOptions"
                  label="Tahun"
                  :rules="[v => !!v || 'Tahun wajib dipilih']"
                  required
                ></v-select>
              </v-col>

              <v-col cols="12">
                <v-autocomplete
                  v-model="generateForm.employee_ids"
                  :items="employees"
                  item-title="full_name"
                  item-value="id"
                  label="Pilih Karyawan"
                  :rules="[v => v && v.length > 0 || 'Pilih minimal 1 karyawan']"
                  multiple
                  chips
                  closable-chips
                  :loading="loadingEmployees"
                >
                  <template #chip="{ item, props }">
                    <v-chip v-bind="props" color="primary" size="small">
                      {{ item.title }}
                    </v-chip>
                  </template>
                  <template #item="{ item, props }">
                    <v-list-item v-bind="props">
                      <v-list-item-title>{{ item.raw.full_name }}</v-list-item-title>
                      <v-list-item-subtitle>{{ item.raw.nip }} - {{ item.raw.department_name }}</v-list-item-subtitle>
                    </v-list-item>
                  </template>
                </v-autocomplete>
              </v-col>
            </v-row>
          </v-form>
        </v-card-text>

        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="generateDialog = false">Batal</v-btn>
          <v-btn
            color="primary"
            :loading="loading"
            @click="generatePayroll"
          >
            Generate
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Detail Dialog -->
    <v-dialog v-model="detailDialog" max-width="800">
      <v-card v-if="currentPayroll">
        <v-card-title class="d-flex align-center">
          <v-icon icon="mdi-file-document" class="mr-2"></v-icon>
          Detail Payroll
        </v-card-title>
        
        <v-card-text>
          <v-row>
            <v-col cols="12" md="6">
              <div class="mb-4">
                <div class="text-caption text-grey">Karyawan</div>
                <div class="text-h6">{{ currentPayroll.employee_name }}</div>
              </div>
            </v-col>
            <v-col cols="12" md="6">
              <div class="mb-4">
                <div class="text-caption text-grey">Periode</div>
                <div class="text-h6">{{ getMonthName(currentPayroll.period_month) }} {{ currentPayroll.period_year }}</div>
              </div>
            </v-col>

            <v-col cols="12">
              <v-divider class="my-2"></v-divider>
            </v-col>

            <!-- Salary Breakdown -->
            <v-col cols="12">
              <div class="text-subtitle-1 font-weight-bold mb-3">Rincian Gaji</div>
              
              <v-list>
                <v-list-item>
                  <v-list-item-title>Gaji Tetap (Fixed)</v-list-item-title>
                  <template #append>
                    <span class="font-weight-bold text-success">{{ formatCurrency(currentPayroll.basic_salary_actual || 0) }}</span>
                  </template>
                </v-list-item>

                <v-list-item v-if="currentPayroll.daily_salary_actual && currentPayroll.daily_salary_actual > 0">
                  <v-list-item-title>
                    Gaji Harian (Daily)
                    <span class="text-caption text-grey ml-2">*terpotong absensi</span>
                  </v-list-item-title>
                  <template #append>
                    <span class="font-weight-bold text-success">{{ formatCurrency(currentPayroll.daily_salary_actual) }}</span>
                  </template>
                </v-list-item>

                <v-divider></v-divider>

                <v-list-subheader>TUNJANGAN</v-list-subheader>
                <v-list-item
                  v-for="detail in allowanceDetails"
                  :key="detail.id"
                >
                  <v-list-item-title>{{ detail.component_name }}</v-list-item-title>
                  <template #append>
                    <span class="text-success">+{{ formatCurrency(detail.amount) }}</span>
                  </template>
                </v-list-item>

                <v-divider></v-divider>

                <v-list-subheader>POTONGAN</v-list-subheader>
                <v-list-item
                  v-for="detail in deductionDetails"
                  :key="detail.id"
                >
                  <v-list-item-title>{{ detail.component_name }}</v-list-item-title>
                  <template #append>
                    <span class="text-error">-{{ formatCurrency(detail.amount) }}</span>
                  </template>
                </v-list-item>

                <v-divider class="my-2"></v-divider>

                <v-list-item class="bg-grey-lighten-4">
                  <v-list-item-title class="font-weight-bold">TOTAL GAJI BERSIH</v-list-item-title>
                  <template #append>
                    <span class="text-h6 font-weight-bold text-primary">
                      {{ formatCurrency(currentPayroll.net_salary) }}
                    </span>
                  </template>
                </v-list-item>
              </v-list>
            </v-col>

            <v-col cols="12">
              <v-divider class="my-2"></v-divider>
            </v-col>

            <!-- Attendance Info -->
            <v-col cols="12" md="3">
              <div class="text-caption text-grey">Hari Kerja</div>
              <div class="text-h6">{{ currentPayroll.working_days || 0 }} hari</div>
            </v-col>

            <v-col cols="12" md="3">
              <div class="text-caption text-grey">Hari Hadir</div>
              <div class="text-h6 text-success">{{ currentPayroll.attendance_days || 0 }} hari</div>
            </v-col>

            <v-col cols="12" md="3">
              <div class="text-caption text-grey">Cuti Diambil</div>
              <div class="text-h6 text-info">{{ currentPayroll.leave_days || 0 }} hari</div>
            </v-col>

            <v-col cols="12" md="3">
              <div class="text-caption text-grey">Hari Absent</div>
              <div class="text-h6 text-error">{{ currentPayroll.absent_days || 0 }} hari</div>
            </v-col>
          </v-row>

          <v-row v-if="currentPayroll.notes">
            <v-col cols="12">
              <v-divider class="my-2"></v-divider>
              <div class="text-subtitle-2 font-weight-bold">Catatan</div>
              <div class="text-body-2 text-grey">{{ currentPayroll.notes }}</div>
            </v-col>
          </v-row>
        </v-card-text>

        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="detailDialog = false">Tutup</v-btn>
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
import { ref, computed, onMounted } from 'vue'
import { usePayrollStore } from '@/stores/payroll'
import { useEmployeeStore } from '@/stores/employee'

const payrollStore = usePayrollStore()
const employeeStore = useEmployeeStore()

const generateDialog = ref(false)
const detailDialog = ref(false)
const formRef = ref(null)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')
const loadingEmployees = ref(false)

const currentDate = new Date()
const filters = ref({
  month: currentDate.getMonth() + 1,
  year: currentDate.getFullYear(),
  status: null
})

const generateForm = ref({
  month: currentDate.getMonth() + 1,
  year: currentDate.getFullYear(),
  employee_ids: []
})

const summary = computed(() => payrollStore.summary)
const loading = computed(() => payrollStore.loading)
const currentPayroll = computed(() => payrollStore.currentPayroll)
const employees = computed(() => employeeStore.employees || [])

const allowanceDetails = computed(() => {
  if (!currentPayroll.value?.details) return []
  return currentPayroll.value.details.filter(d => d.component_type === 'allowance')
})

const deductionDetails = computed(() => {
  if (!currentPayroll.value?.details) return []
  return currentPayroll.value.details.filter(d => d.component_type === 'deduction')
})

const headers = [
  { title: 'Karyawan', key: 'employee_name', sortable: true },
  { title: 'Periode', key: 'period', sortable: true },
  { title: 'Gaji Pokok', key: 'basic_salary', sortable: true },
  { title: 'Tunjangan', key: 'total_allowances', sortable: true },
  { title: 'Potongan', key: 'total_deductions', sortable: true },
  { title: 'Gaji Bersih', key: 'net_salary', sortable: true },
  { title: 'Status', key: 'status', align: 'center' },
  { title: 'Aksi', key: 'actions', align: 'center', sortable: false }
]

const monthOptions = [
  { title: 'Januari', value: 1 },
  { title: 'Februari', value: 2 },
  { title: 'Maret', value: 3 },
  { title: 'April', value: 4 },
  { title: 'Mei', value: 5 },
  { title: 'Juni', value: 6 },
  { title: 'Juli', value: 7 },
  { title: 'Agustus', value: 8 },
  { title: 'September', value: 9 },
  { title: 'Oktober', value: 10 },
  { title: 'November', value: 11 },
  { title: 'Desember', value: 12 }
]

const yearOptions = computed(() => {
  const years = []
  const currentYear = new Date().getFullYear()
  for (let i = currentYear - 2; i <= currentYear + 1; i++) {
    years.push({ title: i.toString(), value: i })
  }
  return years
})

const statusOptions = [
  { title: 'Draft', value: 'draft' },
  { title: 'Disetujui', value: 'approved' },
  { title: 'Dibayar', value: 'paid' }
]

const formatCurrency = (value) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(value)
}

const getMonthName = (month) => {
  const monthOption = monthOptions.find(m => m.value === month)
  return monthOption?.title || month
}

const getStatusColor = (status) => {
  const colors = {
    draft: 'orange',
    approved: 'success',
    paid: 'primary'
  }
  return colors[status] || 'grey'
}

const getStatusText = (status) => {
  const texts = {
    draft: 'Draft',
    approved: 'Disetujui',
    paid: 'Dibayar'
  }
  return texts[status] || status
}

const getInitials = (name) => {
  if (!name) return '??'
  const names = name.split(' ')
  return names.length > 1
    ? names[0][0] + names[1][0]
    : names[0][0] + names[0][1]
}

const loadData = async () => {
  await Promise.all([
    payrollStore.fetchPayrolls(filters.value),
    payrollStore.fetchSummary(filters.value.month, filters.value.year)
  ])
}

const openGenerateDialog = async () => {
  loadingEmployees.value = true
  await employeeStore.fetchEmployees()
  loadingEmployees.value = false
  generateDialog.value = true
}

const generatePayroll = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  try {
    const result = await payrollStore.generatePayroll(generateForm.value)
    snackbarText.value = result.message || 'Payroll berhasil digenerate'
    snackbarColor.value = 'success'
    generateDialog.value = false
    await loadData()
  } catch (error) {
    snackbarText.value = error.response?.data?.message || 'Terjadi kesalahan'
    snackbarColor.value = 'error'
  } finally {
    snackbar.value = true
  }
}

const viewDetail = async (item) => {
  await payrollStore.fetchPayrollDetail(item.id)
  detailDialog.value = true
}

const approvePayroll = async (item) => {
  try {
    await payrollStore.approvePayroll(item.id)
    snackbarText.value = 'Payroll berhasil disetujui'
    snackbarColor.value = 'success'
    await loadData()
  } catch (error) {
    snackbarText.value = error.response?.data?.message || 'Terjadi kesalahan'
    snackbarColor.value = 'error'
  } finally {
    snackbar.value = true
  }
}

const markAsPaid = async (item) => {
  try {
    const paymentDate = new Date().toISOString().split('T')[0]
    await payrollStore.markAsPaid(item.id, paymentDate)
    snackbarText.value = 'Payroll berhasil ditandai sebagai dibayar'
    snackbarColor.value = 'success'
    await loadData()
  } catch (error) {
    snackbarText.value = error.response?.data?.message || 'Terjadi kesalahan'
    snackbarColor.value = 'error'
  } finally {
    snackbar.value = true
  }
}

onMounted(() => {
  loadData()
})
</script>

<style scoped>
.text-gradient {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.glass-card {
  background: rgba(255, 255, 255, 0.95);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.stat-card {
  border-left: 4px solid;
  transition: transform 0.2s;
}

.stat-card:hover {
  transform: translateY(-4px);
}

.draft-card {
  border-left-color: #FB8C00;
}

.approved-card {
  border-left-color: #4CAF50;
}

.paid-card {
  border-left-color: #5E35B1;
}

.total-card {
  border-left-color: #3949AB;
}
</style>
