<template>
  <div class="profile-container">
    <!-- Page Header -->
    <v-card class="mb-6 header-card" elevation="0">
      <v-card-text class="pa-6">
        <div class="d-flex align-center">
          <v-avatar size="80" class="gradient-avatar mr-4">
            <v-img v-if="avatarUrl" :src="avatarUrl" :key="avatarUrl"></v-img>
            <span v-else class="text-h4">{{ userData.full_name?.charAt(0) }}</span>
          </v-avatar>
          <div>
            <h2 class="text-h4 font-weight-bold">{{ userData.full_name }}</h2>
            <p class="text-subtitle-1 text-medium-emphasis mb-0">
              {{ userData.nip }} • {{ getRoleText(userData.role) }}
            </p>
          </div>
        </div>
      </v-card-text>
    </v-card>

    <!-- Profile Content -->
    <v-row>
      <v-col cols="12" md="3">
        <v-card elevation="0" class="menu-card">
          <v-list nav class="pa-2">
            <v-list-item
              v-for="menu in profileMenu"
              :key="menu.value"
              :value="menu.value"
              :prepend-icon="menu.icon"
              :active="activeTab === menu.value"
              @click="activeTab = menu.value"
              class="menu-item mb-1"
              rounded="lg"
            >
              <v-list-item-title>{{ menu.title }}</v-list-item-title>
            </v-list-item>
          </v-list>
        </v-card>
      </v-col>

      <v-col cols="12" md="9">
        <!-- Account Info -->
        <v-card v-if="activeTab === 'account'" elevation="0" class="content-card">
          <v-card-title class="text-h5 pa-6 pb-4">
            <v-icon class="mr-2" color="primary">mdi-account</v-icon>
            Informasi Akun
          </v-card-title>
          <v-divider></v-divider>
          
          <v-card-text class="pa-6">
            <v-form ref="accountForm">
              <v-row>
                <v-col cols="12" class="text-center">
                  <v-avatar size="120" class="mb-4">
                    <v-img v-if="previewAvatar" :src="previewAvatar"></v-img>
                    <v-img v-else-if="avatarUrl" :src="avatarUrl" :key="avatarUrl"></v-img>
                    <v-icon v-else size="60">mdi-account</v-icon>
                  </v-avatar>
                  <div>
                    <v-btn
                      color="primary"
                      prepend-icon="mdi-upload"
                      @click="$refs.avatarInput.click()"
                      variant="tonal"
                      class="mr-2 mb-2"
                    >
                      Ubah Foto
                    </v-btn>
                    <v-btn
                      color="secondary"
                      prepend-icon="mdi-face-recognition"
                      @click="openFaceCamera"
                      variant="tonal"
                      class="mb-2"
                    >
                      Daftar Wajah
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
                    v-model="userData.nip"
                    label="NIP"
                    prepend-inner-icon="mdi-identifier"
                    variant="outlined"
                    disabled
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="userData.email"
                    label="Email"
                    prepend-inner-icon="mdi-email"
                    variant="outlined"
                    type="email"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="userData.full_name"
                    label="Nama Lengkap"
                    prepend-inner-icon="mdi-account"
                    variant="outlined"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="userData.phone"
                    label="Telepon"
                    prepend-inner-icon="mdi-phone"
                    variant="outlined"
                  ></v-text-field>
                </v-col>
              </v-row>
            </v-form>

            <v-divider class="my-6"></v-divider>

            <v-btn color="primary" :loading="saving" @click="saveAccount">
              <v-icon left>mdi-content-save</v-icon>
              Simpan Perubahan
            </v-btn>
          </v-card-text>
        </v-card>

        <!-- Employee Data -->
        <v-card v-if="activeTab === 'employee'" elevation="0" class="content-card">
          <v-card-title class="text-h5 pa-6 pb-4">
            <v-icon class="mr-2" color="primary">mdi-briefcase</v-icon>
            Data Kepegawaian
            <v-spacer></v-spacer>
            <v-chip v-if="!employeeData.id" color="warning" variant="flat">
              <v-icon left>mdi-alert</v-icon>
              Belum Dilengkapi
            </v-chip>
          </v-card-title>
          <v-divider></v-divider>
          
          <v-card-text class="pa-6">
            <v-alert v-if="!employeeData.id" type="info" variant="tonal" class="mb-6">
              <template v-slot:text>
                Lengkapi data kepegawaian Anda untuk mengakses semua fitur aplikasi seperti presensi, cuti, dan payroll.
              </template>
            </v-alert>

            <v-form ref="employeeForm">
              <v-row>
                <v-col cols="12" md="6">
                  <v-select
                    v-model="employeeData.department_id"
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
                    v-model="employeeData.position_id"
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
                    v-model="employeeData.location_id"
                    :items="locations"
                    item-title="name"
                    item-value="id"
                    label="Lokasi Kerja"
                    prepend-inner-icon="mdi-map-marker"
                    variant="outlined"
                  ></v-select>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="employeeData.nik"
                    label="NIK (KTP)"
                    prepend-inner-icon="mdi-card-account-details"
                    variant="outlined"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="employeeData.npwp"
                    label="NPWP"
                    prepend-inner-icon="mdi-file-document"
                    variant="outlined"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="employeeData.bpjs_kesehatan"
                    label="BPJS Kesehatan"
                    prepend-inner-icon="mdi-medical-bag"
                    variant="outlined"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="employeeData.bpjs_ketenagakerjaan"
                    label="BPJS Ketenagakerjaan"
                    prepend-inner-icon="mdi-badge-account"
                    variant="outlined"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="employeeData.birth_date"
                    label="Tanggal Lahir"
                    prepend-inner-icon="mdi-calendar"
                    variant="outlined"
                    type="date"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="employeeData.birth_place"
                    label="Tempat Lahir"
                    prepend-inner-icon="mdi-map-marker"
                    variant="outlined"
                  ></v-text-field>
                </v-col>

                <v-col cols="12" md="6">
                  <v-select
                    v-model="employeeData.gender"
                    :items="genderOptions"
                    label="Jenis Kelamin"
                    prepend-inner-icon="mdi-gender-male-female"
                    variant="outlined"
                  ></v-select>
                </v-col>

                <v-col cols="12">
                  <v-textarea
                    v-model="employeeData.address"
                    label="Alamat Lengkap"
                    prepend-inner-icon="mdi-home"
                    variant="outlined"
                    rows="3"
                  ></v-textarea>
                </v-col>
              </v-row>
            </v-form>

            <v-divider class="my-6"></v-divider>

            <v-btn color="primary" :loading="saving" @click="saveEmployee">
              <v-icon left>mdi-content-save</v-icon>
              {{ employeeData.id ? 'Update Data' : 'Simpan Data Kepegawaian' }}
            </v-btn>
          </v-card-text>
        </v-card>

        <!-- Change Password -->
        <v-card v-if="activeTab === 'password'" elevation="0" class="content-card">
          <v-card-title class="text-h5 pa-6 pb-4">
            <v-icon class="mr-2" color="primary">mdi-lock</v-icon>
            Ubah Password
          </v-card-title>
          <v-divider></v-divider>
          
          <v-card-text class="pa-6">
            <v-form ref="passwordForm">
              <v-row>
                <v-col cols="12">
                  <v-text-field
                    v-model="passwordData.old_password"
                    label="Password Lama"
                    prepend-inner-icon="mdi-lock-outline"
                    variant="outlined"
                    type="password"
                    :rules="[rules.required]"
                  ></v-text-field>
                </v-col>

                <v-col cols="12">
                  <v-text-field
                    v-model="passwordData.new_password"
                    label="Password Baru"
                    prepend-inner-icon="mdi-lock"
                    variant="outlined"
                    type="password"
                    :rules="[rules.required, rules.minLength]"
                  ></v-text-field>
                </v-col>

                <v-col cols="12">
                  <v-text-field
                    v-model="passwordData.confirm_password"
                    label="Konfirmasi Password Baru"
                    prepend-inner-icon="mdi-lock-check"
                    variant="outlined"
                    type="password"
                    :rules="[rules.required, rules.matchPassword]"
                  ></v-text-field>
                </v-col>
              </v-row>
            </v-form>

            <v-divider class="my-6"></v-divider>

            <v-btn color="primary" :loading="saving" @click="changePassword">
              <v-icon left>mdi-content-save</v-icon>
              Ubah Password
            </v-btn>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Snackbar -->
    <v-snackbar v-model="snackbar" :color="snackbarColor" timeout="3000">
      {{ snackbarText }}
    </v-snackbar>

    <!-- Face Registration Dialog -->
    <v-dialog v-model="faceDialog" max-width="600" persistent>
      <v-card>
        <v-card-title class="text-h5 pa-4">
          <v-icon class="mr-2" color="secondary">mdi-face-recognition</v-icon>
          Daftar Wajah
        </v-card-title>
        <v-divider></v-divider>

        <v-card-text class="pa-6">
          <div class="text-center">
            <video
              ref="faceVideo"
              width="500"
              height="375"
              autoplay
              playsinline
              style="border-radius: 8px; background: #000; max-width: 100%;"
            ></video>

            <v-alert
              v-if="faceMessage"
              :type="faceLoading ? 'info' : 'warning'"
              class="mt-4"
              variant="tonal"
            >
              {{ faceMessage }}
            </v-alert>

            <div class="mt-4 text-body-2 text-medium-emphasis">
              <p class="mb-2">
                <v-icon size="small" class="mr-1">mdi-information</v-icon>
                Posisikan wajah Anda di tengah kamera
              </p>
              <p class="mb-0">
                <v-icon size="small" class="mr-1">mdi-lightbulb-on</v-icon>
                Pastikan pencahayaan cukup dan wajah terlihat jelas
              </p>
            </div>
          </div>
        </v-card-text>

        <v-divider></v-divider>

        <v-card-actions class="pa-4">
          <v-spacer></v-spacer>
          <v-btn
            variant="text"
            @click="closeFaceCamera"
            :disabled="faceLoading"
          >
            Batal
          </v-btn>
          <v-btn
            color="secondary"
            variant="flat"
            @click="captureFace"
            :loading="faceLoading"
            :disabled="!faceVideo || faceLoading"
          >
            <v-icon left>mdi-camera</v-icon>
            Daftarkan Wajah
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import { getFileUrl } from '@/utils/api-config'
import { loadModels, registerFace as extractFaceDescriptor } from '@/utils/faceRecognition'
import { faceService } from '@/services/faceService'

