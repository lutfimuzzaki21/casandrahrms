<template>
  <v-container fluid>
    <v-row>
      <v-col cols="12">
        <v-card elevation="2">
          <v-card-title class="d-flex align-center pa-4">
            <v-icon icon="mdi-office-building" class="mr-2" color="primary"></v-icon>
            <span class="text-h5">Manajemen Departemen</span>
            <v-spacer></v-spacer>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="openDialog()">
              Tambah Departemen
            </v-btn>
          </v-card-title>

          <v-divider></v-divider>

          <v-card-text>
            <!-- Search -->
            <v-row class="mb-3">
              <v-col cols="12" md="4">
                <v-text-field
                  v-model="search"
                  prepend-inner-icon="mdi-magnify"
                  label="Cari departemen..."
                  variant="outlined"
                  density="compact"
                  hide-details
                  clearable
                ></v-text-field>
              </v-col>
            </v-row>

            <!-- Data Table -->
            <v-data-table
              :headers="headers"
              :items="departments"
              :search="search"
              :loading="loading"
              class="elevation-1"
            >
              <template v-slot:item.status="{ item }">
                <v-chip
                  :color="item.status === 'active' ? 'success' : 'error'"
                  size="small"
                  variant="flat"
                >
                  {{ item.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </v-chip>
              </template>

              <template v-slot:item.manager_id="{ item }">
                {{ item.manager_id ? getManagerName(item.manager_id) : '-' }}
              </template>

              <template v-slot:item.created_at="{ item }">
                {{ formatDate(item.created_at) }}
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
                  icon="mdi-delete"
                  size="small"
                  variant="text"
                  color="error"
                  @click="confirmDelete(item)"
                ></v-btn>
              </template>
            </v-data-table>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Add/Edit Dialog -->
    <v-dialog v-model="dialog" max-width="600px" persistent>
      <v-card>
        <v-card-title class="bg-primary">
          <span class="text-h5 text-white">
            {{ editedIndex === -1 ? 'Tambah' : 'Edit' }} Departemen
          </span>
        </v-card-title>

        <v-card-text class="pt-6">
          <v-form ref="form">
            <v-row>
              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.name"
                  label="Nama Departemen"
                  prepend-inner-icon="mdi-office-building"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.code"
                  label="Kode Departemen"
                  prepend-inner-icon="mdi-identifier"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12">
                <v-textarea
                  v-model="editedItem.description"
                  label="Deskripsi"
                  prepend-inner-icon="mdi-text"
                  variant="outlined"
                  rows="3"
                ></v-textarea>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="editedItem.manager_id"
                  :items="managers"
                  item-title="full_name"
                  item-value="id"
                  label="Manager"
                  prepend-inner-icon="mdi-account-tie"
                  variant="outlined"
                  clearable
                ></v-select>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="editedItem.status"
                  :items="statusOptions"
                  label="Status"
                  prepend-inner-icon="mdi-check-circle"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-select>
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

    <!-- Delete Confirmation Dialog -->
    <v-dialog v-model="deleteDialog" max-width="500px">
      <v-card>
        <v-card-title class="text-h5">Konfirmasi Hapus</v-card-title>
        <v-card-text>
          Apakah Anda yakin ingin menghapus departemen "{{ itemToDelete?.name }}"?
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn color="grey" variant="text" @click="deleteDialog = false">
            Batal
          </v-btn>
          <v-btn color="error" variant="flat" @click="deleteItem" :loading="deleting">
            Hapus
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
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const search = ref('')
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const dialog = ref(false)
const deleteDialog = ref(false)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const form = ref(null)
const editedIndex = ref(-1)
const departments = ref([])
const managers = ref([])
const itemToDelete = ref(null)

const headers = [
  { title: 'Kode', key: 'code', sortable: true },
  { title: 'Nama Departemen', key: 'name', sortable: true },
  { title: 'Deskripsi', key: 'description', sortable: false },
  { title: 'Manager', key: 'manager_id', sortable: false },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'Dibuat', key: 'created_at', sortable: true },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'center' }
]

const statusOptions = [
  { title: 'Aktif', value: 'active' },
  { title: 'Nonaktif', value: 'inactive' }
]

const editedItem = ref({
  name: '',
  code: '',
  description: '',
  manager_id: null,
  status: 'active'
})

const defaultItem = {
  name: '',
  code: '',
  description: '',
  manager_id: null,
  status: 'active'
}

const rules = {
  required: value => !!value || 'Wajib diisi'
}

const loadDepartments = async () => {
  loading.value = true
  try {
    const response = await api.get('/departments')
    departments.value = response.data.data || []
  } catch (error) {
    console.error('Error loading departments:', error)
    showSnackbar('Gagal memuat data departemen', 'error')
  } finally {
    loading.value = false
  }
}

const loadManagers = async () => {
  try {
    const response = await api.get('/users', {
      params: { role: 'manager' }
    })
    managers.value = response.data.data || []
  } catch (error) {
    console.error('Error loading managers:', error)
  }
}

const getManagerName = (managerId) => {
  const manager = managers.value.find(m => m.id === managerId)
  return manager ? manager.full_name : '-'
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

const openDialog = (item = null) => {
  if (item) {
    editedIndex.value = departments.value.indexOf(item)
    editedItem.value = { ...item }
  } else {
    editedIndex.value = -1
    editedItem.value = { ...defaultItem }
  }
  dialog.value = true
}

const closeDialog = () => {
  dialog.value = false
  setTimeout(() => {
    editedItem.value = { ...defaultItem }
    editedIndex.value = -1
    form.value?.reset()
  }, 300)
}

const save = async () => {
  const { valid } = await form.value.validate()
  if (!valid) return

  saving.value = true
  try {
    if (editedIndex.value > -1) {
      // Update
      await api.put(`/departments/${editedItem.value.id}`, editedItem.value)
      showSnackbar('Departemen berhasil diupdate', 'success')
    } else {
      // Create
      await api.post('/departments', editedItem.value)
      showSnackbar('Departemen berhasil ditambahkan', 'success')
    }
    closeDialog()
    loadDepartments()
  } catch (error) {
    console.error('Error saving department:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menyimpan data', 'error')
  } finally {
    saving.value = false
  }
}

const confirmDelete = (item) => {
  itemToDelete.value = item
  deleteDialog.value = true
}

const deleteItem = async () => {
  deleting.value = true
  try {
    await api.delete(`/departments/${itemToDelete.value.id}`)
    showSnackbar('Departemen berhasil dihapus', 'success')
    deleteDialog.value = false
    loadDepartments()
  } catch (error) {
    console.error('Error deleting department:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menghapus data', 'error')
  } finally {
    deleting.value = false
  }
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

onMounted(() => {
  loadDepartments()
  loadManagers()
})
</script>

<style scoped>
.v-data-table {
  border-radius: 8px;
}
</style>
