<template>
  <v-container fluid>
    <v-row>
      <v-col cols="12">
        <v-card elevation="2">
          <v-card-title class="d-flex align-center pa-4">
            <v-icon icon="mdi-briefcase" class="mr-2" color="primary"></v-icon>
            <span class="text-h5">Manajemen Jabatan</span>
            <v-spacer></v-spacer>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="openDialog()">
              Tambah Jabatan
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
                  label="Cari jabatan..."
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
              :items="positions"
              :search="search"
              :loading="loading"
              class="elevation-1"
            >
              <template v-slot:item.level="{ item }">
                <v-chip
                  :color="getLevelColor(item.level)"
                  size="small"
                  variant="flat"
                >
                  {{ item.level }}
                </v-chip>
              </template>

              <template v-slot:item.status="{ item }">
                <v-chip
                  :color="item.status === 'active' ? 'success' : 'error'"
                  size="small"
                  variant="flat"
                >
                  {{ item.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </v-chip>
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
            {{ editedIndex === -1 ? 'Tambah' : 'Edit' }} Jabatan
          </span>
        </v-card-title>

        <v-card-text class="pt-6">
          <v-form ref="form">
            <v-row>
              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.name"
                  label="Nama Jabatan"
                  prepend-inner-icon="mdi-briefcase"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-text-field
                  v-model="editedItem.code"
                  label="Kode Jabatan"
                  prepend-inner-icon="mdi-identifier"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12" md="6">
                <v-select
                  v-model="editedItem.level"
                  :items="levelOptions"
                  label="Level"
                  prepend-inner-icon="mdi-chart-line"
                  variant="outlined"
                  :rules="[rules.required]"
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

              <v-col cols="12">
                <v-textarea
                  v-model="editedItem.description"
                  label="Deskripsi"
                  prepend-inner-icon="mdi-text"
                  variant="outlined"
                  rows="3"
                ></v-textarea>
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
          Apakah Anda yakin ingin menghapus jabatan "{{ itemToDelete?.name }}"?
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
const positions = ref([])
const itemToDelete = ref(null)

const headers = [
  { title: 'Kode', key: 'code', sortable: true },
  { title: 'Nama Jabatan', key: 'name', sortable: true },
  { title: 'Level', key: 'level', sortable: true },
  { title: 'Deskripsi', key: 'description', sortable: false },
  { title: 'Status', key: 'status', sortable: true },
  { title: 'Dibuat', key: 'created_at', sortable: true },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'center' }
]

const levelOptions = [
  { title: 'Director', value: 'Director' },
  { title: 'Manager', value: 'Manager' },
  { title: 'Supervisor', value: 'Supervisor' },
  { title: 'Senior Staff', value: 'Senior Staff' },
  { title: 'Staff', value: 'Staff' },
  { title: 'Junior Staff', value: 'Junior Staff' }
]

const statusOptions = [
  { title: 'Aktif', value: 'active' },
  { title: 'Nonaktif', value: 'inactive' }
]

const editedItem = ref({
  name: '',
  code: '',
  level: '',
  description: '',
  status: 'active'
})

const defaultItem = {
  name: '',
  code: '',
  level: '',
  description: '',
  status: 'active'
}

const rules = {
  required: value => !!value || 'Wajib diisi'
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

const loadPositions = async () => {
  loading.value = true
  try {
    const response = await api.get('/positions')
    positions.value = response.data.data || []
  } catch (error) {
    console.error('Error loading positions:', error)
    showSnackbar('Gagal memuat data jabatan', 'error')
  } finally {
    loading.value = false
  }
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
    editedIndex.value = positions.value.indexOf(item)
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
      await api.put(`/positions/${editedItem.value.id}`, editedItem.value)
      showSnackbar('Jabatan berhasil diupdate', 'success')
    } else {
      // Create
      await api.post('/positions', editedItem.value)
      showSnackbar('Jabatan berhasil ditambahkan', 'success')
    }
    closeDialog()
    loadPositions()
  } catch (error) {
    console.error('Error saving position:', error)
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
    await api.delete(`/positions/${itemToDelete.value.id}`)
    showSnackbar('Jabatan berhasil dihapus', 'success')
    deleteDialog.value = false
    loadPositions()
  } catch (error) {
    console.error('Error deleting position:', error)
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
  loadPositions()
})
</script>

<style scoped>
.v-data-table {
  border-radius: 8px;
}
</style>
