<template>
  <v-container fluid class="pa-6">
    <!-- Header -->
    <div class="d-flex align-center mb-6">
      <div>
        <h1 class="text-h4 font-weight-bold text-gradient mb-2">
          <v-icon icon="mdi-file-document-multiple" size="32" class="mr-2"></v-icon>
          Slip Gaji Saya
        </h1>
        <p class="text-body-2 text-grey">Lihat dan download slip gaji Anda</p>
      </div>
      <v-spacer></v-spacer>
      <v-select
        v-model="selectedYear"
        :items="yearOptions"
        label="Tahun"
        density="compact"
        style="max-width: 150px"
        @update:model-value="loadPayslips"
      ></v-select>
    </div>

    <!-- Loading State -->
    <v-row v-if="loading">
      <v-col
        v-for="i in 6"
        :key="i"
        cols="12"
        md="6"
      >
        <v-skeleton-loader type="card"></v-skeleton-loader>
      </v-col>
    </v-row>

    <!-- Payslips Grid -->
    <v-row v-else-if="payslips.length > 0">
      <v-col
        v-for="payslip in payslips"
        :key="payslip.id"
        cols="12"
        md="6"
        lg="4"
      >
        <v-card
          class="payslip-card"
          elevation="2"
          :class="{ 'paid-card': payslip.status === 'paid' }"
          @click="viewPayslip(payslip)"
        >
          <v-card-title class="d-flex align-center">
            <v-icon
              :icon="getMonthIcon(payslip.period_month)"
              size="24"
              class="mr-2"
              :color="getMonthColor(payslip.period_month)"
            ></v-icon>
            <div>
              <div class="text-subtitle-1 font-weight-bold">
                {{ getMonthName(payslip.period_month) }} {{ payslip.period_year }}
              </div>
              <div class="text-caption text-grey">
                {{ payslip.employee_name }}
              </div>
            </div>
            <v-spacer></v-spacer>
            <v-chip
              :color="getStatusColor(payslip.status)"
              size="small"
              label
            >
              {{ getStatusText(payslip.status) }}
            </v-chip>
          </v-card-title>

          <v-divider></v-divider>

          <v-card-text>
            <v-list density="compact">
              <v-list-item>
                <v-list-item-title class="text-caption text-grey">Gaji Tetap</v-list-item-title>
                <template #append>
                  <span class="text-body-2">{{ formatCurrency(payslip.basic_salary_actual || payslip.basic_salary || 0) }}</span>
                </template>
              </v-list-item>

              <v-list-item v-if="(payslip.daily_salary_actual || payslip.daily_salary) && (payslip.daily_salary_actual || payslip.daily_salary) > 0">
                <v-list-item-title class="text-caption text-grey">Gaji Harian</v-list-item-title>
                <template #append>
                  <span class="text-body-2">{{ formatCurrency(payslip.daily_salary_actual || payslip.daily_salary) }}</span>
                </template>
              </v-list-item>

              <v-list-item>
                <v-list-item-title class="text-caption text-grey">Tunjangan</v-list-item-title>
                <template #append>
                  <span class="text-body-2 text-success">+{{ formatCurrency(payslip.total_allowances) }}</span>
                </template>
              </v-list-item>

              <v-list-item>
                <v-list-item-title class="text-caption text-grey">Potongan</v-list-item-title>
                <template #append>
                  <span class="text-body-2 text-error">-{{ formatCurrency(payslip.total_deductions) }}</span>
                </template>
              </v-list-item>

              <v-divider class="my-2"></v-divider>

              <v-list-item class="bg-grey-lighten-5 rounded">
                <v-list-item-title class="text-body-2 font-weight-bold">Gaji Bersih</v-list-item-title>
                <template #append>
                  <span class="text-h6 font-weight-bold text-primary">
                    {{ formatCurrency(payslip.net_salary) }}
                  </span>
                </template>
              </v-list-item>
            </v-list>

            <!-- Attendance Summary -->
            <v-row class="mt-3" dense>
              <v-col cols="4" class="text-center">
                <div class="text-caption text-grey">Hadir</div>
                <div class="text-subtitle-2 font-weight-bold">{{ payslip.attendance_days }}</div>
              </v-col>
              <v-col cols="4" class="text-center">
                <div class="text-caption text-grey">Terlambat</div>
                <div class="text-subtitle-2 font-weight-bold text-warning">{{ payslip.late_days }}</div>
              </v-col>
              <v-col cols="4" class="text-center">
                <div class="text-caption text-grey">Absen</div>
                <div class="text-subtitle-2 font-weight-bold text-error">{{ payslip.absent_days }}</div>
              </v-col>
            </v-row>
          </v-card-text>

          <v-card-actions>
            <v-btn
              variant="text"
              prepend-icon="mdi-eye"
              @click.stop="viewPayslip(payslip)"
            >
              Detail
            </v-btn>
            <v-spacer></v-spacer>
            <v-btn
              variant="text"
              icon="mdi-download"
              @click.stop="downloadPayslip(payslip)"
            ></v-btn>
          </v-card-actions>
        </v-card>
      </v-col>
    </v-row>

    <!-- Empty State -->
    <v-card v-else elevation="0" class="text-center pa-8">
      <v-icon icon="mdi-file-document-outline" size="80" color="grey-lighten-1"></v-icon>
      <div class="text-h6 text-grey mt-4">Belum Ada Slip Gaji</div>
      <div class="text-body-2 text-grey">Slip gaji akan muncul setelah payroll diproses</div>
    </v-card>

    <!-- Detail Dialog -->
    <v-dialog v-model="detailDialog" max-width="700">
      <v-card v-if="selectedPayslip">
        <!-- Header -->
        <v-card-title class="bg-gradient pa-4">
          <div class="text-center w-100 text-white">
            <v-icon icon="mdi-file-document" size="48" class="mb-2"></v-icon>
            <div class="text-h5 font-weight-bold">SLIP GAJI</div>
            <div class="text-subtitle-1">
              {{ getMonthName(selectedPayslip.period_month) }} {{ selectedPayslip.period_year }}
            </div>
          </div>
        </v-card-title>

        <v-card-text class="pa-6">
          <!-- Employee Info -->
          <v-row class="mb-4">
            <v-col cols="12">
              <div class="text-caption text-grey">Nama Karyawan</div>
              <div class="text-h6 font-weight-bold">{{ selectedPayslip.employee_name }}</div>
            </v-col>
            <v-col cols="6">
              <div class="text-caption text-grey">Jabatan</div>
              <div class="text-body-1">{{ selectedPayslip.position_name }}</div>
            </v-col>
            <v-col cols="6">
              <div class="text-caption text-grey">Departemen</div>
              <div class="text-body-1">{{ selectedPayslip.department_name }}</div>
            </v-col>
          </v-row>

          <v-divider class="my-4"></v-divider>

          <!-- Salary Breakdown -->
          <div class="mb-4">
            <div class="text-h6 font-weight-bold mb-3">Rincian Gaji</div>

            <v-table density="compact">
              <tbody>
                <tr>
                  <td class="font-weight-medium">Gaji Tetap (Fixed)</td>
                  <td class="text-right font-weight-bold text-success">{{ formatCurrency(selectedPayslip.basic_salary_actual || selectedPayslip.basic_salary || 0) }}</td>
                </tr>
                <tr v-if="(selectedPayslip.daily_salary_actual || selectedPayslip.daily_salary) && (selectedPayslip.daily_salary_actual || selectedPayslip.daily_salary) > 0">
                  <td class="font-weight-medium">
                    Gaji Harian (Daily)
                    <span class="text-caption text-grey">*terpotong absensi</span>
                  </td>
                  <td class="text-right font-weight-bold text-success">{{ formatCurrency(selectedPayslip.daily_salary_actual || selectedPayslip.daily_salary) }}</td>
                </tr>

                <tr class="bg-grey-lighten-4">
                  <td colspan="2" class="font-weight-bold text-success">TUNJANGAN</td>
                </tr>
                <tr
                  v-for="detail in allowanceDetails"
                  :key="detail.id"
                >
                  <td class="pl-6">{{ detail.component_name }}</td>
                  <td class="text-right text-success">+{{ formatCurrency(detail.amount) }}</td>
                </tr>

                <tr class="bg-grey-lighten-4">
                  <td colspan="2" class="font-weight-bold text-error">POTONGAN</td>
                </tr>
                <tr
                  v-for="detail in deductionDetails"
                  :key="detail.id"
                >
                  <td class="pl-6">{{ detail.component_name }}</td>
                  <td class="text-right text-error">-{{ formatCurrency(detail.amount) }}</td>
                </tr>

                <tr class="bg-primary text-white font-weight-bold">
                  <td class="text-h6 py-3">TOTAL GAJI BERSIH</td>
                  <td class="text-right text-h6 py-3">{{ formatCurrency(selectedPayslip.net_salary) }}</td>
                </tr>
              </tbody>
            </v-table>
          </div>

          <v-divider class="my-4"></v-divider>

          <!-- Attendance Info -->
          <div>
            <div class="text-h6 font-weight-bold mb-3">Informasi Kehadiran</div>
            <v-row>
              <v-col cols="3" class="text-center">
                <v-card variant="tonal" color="grey">
                  <v-card-text>
                    <v-icon icon="mdi-calendar" size="32" class="mb-2"></v-icon>
                    <div class="text-h5 font-weight-bold">{{ selectedPayslip.working_days || 0 }}</div>
                    <div class="text-caption">Hari Kerja</div>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="3" class="text-center">
                <v-card variant="tonal" color="success">
                  <v-card-text>
                    <v-icon icon="mdi-check-circle" size="32" class="mb-2"></v-icon>
                    <div class="text-h5 font-weight-bold">{{ selectedPayslip.attendance_days || 0 }}</div>
                    <div class="text-caption">Hari Hadir</div>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="3" class="text-center">
                <v-card variant="tonal" color="info">
                  <v-card-text>
                    <v-icon icon="mdi-beach" size="32" class="mb-2"></v-icon>
                    <div class="text-h5 font-weight-bold">{{ selectedPayslip.leave_days || 0 }}</div>
                    <div class="text-caption">Cuti</div>
                  </v-card-text>
                </v-card>
              </v-col>
              <v-col cols="3" class="text-center">
                <v-card variant="tonal" color="error">
                  <v-card-text>
                    <v-icon icon="mdi-close-circle" size="32" class="mb-2"></v-icon>
                    <div class="text-h5 font-weight-bold">{{ selectedPayslip.absent_days || 0 }}</div>
                    <div class="text-caption">Tidak Hadir</div>
                  </v-card-text>
                </v-card>
              </v-col>
            </v-row>
          </div>

          <!-- Payment Info -->
          <v-alert
            v-if="selectedPayslip.payment_date"
            type="success"
            variant="tonal"
            class="mt-4"
          >
            <div class="d-flex align-center">
              <v-icon icon="mdi-check-circle" class="mr-2"></v-icon>
              <div>
                <div class="font-weight-bold">Gaji Sudah Dibayarkan</div>
                <div class="text-caption">Tanggal: {{ formatDate(selectedPayslip.payment_date) }}</div>
              </div>
            </div>
          </v-alert>
        </v-card-text>

        <v-card-actions>
          <v-btn
            variant="text"
            prepend-icon="mdi-download"
            @click="downloadPayslip(selectedPayslip)"
          >
            Download PDF
          </v-btn>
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

