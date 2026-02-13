<template>
  <v-card elevation="0" class="content-card">
    <v-card-title class="text-h5 pa-6 pb-4">
      <v-icon class="mr-2" color="primary">mdi-account-multiple</v-icon>
      Manajemen Pengguna
      <v-spacer></v-spacer>
      <v-btn color="primary" prepend-icon="mdi-plus" @click="openAddDialog">
        Tambah User
      </v-btn>
    </v-card-title>
    <v-divider></v-divider>

    <!-- Users Table -->
    <v-data-table
      :headers="headers"
      :items="users"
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

      <template v-slot:item.role="{ item }">
        <v-chip :color="getRoleColor(item.role)" size="small" variant="flat">
          {{ getRoleText(item.role) }}
        </v-chip>
      </template>

      <template v-slot:item.status="{ item }">
        <v-chip :color="getStatusColor(item.status)" size="small" variant="flat">
          {{ getStatusText(item.status) }}
        </v-chip>
      </template>

      <template v-slot:item.actions="{ item }">
        <v-btn
          icon="mdi-pencil"
          size="small"
          variant="text"
          color="primary"
          @click="editUser(item)"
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

    <!-- Add/Edit User Dialog -->
    <v-dialog v-model="dialog" max-width="600px">
      <v-card>
        <v-card-title class="pa-6 bg-primary">
          <span class="text-h5 text-white">
            {{ editMode ? 'Edit User' : 'Tambah User' }}
          </span>
        </v-card-title>

        <v-card-text class="pa-6">
          <v-form ref="form">
            <v-row>
              <v-col cols="12">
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
                      @click="generateNIP"
                    ></v-btn>
                  </template>
                </v-text-field>
              </v-col>

              <v-col cols="12">
                <v-text-field
                  v-model="formData.full_name"
                  label="Nama Lengkap *"
                  prepend-inner-icon="mdi-account"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12">
                <v-text-field
                  v-model="formData.email"
                  label="Email *"
                  prepend-inner-icon="mdi-email"
                  variant="outlined"
                  type="email"
                  :rules="[rules.required, rules.email]"
                ></v-text-field>
              </v-col>

              <v-col cols="12">
                <v-text-field
                  v-model="formData.username"
                  label="Username *"
                  prepend-inner-icon="mdi-account-circle"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-text-field>
              </v-col>

              <v-col cols="12" v-if="!editMode">
                <v-text-field
                  v-model="formData.password"
                  label="Password *"
                  prepend-inner-icon="mdi-lock"
                  variant="outlined"
                  type="password"
                  :rules="[rules.required]"
                  hint="Password default: password123"
                ></v-text-field>
              </v-col>

              <v-col cols="12">
                <v-text-field
                  v-model="formData.phone"
                  label="Telepon"
                  prepend-inner-icon="mdi-phone"
                  variant="outlined"
                ></v-text-field>
              </v-col>

              <v-col cols="12">
                <v-select
                  v-model="formData.role"
                  :items="roleOptions"
                  label="Role *"
                  prepend-inner-icon="mdi-shield-account"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-select>
              </v-col>

              <v-col cols="12">
                <v-select
                  v-model="formData.status"
                  :items="statusOptions"
                  label="Status *"
                  prepend-inner-icon="mdi-account-check"
                  variant="outlined"
                  :rules="[rules.required]"
                ></v-select>
              </v-col>

              <v-col cols="12">
                <v-alert type="info" variant="tonal" density="compact">
                  <template v-slot:text>
                    <small>
                      User dapat melengkapi data employee mereka sendiri melalui halaman <strong>Profile</strong> setelah login.
                    </small>
                  </template>
                </v-alert>
              </v-col>
            </v-row>
          </v-form>
        </v-card-text>

        <v-card-actions class="pa-6 pt-0">
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="dialog = false">Batal</v-btn>
          <v-btn color="primary" :loading="saving" @click="saveUser">Simpan</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Delete Confirmation Dialog -->
    <v-dialog v-model="deleteDialog" max-width="400px">
      <v-card>
        <v-card-title class="text-h6 pa-6">Konfirmasi Hapus</v-card-title>
        <v-card-text class="pa-6 pt-0">
          Apakah Anda yakin ingin menghapus user <strong>{{ selectedUser?.full_name }}</strong>?
        </v-card-text>
        <v-card-actions class="pa-6 pt-0">
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="deleteDialog = false">Batal</v-btn>
          <v-btn color="error" @click="deleteUser">Hapus</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Snackbar -->
    <v-snackbar v-model="snackbar" :color="snackbarColor" timeout="3000">
      {{ snackbarText }}
    </v-snackbar>
  </v-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const loading = ref(false)
