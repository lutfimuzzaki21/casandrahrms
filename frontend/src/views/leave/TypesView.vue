<template>
  <v-container fluid>
    <!-- Header -->
    <v-row>
      <v-col cols="12">
        <div class="d-flex justify-space-between align-center mb-4">
          <div>
            <h2 class="text-h4 font-weight-bold">Master Jenis Cuti</h2>
            <p class="text-grey">Kelola jenis-jenis cuti yang tersedia</p>
          </div>
          <v-btn
            color="primary"
            size="large"
            prepend-icon="mdi-plus"
            @click="openCreateDialog"
          >
            Tambah Jenis Cuti
          </v-btn>
        </div>
      </v-col>
    </v-row>

    <!-- Leave Types Table -->
    <v-card elevation="0">
      <v-card-text>
        <v-data-table
          :headers="headers"
          :items="leaveTypes"
          :loading="loading"
          :items-per-page="10"
          class="elevation-0"
        >
          <template #item.color="{ item }">
            <div class="d-flex align-center">
              <v-chip :color="item.color" size="small" class="mr-2" />
              <span class="text-caption">{{ item.color }}</span>
            </div>
          </template>
          
          <template #item.max_days="{ item }">
            <v-chip size="small" variant="outlined">
              {{ item.max_days || 'Unlimited' }}
            </v-chip>
          </template>
          
          <template #item.is_paid="{ item }">
            <v-chip :color="item.is_paid ? 'success' : 'error'" size="small">
              {{ item.is_paid ? 'Berbayar' : 'Tidak Berbayar' }}
            </v-chip>
          </template>
          
          <template #item.is_active="{ item }">
            <v-chip :color="item.status === 'active' ? 'success' : 'grey'" size="small">
              {{ item.status === 'active' ? 'Aktif' : 'Nonaktif' }}
            </v-chip>
          </template>
          
          <template #item.actions="{ item }">
            <v-btn
              icon="mdi-pencil"
              size="small"
              variant="text"
              @click="openEditDialog(item)"
            />
            <v-btn
              icon="mdi-delete"
              size="small"
              variant="text"
              color="error"
              @click="confirmDelete(item)"
            />
          </template>
        </v-data-table>
      </v-card-text>
    </v-card>

    <!-- Create/Edit Dialog -->
    <v-dialog v-model="formDialog" max-width="600">
      <v-card>
        <v-card-title class="bg-primary">
          <v-icon class="mr-2">{{ isEditing ? 'mdi-pencil' : 'mdi-plus' }}</v-icon>
          {{ isEditing ? 'Edit Jenis Cuti' : 'Tambah Jenis Cuti' }}
        </v-card-title>
        
        <v-card-text class="pt-4">
          <v-form ref="formRef" @submit.prevent="submitForm">
            <v-text-field
              v-model="form.name"
              label="Nama Jenis Cuti *"
              variant="outlined"
              :rules="[v => !!v || 'Nama wajib diisi']"
              required
            />
            
            <v-text-field
              v-model="form.code"
              label="Kode *"
              variant="outlined"
              hint="Contoh: ANNUAL, SICK, PERMISSION"
              persistent-hint
              :rules="[
                v => !!v || 'Kode wajib diisi',
                v => /^[A-Z_]+$/.test(v) || 'Kode harus huruf kapital dan underscore'
              ]"
              required
            />
            
            <v-row>
              <v-col cols="6">
                <v-text-field
                  v-model.number="form.max_days"
                  label="Maksimal Hari"
                  type="number"
                  variant="outlined"
                  hint="Kosongkan untuk unlimited"
                  persistent-hint
                  min="0"
                />
              </v-col>
              <v-col cols="6">
                <div class="mb-2">
                  <label class="text-body-2 text-grey">Warna Badge</label>
                </div>
                <input
                  v-model="form.color"
                  type="color"
                  class="color-picker"
                />
                <v-chip :color="form.color" size="small" class="ml-2">
                  Preview
                </v-chip>
              </v-col>
            </v-row>
            
            <v-textarea
              v-model="form.description"
              label="Deskripsi"
              variant="outlined"
              rows="3"
            />
            
            <v-switch
              v-model="form.is_paid"
              label="Cuti Berbayar"
              color="primary"
              hide-details
              class="mb-2"
            />
            
            <v-switch
              v-model="form.requires_approval"
              label="Memerlukan Persetujuan"
              color="primary"
              hide-details
              class="mb-2"
            />
            
            <v-switch
              v-model="form.is_active"
              label="Aktif"
              color="primary"
              hide-details
            />
          </v-form>
        </v-card-text>
        
        <v-card-actions>
          <v-spacer />
          <v-btn @click="formDialog = false">Batal</v-btn>
          <v-btn color="primary" :loading="loading" @click="submitForm">
            {{ isEditing ? 'Simpan' : 'Tambah' }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Delete Confirmation Dialog -->
    <v-dialog v-model="deleteDialog" max-width="400">
      <v-card>
        <v-card-title class="bg-error">
          <v-icon class="mr-2">mdi-alert</v-icon>
          Konfirmasi Hapus
        </v-card-title>
        
        <v-card-text class="pt-4">
          Apakah Anda yakin ingin menghapus jenis cuti <strong>{{ selectedType?.name }}</strong>?
        </v-card-text>
        
        <v-card-actions>
          <v-spacer />
          <v-btn @click="deleteDialog = false">Batal</v-btn>
          <v-btn color="error" :loading="loading" @click="deleteType">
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
import { ref, onMounted } from 'vue'
import { useLeaveStore } from '@/stores/leave'
import { storeToRefs } from 'pinia'

const leaveStore = useLeaveStore()
const { leaveTypes, loading } = storeToRefs(leaveStore)

// Table
const headers = [
  { title: 'Nama', key: 'name', sortable: true },
  { title: 'Kode', key: 'code', sortable: true },
  { title: 'Warna', key: 'color', sortable: false },
  { title: 'Maks Hari', key: 'max_days', align: 'center', sortable: true },
  { title: 'Berbayar', key: 'is_paid', sortable: true },
  { title: 'Status', key: 'is_active', sortable: true },
  { title: 'Aksi', key: 'actions', align: 'center', sortable: false }
]

// Dialogs
const formDialog = ref(false)
const deleteDialog = ref(false)
const isEditing = ref(false)
const selectedType = ref(null)

// Form
const form = ref({
  name: '',
  code: '',
  description: '',
  max_days: null,
  color: '#4CAF50',
  is_paid: true,
  requires_approval: true,
  is_active: true
})

const formRef = ref(null)

// Snackbar
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

// Methods
const openCreateDialog = () => {
  isEditing.value = false
  form.value = {
    name: '',
    code: '',
    description: '',
    max_days: null,
    color: '#4CAF50',
    is_paid: true,
    requires_approval: true,
    is_active: true
  }
  formDialog.value = true
}

const openEditDialog = (type) => {
  isEditing.value = true
  selectedType.value = type
  form.value = {
    name: type.name,
    code: type.code,
    description: type.description,
    max_days: type.max_days,
    color: type.color,
    is_paid: type.is_paid === 1,
    requires_approval: type.requires_approval === 1,
    is_active: type.status === 'active'
  }
  formDialog.value = true
}

const submitForm = async () => {
  const { valid } = await formRef.value.validate()
  if (!valid) return
  
  try {
    if (isEditing.value) {
      await leaveStore.updateLeaveType(selectedType.value.id, form.value)
      showSnackbar('Jenis cuti berhasil diupdate')
    } else {
      await leaveStore.createLeaveType(form.value)
      showSnackbar('Jenis cuti berhasil ditambahkan')
    }
    formDialog.value = false
  } catch (error) {
    showSnackbar(error.response?.data?.message || 'Terjadi kesalahan', 'error')
  }
}

const confirmDelete = (type) => {
  selectedType.value = type
  deleteDialog.value = true
}

const deleteType = async () => {
  try {
    await leaveStore.deleteLeaveType(selectedType.value.id)
    showSnackbar('Jenis cuti berhasil dihapus')
    deleteDialog.value = false
  } catch (error) {
    showSnackbar(error.response?.data?.message || 'Terjadi kesalahan', 'error')
  }
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

// Lifecycle
onMounted(async () => {
  await leaveStore.fetchLeaveTypes()
})
</script>

<style scoped>
.color-picker {
  width: 60px;
  height: 40px;
  border: 2px solid #e0e0e0;
  border-radius: 8px;
  cursor: pointer;
  vertical-align: middle;
}

.color-picker:hover {
  border-color: #1976d2;
}
</style>
