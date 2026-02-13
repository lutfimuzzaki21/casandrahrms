<template>
  <v-container fluid class="pa-6">
    <!-- Header -->
    <div class="d-flex align-center mb-6">
      <div>
        <h1 class="text-h4 font-weight-bold text-gradient mb-2">
          <v-icon icon="mdi-cash-multiple" size="32" class="mr-2"></v-icon>
          Komponen Gaji
        </h1>
        <p class="text-body-2 text-grey">Kelola komponen tunjangan dan potongan gaji karyawan</p>
      </div>
      <v-spacer></v-spacer>
      <v-btn
        color="primary"
        prepend-icon="mdi-plus"
        @click="openDialog()"
        elevation="2"
      >
        Tambah Komponen
      </v-btn>
    </div>

    <!-- Filter Tabs -->
    <v-tabs v-model="activeTab" class="mb-4">
      <v-tab value="all">Semua</v-tab>
      <v-tab value="allowance">Tunjangan</v-tab>
      <v-tab value="deduction">Potongan</v-tab>
    </v-tabs>

    <!-- Table -->
    <v-card elevation="0" class="glass-card">
      <v-data-table
        :headers="headers"
        :items="filteredComponents"
        :loading="loading"
        elevation="0"
      >
        <template #item.type="{ item }">
          <v-chip
            :color="item.type === 'allowance' ? 'success' : 'error'"
            size="small"
            label
          >
            {{ item.type === 'allowance' ? 'Tunjangan' : 'Potongan' }}
          </v-chip>
        </template>

        <template #item.calculation_type="{ item }">
          <v-chip
            :color="getCalcTypeColor(item.calculation_type)"
            size="small"
            variant="tonal"
          >
            {{ getCalcTypeText(item.calculation_type) }}
          </v-chip>
        </template>

        <template #item.default_amount="{ item }">
          <span v-if="item.calculation_type === 'percentage'">
            {{ item.default_amount }}%
          </span>
          <span v-else>
            {{ formatCurrency(item.default_amount) }}
          </span>
        </template>

        <template #item.is_taxable="{ item }">
          <v-icon
            :icon="item.is_taxable ? 'mdi-check-circle' : 'mdi-close-circle'"
            :color="item.is_taxable ? 'success' : 'grey'"
          ></v-icon>
        </template>

        <template #item.is_fixed="{ item }">
          <v-icon
            :icon="item.is_fixed ? 'mdi-lock' : 'mdi-lock-open-variant'"
            :color="item.is_fixed ? 'primary' : 'grey'"
          ></v-icon>
        </template>

        <template #item.status="{ item }">
          <v-chip
            :color="item.status === 'active' ? 'success' : 'grey'"
            size="small"
          >
            {{ item.status === 'active' ? 'Aktif' : 'Nonaktif' }}
          </v-chip>
        </template>

        <template #item.actions="{ item }">
          <v-btn
            icon="mdi-pencil"
            size="small"
            variant="text"
            @click="openDialog(item)"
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

    <!-- Form Dialog -->
    <v-dialog v-model="dialog" max-width="600">
      <v-card>
        <v-card-title class="d-flex align-center">
          <v-icon icon="mdi-cash-multiple" class="mr-2"></v-icon>
          {{ editMode ? 'Edit Komponen' : 'Tambah Komponen' }}
        </v-card-title>
        
        <v-card-text>
          <v-form ref="formRef" @submit.prevent="saveComponent">
            <v-row>
              <v-col cols="12" md="6">
                <v-text-field
                  v-model="form.name"
                  label="Nama Komponen"
                  :rules="[v => !!v || 'Nama wajib diisi']"
                  required
                  prepend-inner-icon="mdi-text"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model="form.code"
                  label="Kode"
                  :rules="[v => !!v || 'Kode wajib diisi']"
                  required
                  prepend-inner-icon="mdi-code-tags"
                  hint="Contoh: TUNJANGAN_TRANSPORT"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="form.type"
                  :items="typeOptions"
                  label="Jenis"
                  :rules="[v => !!v || 'Jenis wajib dipilih']"
                  required
                  prepend-inner-icon="mdi-tag"
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="form.calculation_type"
                  :items="calcTypeOptions"
                  label="Tipe Kalkulasi"
                  :rules="[v => !!v || 'Tipe kalkulasi wajib dipilih']"
                  required
                  prepend-inner-icon="mdi-calculator"
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model.number="form.default_amount"
                  :label="form.calculation_type === 'percentage' ? 'Persentase (%)' : 'Jumlah (Rp)'"
                  type="number"
                  :rules="[v => v >= 0 || 'Nilai harus positif']"
                  required
                  prepend-inner-icon="mdi-currency-usd"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="form.status"
                  :items="statusOptions"
                  label="Status"
                  prepend-inner-icon="mdi-check-circle"
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-checkbox
                  v-model="form.is_taxable"
                  label="Kena Pajak"
                  color="primary"
                  hide-details
                ></v-checkbox>
              </v-col>

              <v-col cols="12" md="6">
                <v-checkbox
                  v-model="form.is_fixed"
                  label="Tetap (Tidak Bisa Diubah)"
                  color="primary"
                  hide-details
                ></v-checkbox>
              </v-col>

            </v-row>
          </v-form>
        </v-card-text>

        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="dialog = false">Batal</v-btn>
          <v-btn
            color="primary"
            :loading="loading"
            @click="saveComponent"
          >
            Simpan
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Delete Confirmation -->
    <v-dialog v-model="deleteDialog" max-width="400">
      <v-card>
        <v-card-title>Hapus Komponen?</v-card-title>
        <v-card-text>
          Apakah Anda yakin ingin menghapus komponen <strong>{{ itemToDelete?.name }}</strong>?
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="deleteDialog = false">Batal</v-btn>
          <v-btn
            color="error"
            :loading="loading"
            @click="deleteComponent"
          >
            Hapus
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
import { ref, computed, onMounted } from 'vue'
import { usePayrollStore } from '@/stores/payroll'