const saving = ref(false)
const dialog = ref(false)
const deleteDialog = ref(false)
const editMode = ref(false)
const users = ref([])
const selectedUser = ref(null)
const form = ref(null)

const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const headers = [
  { title: 'Avatar', key: 'avatar', sortable: false },
  { title: 'Nama', key: 'full_name' },
  { title: 'Email', key: 'email' },
  { title: 'Username', key: 'username' },
  { title: 'Role', key: 'role' },
  { title: 'Status', key: 'status' },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'center' }
]

const roleOptions = [
  { title: 'Owner', value: 'owner' },
  { title: 'Admin', value: 'admin' },
  { title: 'Manager', value: 'manager' },
  { title: 'Employee', value: 'employee' }
]

const statusOptions = [
  { title: 'Aktif', value: 'active' },
  { title: 'Tidak Aktif', value: 'inactive' },
  { title: 'Resign', value: 'resigned' }
]

const formData = ref({
  nip: '',
  email: '',
  username: '',
  password: 'password123',
  full_name: '',
  phone: '',
  role: 'employee',
  status: 'active'
})

const rules = {
  required: value => !!value || 'Wajib diisi',
  email: value => /.+@.+\..+/.test(value) || 'Email tidak valid'
}

const loadUsers = async () => {
  loading.value = true
  try {
    const response = await api.get('/users')
    users.value = response.data.data || []
  } catch (error) {
    console.error('Error loading users:', error)
    showSnackbar('Gagal memuat data users', 'error')
  } finally {
    loading.value = false
  }
}

const generateNIP = async () => {
  try {
    const response = await api.get('/users/generate-nip')
    formData.value.nip = response.data.data.nip
  } catch (error) {
    console.error('Error generating NIP:', error)
    // Fallback: generate locally
    const lastUser = users.value[users.value.length - 1]
    const lastNumber = lastUser ? parseInt(lastUser.nip.replace(/\D/g, '')) : 0
    formData.value.nip = 'EMP' + String(lastNumber + 1).padStart(3, '0')
  }
}

const openAddDialog = async () => {
  editMode.value = false
  formData.value = {
    nip: '',
    email: '',
    username: '',
    password: 'password123',
    full_name: '',
    phone: '',
    role: 'employee',
    status: 'active'
  }
  await generateNIP()
  dialog.value = true
}

const editUser = (user) => {
  editMode.value = true
  formData.value = { ...user }
  delete formData.value.password // Don't show password
  dialog.value = true
}

const saveUser = async () => {
  const { valid } = await form.value.validate()
  if (!valid) return

  saving.value = true
  try {
    if (editMode.value) {
      await api.put(`/users/${formData.value.id}`, formData.value)
      showSnackbar('User berhasil diupdate', 'success')
    } else {
      await api.post('/users', formData.value)
      showSnackbar('User berhasil ditambahkan', 'success')
    }
    
    dialog.value = false
    loadUsers()
  } catch (error) {
    console.error('Error saving user:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menyimpan data', 'error')
  } finally {
    saving.value = false
  }
}

const confirmDelete = (user) => {
  selectedUser.value = user
  deleteDialog.value = true
}

const deleteUser = async () => {
  try {
    await api.delete(`/users/${selectedUser.value.id}`)
    showSnackbar('User berhasil dihapus', 'success')
    deleteDialog.value = false
    loadUsers()
  } catch (error) {
    console.error('Error deleting user:', error)
    showSnackbar('Gagal menghapus user', 'error')
  }
}

const getRoleColor = (role) => {
  const colors = {
    owner: 'purple',
    admin: 'primary',
    manager: 'info',
    employee: 'success'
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

const getStatusColor = (status) => {
  const colors = {
    active: 'success',
    inactive: 'warning',
    resigned: 'error'
  }
  return colors[status] || 'grey'
}

const getStatusText = (status) => {
  const texts = {
    active: 'Aktif',
    inactive: 'Tidak Aktif',
    resigned: 'Resign'
  }
  return texts[status] || status
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

onMounted(() => {
  loadUsers()
})
</script>

<style scoped>
.content-card {
  border: 1px solid rgba(var(--v-theme-primary), 0.1);
  border-radius: 16px;
}
</style>
