<template>
  <v-container fluid>
    <v-card>
      <v-card-title class="d-flex align-center">
        <v-icon class="mr-2">mdi-cash-multiple</v-icon>
        <span>Manajemen Casbon & Pinjaman</span>
        <v-spacer></v-spacer>
        <v-btn color="primary" @click="openAddDialog" v-if="canManage">
          <v-icon left>mdi-plus</v-icon>
          Ajukan Casbon/Pinjaman
        </v-btn>
      </v-card-title>

      <v-card-text>
        <!-- Filters -->
        <v-row>
          <v-col cols="12" md="3">
            <v-select
              v-model="filters.status"
              :items="statusOptions"
              item-title="title"
              item-value="value"
              label="Status"
              variant="outlined"
              density="compact"
              rounded="lg"
              clearable
              hide-details
              @update:model-value="loadLoans"
            ></v-select>
          </v-col>
          <v-col cols="12" md="3">
            <v-select
              v-model="filters.loan_type"
              :items="typeOptions"
              item-title="title"
              item-value="value"
              label="Jenis"
              variant="outlined"
              density="compact"
              rounded="lg"
              clearable
              hide-details
              @update:model-value="loadLoans"
            ></v-select>
          </v-col>
        </v-row>

        <!-- Data Table -->
        <v-data-table
          :headers="headers"
          :items="loanStore.loans"
          :loading="loanStore.loading"
          class="elevation-1"
        >
          <template v-slot:item.loan_type="{ item }">
            <v-chip :color="getTypeColor(item.loan_type)" size="small">
              {{ item.loan_type }}
            </v-chip>
          </template>

          <template v-slot:item.amount="{ item }">
            {{ formatCurrency(item.amount) }}
          </template>

          <template v-slot:item.remaining_amount="{ item }">
            {{ formatCurrency(item.remaining_amount) }}
          </template>

          <template v-slot:item.installment_amount="{ item }">
            {{ formatCurrency(item.installment_amount) }}
          </template>

          <template v-slot:item.progress="{ item }">
            <div class="d-flex align-center">
              <v-progress-linear
                :model-value="((item.paid_installments / item.installment_months) * 100)"
                height="8"
                rounded
                color="success"
                class="mr-2"
              ></v-progress-linear>
              <span class="text-caption">{{ item.paid_installments }}/{{ item.installment_months }}</span>
            </div>
          </template>

          <template v-slot:item.status="{ item }">
            <v-chip :color="getStatusColor(item.status)" size="small">
              {{ getStatusText(item.status) }}
            </v-chip>
          </template>

          <template v-slot:item.actions="{ item }">
            <v-btn icon size="small" @click="viewDetail(item)" class="mr-1">
              <v-icon>mdi-eye</v-icon>
            </v-btn>
            <v-btn
              v-if="item.status === 'pending' && canManage"
              icon size="small"
              color="success"
              @click="approve(item.id)"
              class="mr-1"
            >
              <v-icon>mdi-check</v-icon>
            </v-btn>
            <v-btn
              v-if="item.status === 'pending' && canManage"
              icon size="small"
              color="error"
              @click="openRejectDialog(item)"
            >
              <v-icon>mdi-close</v-icon>
            </v-btn>
          </template>
        </v-data-table>
      </v-card-text>
    </v-card>

    <!-- Add/Edit Dialog -->
    <v-dialog v-model="addDialog" max-width="600">
      <v-card>
        <v-card-title>Ajukan Casbon/Pinjaman</v-card-title>
        <v-card-text>
          <v-form ref="loanForm">
            <v-select
              v-model="loanForm.loan_type"
              :items="typeOptions"
              item-title="title"
              item-value="value"
              label="Jenis"
              variant="outlined"
              density="compact"
              rounded="lg"
              :rules="[v => !!v || 'Jenis harus dipilih']"
            ></v-select>

            <v-text-field
              v-model.number="loanForm.amount"
              label="Jumlah"
              type="number"
              prefix="Rp"
              variant="outlined"
              density="compact"
              rounded="lg"
              :rules="[v => !!v || 'Jumlah harus diisi', v => v > 0 || 'Jumlah harus lebih dari 0']"
            ></v-text-field>

            <v-text-field
              v-model.number="loanForm.installment_months"
              label="Cicilan (Bulan)"
              type="number"
              variant="outlined"
              density="compact"
              rounded="lg"
              :rules="[v => !!v || 'Cicilan harus diisi', v => v > 0 || 'Minimal 1 bulan']"
            ></v-text-field>

            <v-textarea
              v-model="loanForm.reason"
              label="Alasan"
              rows="3"
              variant="outlined"
              rounded="lg"
            ></v-textarea>
          </v-form>
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn @click="addDialog = false">Batal</v-btn>
          <v-btn color="primary" @click="submitLoan">Simpan</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Detail Dialog -->
    <v-dialog v-model="detailDialog" max-width="800">
      <v-card v-if="loanStore.currentLoan">
        <v-card-title>Detail Casbon/Pinjaman</v-card-title>
        <v-card-text>
          <v-row>
            <v-col cols="6">
              <strong>Karyawan:</strong> {{ loanStore.currentLoan.employee_name }}
            </v-col>
            <v-col cols="6">
              <strong>Jenis:</strong> {{ loanStore.currentLoan.loan_type }}
            </v-col>
            <v-col cols="6">
              <strong>Jumlah:</strong> {{ formatCurrency(loanStore.currentLoan.amount) }}
            </v-col>
            <v-col cols="6">
              <strong>Sisa:</strong> {{ formatCurrency(loanStore.currentLoan.remaining_amount) }}
            </v-col>
            <v-col cols="6">
              <strong>Cicilan/Bulan:</strong> {{ formatCurrency(loanStore.currentLoan.installment_amount) }}
            </v-col>
            <v-col cols="6">
              <strong>Progress:</strong> {{ loanStore.currentLoan.paid_installments }}/{{ loanStore.currentLoan.installment_months }}
            </v-col>
          </v-row>

          <v-divider class="my-4"></v-divider>
          <h3 class="mb-2">Riwayat Pembayaran</h3>
          <v-data-table
            :headers="paymentHeaders"
            :items="loanStore.currentLoan.payments || []"
            density="compact"
          >
            <template v-slot:item.amount="{ item }">
              {{ formatCurrency(item.amount) }}
            </template>
          </v-data-table>
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn @click="detailDialog = false">Tutup</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useLoanStore } from '@/stores/loan'
import { useAuthStore } from '@/stores/auth'