const payrollStore = usePayrollStore()

const activeTab = ref('all')
const dialog = ref(false)
const deleteDialog = ref(false)
const editMode = ref(false)
const formRef = ref(null)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')
const itemToDelete = ref(null)

const form = ref({
  name: '',
  code: '',
  type: 'allowance',
  calculation_type: 'fixed',
  default_amount: 0,
  is_taxable: false,
  is_fixed: false,
  status: 'active'
})

const headers = [
  { title: 'Nama', key: 'name', sortable: true },
  { title: 'Kode', key: 'code', sortable: true },
  { title: 'Jenis', key: 'type', sortable: true },
  { title: 'Tipe Kalkulasi', key: 'calculation_type', sortable: true },
  { title: 'Nilai Default', key: 'default_amount', sortable: true },
  { title: 'Kena Pajak', key: 'is_taxable', align: 'center' },
  { title: 'Tetap', key: 'is_fixed', align: 'center' },
  { title: 'Status', key: 'status', align: 'center' },
  { title: 'Aksi', key: 'actions', align: 'center', sortable: false }
]

const typeOptions = [
  { title: 'Tunjangan', value: 'allowance' },
  { title: 'Potongan', value: 'deduction' }
]

const calcTypeOptions = [
  { title: 'Fixed Amount', value: 'fixed' },
  { title: 'Persentase', value: 'percentage' },
  { title: 'Formula', value: 'formula' }
]

const statusOptions = [
  { title: 'Aktif', value: 'active' },
  { title: 'Nonaktif', value: 'inactive' }
]

const loading = computed(() => payrollStore.loading)

const filteredComponents = computed(() => {
  if (activeTab.value === 'all') {
    return payrollStore.components
  }
  return payrollStore.components.filter(c => c.type === activeTab.value)
})

const formatCurrency = (value) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(value)
}

const getCalcTypeText = (type) => {
  const map = {
    fixed: 'Fixed',
    percentage: 'Persentase',
    formula: 'Formula'
  }
  return map[type] || type
}

const getCalcTypeColor = (type) => {
  const map = {
    fixed: 'primary',
    percentage: 'warning',
    formula: 'info'
  }
  return map[type] || 'grey'
}

const openDialog = (item = null) => {
  if (item) {
    editMode.value = true
    form.value = { ...item }
  } else {
    editMode.value = false
    form.value = {
      name: '',
      code: '',
      type: 'allowance',
      calculation_type: 'fixed',
      default_amount: 0,
      is_taxable: false,
      is_fixed: false,
      status: 'active'
    }
  }
  dialog.value = true
}

const saveComponent = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return

  try {
    if (editMode.value) {
      await payrollStore.updateComponent(form.value.id, form.value)
      snackbarText.value = 'Komponen berhasil diupdate'
    } else {
      await payrollStore.createComponent(form.value)
      snackbarText.value = 'Komponen berhasil ditambahkan'
    }
    
    snackbarColor.value = 'success'
    dialog.value = false
  } catch (error) {
    snackbarText.value = error.response?.data?.message || 'Terjadi kesalahan'
    snackbarColor.value = 'error'
  } finally {
    snackbar.value = true
  }
}

const confirmDelete = (item) => {
  itemToDelete.value = item
  deleteDialog.value = true
}

const deleteComponent = async () => {
  try {
    await payrollStore.deleteComponent(itemToDelete.value.id)
    snackbarText.value = 'Komponen berhasil dihapus'
    snackbarColor.value = 'success'
    deleteDialog.value = false
  } catch (error) {
    snackbarText.value = error.response?.data?.message || 'Terjadi kesalahan'
    snackbarColor.value = 'error'
  } finally {
    snackbar.value = true
  }
}

onMounted(() => {
  payrollStore.fetchComponents()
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
</style>