const authStore = useAuthStore()
const activeTab = ref('account')
const saving = ref(false)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const accountForm = ref(null)
const employeeForm = ref(null)
const passwordForm = ref(null)
const avatarInput = ref(null)
const previewAvatar = ref(null)

// Face recognition
const faceDialog = ref(false)
const faceVideo = ref(null)
const faceStream = ref(null)
const faceLoading = ref(false)
const faceMessage = ref('')
const modelsLoaded = ref(false)

const userData = ref({
  nip: '',
  email: '',
  full_name: '',
  phone: '',
  role: '',
  avatar: null
})

const employeeData = ref({
  id: null,
  user_id: null,
  department_id: null,
  position_id: null,
  location_id: null,
  nik: '',
  npwp: '',
  bpjs_kesehatan: '',
  bpjs_ketenagakerjaan: '',
  birth_date: '',
  birth_place: '',
  gender: 'male',
  address: ''
})

const passwordData = ref({
  old_password: '',
  new_password: '',
  confirm_password: ''
})

const departments = ref([])
const positions = ref([])
const locations = ref([])

const profileMenu = [
  { title: 'Informasi Akun', icon: 'mdi-account', value: 'account' },
  { title: 'Data Kepegawaian', icon: 'mdi-briefcase', value: 'employee' },
  { title: 'Ubah Password', icon: 'mdi-lock', value: 'password' }
]