const loanStore = useLoanStore()
const authStore = useAuthStore()

const addDialog = ref(false)
const detailDialog = ref(false)
const filters = ref({
  status: null,
  loan_type: null
})

const loanForm = ref({
  employee_id: null,
  loan_type: 'casbon',
  amount: null,
  installment_months: 1,
  reason: ''
})

const canManage = computed(() => ['owner', 'admin', 'manager'].includes(authStore.user?.role))

const statusOptions = [
  { title: 'Pending', value: 'pending' },
  { title: 'Approved', value: 'approved' },
  { title: 'Active', value: 'active' },
  { title: 'Completed', value: 'completed' },
  { title: 'Rejected', value: 'rejected' }
]

const typeOptions = [
  { title: 'Casbon', value: 'casbon' },
  { title: 'Pinjaman', value: 'pinjaman' },
  { title: 'Lainnya', value: 'other' }
]

const headers = [
  { title: 'Karyawan', key: 'employee_name' },
  { title: 'Jenis', key: 'loan_type' },
  { title: 'Jumlah', key: 'amount' },
  { title: 'Sisa', key: 'remaining_amount' },
  { title: 'Cicilan/Bulan', key: 'installment_amount' },
  { title: 'Progress', key: 'progress' },
  { title: 'Status', key: 'status' },
  { title: 'Aksi', key: 'actions', sortable: false }
]

const paymentHeaders = [
  { title: 'Tanggal', key: 'payment_date' },
  { title: 'Jumlah', key: 'amount' },
  { title: 'Metode', key: 'payment_method' }
]

onMounted(() => {
  loadLoans()
})

const loadLoans = async () => {
  if (canManage.value) {
    await loanStore.fetchLoans(filters.value)
  } else {
    await loanStore.fetchMyLoans()
  }
}

const openAddDialog = () => {
  // Get employee_id from current user
  const employee = authStore.user?.employee
  loanForm.value = {
    employee_id: employee?.id || null,
    loan_type: 'casbon',
    amount: null,
    installment_months: 1,
    reason: ''
  }
  addDialog.value = true
}

const submitLoan = async () => {
  try {
    await loanStore.createLoan(loanForm.value)
    addDialog.value = false
  } catch (error) {
    console.error(error)
  }
}

const viewDetail = async (loan) => {
  await loanStore.fetchLoanDetail(loan.id)
  detailDialog.value = true
}

const approve = async (id) => {
  if (confirm('Setujui casbon/pinjaman ini?')) {
    await loanStore.approveLoan(id)
  }
}

const formatCurrency = (value) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(value)
}

const getTypeColor = (type) => {
  const colors = {
    casbon: 'blue',
    pinjaman: 'orange',
    other: 'grey'
  }
  return colors[type] || 'grey'
}

const getStatusColor = (status) => {
  const colors = {
    pending: 'orange',
    approved: 'blue',
    active: 'success',
    completed: 'grey',
    rejected: 'error'
  }
  return colors[status] || 'grey'
}

const getStatusText = (status) => {
  const texts = {
    pending: 'Pending',
    approved: 'Disetujui',
    active: 'Aktif',
    completed: 'Selesai',
    rejected: 'Ditolak'
  }
  return texts[status] || status
}
</script>