const payrollStore = usePayrollStore()

const selectedYear = ref(new Date().getFullYear())
const detailDialog = ref(false)
const selectedPayslip = ref(null)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const loading = computed(() => payrollStore.loading)
const payslips = computed(() => payrollStore.myPayslips || [])

const allowanceDetails = computed(() => {
  if (!selectedPayslip.value?.details) return []
  return selectedPayslip.value.details.filter(d => d.component_type === 'allowance')
})

const deductionDetails = computed(() => {
  if (!selectedPayslip.value?.details) return []
  return selectedPayslip.value.details.filter(d => d.component_type === 'deduction')
})

const yearOptions = computed(() => {
  const years = []
  const currentYear = new Date().getFullYear()
  for (let i = currentYear - 3; i <= currentYear; i++) {
    years.push({ title: i.toString(), value: i })
  }
  return years
})

const monthOptions = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
]

const formatCurrency = (value) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(value)
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
}

const getMonthName = (month) => {
  return monthOptions[month - 1] || month
}

const getMonthIcon = (month) => {
  // Return calendar icon with number
  return 'mdi-calendar-month'
}

const getMonthColor = (month) => {
  const colors = ['primary', 'success', 'info', 'warning', 'error', 'purple', 'indigo', 'teal', 'cyan', 'pink', 'deep-orange', 'deep-purple']
  return colors[(month - 1) % colors.length]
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

const loadPayslips = async () => {
  await payrollStore.fetchMyPayslips(selectedYear.value)
}

const viewPayslip = async (payslip) => {
  await payrollStore.fetchPayrollDetail(payslip.id)
  selectedPayslip.value = payrollStore.currentPayroll
  detailDialog.value = true
}

const downloadPayslip = (payslip) => {
  snackbarText.value = 'Fitur download PDF akan segera hadir'
  snackbarColor.value = 'info'
  snackbar.value = true
  // TODO: Implement PDF download
}

onMounted(() => {
  loadPayslips()
})
</script>

<style scoped>
.text-gradient {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.bg-gradient {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.payslip-card {
  cursor: pointer;
  transition: all 0.3s;
  border-left: 4px solid transparent;
}

.payslip-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.payslip-card.paid-card {
  border-left-color: #5E35B1;
}
</style>