const genderOptions = [
  { title: 'Laki-laki', value: 'male' },
  { title: 'Perempuan', value: 'female' }
]

const rules = {
  required: value => !!value || 'Wajib diisi',
  minLength: value => (value && value.length >= 6) || 'Minimal 6 karakter',
  matchPassword: value => value === passwordData.value.new_password || 'Password tidak cocok'
}

// Helper to get avatar URL
const getAvatarUrl = (avatarPath) => {
  if (!avatarPath) return null
  // If already base64 data, return as is
  if (avatarPath.startsWith('data:image/')) {
    return avatarPath
  }
  // If file path, use getFileUrl
  return getFileUrl(avatarPath)
}

// Computed property for avatar URL (ensures reactivity)
const avatarUrl = computed(() => {
  return userData.value.avatar || null
})

const loadProfile = async () => {
  try {
    const response = await api.get('/auth/me')
    userData.value = response.data.data
    
    // Check if employee data exists
    const employeeResponse = await api.get(`/employees/user/${userData.value.id}`)
    if (employeeResponse.data.data) {
      employeeData.value = employeeResponse.data.data
    } else {
      employeeData.value.user_id = userData.value.id
    }
  } catch (error) {
    console.error('Error loading profile:', error)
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

const loadLocations = async () => {
  try {
    const response = await api.get('/attendance/locations')
    locations.value = response.data.data || []
  } catch (error) {
    console.error('Error loading locations:', error)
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
    previewAvatar.value = e.target.result
    userData.value.avatar = e.target.result
  }
  reader.readAsDataURL(file)
}

const saveAccount = async () => {
  const { valid } = await accountForm.value.validate()
  if (!valid) return

  saving.value = true
  try {
    // Keep avatar reference before save
    const avatarBeforeSave = userData.value.avatar
    
    await api.put(`/users/${userData.value.id}`, userData.value)
    
    // Refresh user data in auth store
    const response = await api.get('/auth/me')
    
    // Keep the avatar from before save (base64 or path)
    response.data.data.avatar = avatarBeforeSave
    
    authStore.setUser(response.data.data)
    userData.value = response.data.data
    
    showSnackbar('Informasi akun berhasil diupdate', 'success')
    previewAvatar.value = null
  } catch (error) {
    console.error('Error saving account:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menyimpan data', 'error')
  } finally {
    saving.value = false
  }
}

const saveEmployee = async () => {
  saving.value = true
  try {
    if (employeeData.value.id) {
      // Update existing employee data
      await api.put(`/employees/${employeeData.value.id}`, employeeData.value)
      showSnackbar('Data kepegawaian berhasil diupdate', 'success')
    } else {
      // Create new employee data
      await api.post('/employees', employeeData.value)
      showSnackbar('Data kepegawaian berhasil disimpan', 'success')
      loadProfile() // Reload to get employee ID
    }
  } catch (error) {
    console.error('Error saving employee:', error)
    showSnackbar(error.response?.data?.message || 'Gagal menyimpan data', 'error')
  } finally {
    saving.value = false
  }
}

const changePassword = async () => {
  const { valid } = await passwordForm.value.validate()
  if (!valid) return

  saving.value = true
  try {
    await api.post('/auth/change-password', {
      old_password: passwordData.value.old_password,
      new_password: passwordData.value.new_password
    })
    showSnackbar('Password berhasil diubah', 'success')
    passwordData.value = {
      old_password: '',
      new_password: '',
      confirm_password: ''
    }
    passwordForm.value.reset()
  } catch (error) {
    console.error('Error changing password:', error)
    showSnackbar(error.response?.data?.message || 'Gagal mengubah password', 'error')
  } finally {
    saving.value = false
  }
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

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

// Face Recognition Methods
const openFaceCamera = async () => {
  faceDialog.value = true
  faceMessage.value = 'Memuat models...'
  faceLoading.value = true

  try {
    // Load face-api.js models if not loaded
    if (!modelsLoaded.value) {
      try {
        await loadModels()
        modelsLoaded.value = true
      } catch (modelError) {
        console.error('Error loading face models:', modelError)
        faceMessage.value = 'Gagal memuat model face recognition. Pastikan folder /models ada di public/'
        faceLoading.value = false
        return
      }
    }

    faceMessage.value = 'Mengakses kamera...'

    // Request camera access
    try {
      faceStream.value = await navigator.mediaDevices.getUserMedia({ 
        video: { 
          width: 640, 
          height: 480,
          facingMode: 'user' 
        } 
      })
    } catch (cameraError) {
      console.error('Error accessing camera:', cameraError)
      faceMessage.value = 'Gagal mengakses kamera. Pastikan izin kamera diberikan.'
      faceLoading.value = false
      return
    }

    // Wait for dialog to render
    setTimeout(() => {
      if (faceVideo.value) {
        faceVideo.value.srcObject = faceStream.value
        faceVideo.value.play()
        faceMessage.value = 'Posisikan wajah Anda di tengah kamera'
        faceLoading.value = false
      }
    }, 500)
  } catch (error) {
    console.error('Error opening camera:', error)
    faceMessage.value = 'Terjadi kesalahan: ' + error.message
    faceLoading.value = false
  }
}

const closeFaceCamera = () => {
  if (faceStream.value) {
    faceStream.value.getTracks().forEach(track => track.stop())
    faceStream.value = null
  }
  faceDialog.value = false
  faceMessage.value = ''
  faceLoading.value = false
}

const captureFace = async () => {
  if (!faceVideo.value) return

  faceLoading.value = true
  faceMessage.value = 'Mendeteksi wajah...'

  try {
    // Extract face descriptor from video
    const descriptor = await extractFaceDescriptor(faceVideo.value)

    if (!descriptor) {
      faceMessage.value = 'Tidak ada wajah terdeteksi. Coba lagi.'
      faceLoading.value = false
      return
    }

    faceMessage.value = 'Menyimpan data wajah...'

    // Save to backend
    await faceService.updateFaceData(descriptor)

    showSnackbar('Data wajah berhasil didaftarkan!', 'success')
    closeFaceCamera()
  } catch (error) {
    console.error('Error registering face:', error)
    faceMessage.value = 'Gagal mendaftarkan wajah: ' + (error.response?.data?.message || error.message)
    faceLoading.value = false
  }
}

onMounted(() => {
  loadProfile()
  loadDepartments()
  loadPositions()
  loadLocations()
})

onUnmounted(() => {
  // Clean up camera stream on component unmount
  if (faceStream.value) {
    faceStream.value.getTracks().forEach(track => track.stop())
  }
})
</script>

<style scoped>
.profile-container {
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

.menu-card {
  border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  position: sticky;
  top: 24px;
}

.menu-item {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.menu-item:hover {
  background: rgba(var(--v-theme-primary), 0.08) !important;
  transform: translateX(4px);
}

.menu-item.v-list-item--active {
  background: linear-gradient(90deg, rgba(var(--v-theme-primary), 0.15) 0%, rgba(var(--v-theme-primary), 0.08) 100%) !important;
  border-left: 3px solid rgb(var(--v-theme-primary));
  font-weight: 600;
}

.content-card {
  border: 1px solid rgba(var(--v-theme-on-surface), 0.08);
  animation: fadeIn 0.4s ease;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
