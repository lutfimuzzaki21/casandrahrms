<template>
  <div class="settings-container">
    <!-- Page Header -->
    <v-card class="mb-6 header-card" elevation="0">
      <v-card-text class="pa-6">
        <div class="d-flex align-center">
          <v-avatar size="48" class="gradient-avatar mr-4">
            <v-icon size="28" color="white">mdi-cog</v-icon>
          </v-avatar>
          <div>
            <h2 class="text-h4 font-weight-bold">Pengaturan</h2>
            <p class="text-subtitle-1 text-medium-emphasis mb-0">
              Kelola pengaturan aplikasi dan profil perusahaan
            </p>
          </div>
        </div>
      </v-card-text>
    </v-card>

    <v-row>
      <!-- Settings Menu -->
      <v-col cols="12" md="3">
        <v-card elevation="0" class="menu-card">
          <v-list nav class="pa-2">
            <v-list-item
              v-for="menu in visibleMenu"
              :key="menu.value"
              :value="menu.value"
              :prepend-icon="menu.icon"
              :active="activeTab === menu.value"
              @click="menu.route ? router.push(menu.route) : activeTab = menu.value"
              class="menu-item mb-1"
              rounded="lg"
            >
              <v-list-item-title>{{ menu.title }}</v-list-item-title>
            </v-list-item>
          </v-list>
        </v-card>
      </v-col>

      <!-- Settings Content -->
      <v-col cols="12" md="9">
        <!-- Company Profile -->
        <v-card v-if="activeTab === 'company'" elevation="0" class="content-card">
          <v-card-title class="text-h5 pa-6 pb-4">
            <v-icon class="mr-2" color="primary">mdi-office-building</v-icon>
            Profil Perusahaan
          </v-card-title>
          <v-divider></v-divider>
          
          <v-card-text class="pa-6">
            <v-form ref="companyForm" @submit.prevent="saveCompanyProfile">
              <v-row>
                <!-- Logo Upload -->
                <v-col cols="12">
                  <div class="text-subtitle-2 mb-3">Logo Perusahaan</div>
                  <div class="d-flex align-center">
                    <v-avatar size="120" rounded="lg" class="logo-preview mr-6">
                      <v-img 
                        v-if="companyData.logo" 
                        :src="companyData.logo.startsWith('data:') ? companyData.logo : `http://localhost:8080/${companyData.logo}`"
                        cover
                      ></v-img>
                      <v-icon v-else size="60" color="grey">mdi-office-building</v-icon>
                    </v-avatar>
                    
                    <div>
                      <v-btn
                        color="primary"
                        prepend-icon="mdi-upload"
                        @click="$refs.logoInput.click()"
                        variant="tonal"
                      >
                        Upload Logo
                      </v-btn>
                      <input
                        ref="logoInput"
                        type="file"
                        accept="image/*"
                        style="display: none"
                        @change="handleLogoUpload"
                      />
                      <p class="text-caption text-medium-emphasis mt-2 mb-0">
                        Format: JPG, PNG, maksimal 2MB. Rasio 1:1 disarankan.
                      </p>
                    </div>
                  </div>
                </v-col>

                <!-- Company Name -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.name"
                    label="Nama Perusahaan"
                    prepend-inner-icon="mdi-domain"
                    variant="outlined"
                    :rules="[rules.required]"
                    required
                  ></v-text-field>
                </v-col>

                <!-- Company Code -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.code"
                    label="Kode Perusahaan"
                    prepend-inner-icon="mdi-identifier"
                    variant="outlined"
                    :rules="[rules.required]"
                    hint="Kode unik perusahaan (contoh: ABC123)"
                  ></v-text-field>
                </v-col>

                <!-- Email -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.email"
                    label="Email Perusahaan"
                    prepend-inner-icon="mdi-email"
                    variant="outlined"
                    type="email"
                    :rules="[rules.required, rules.email]"
                  ></v-text-field>
                </v-col>

                <!-- Phone -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.phone"
                    label="Nomor Telepon"
                    prepend-inner-icon="mdi-phone"
                    variant="outlined"
                    :rules="[rules.required]"
                  ></v-text-field>
                </v-col>

                <!-- Website -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.website"
                    label="Website"
                    prepend-inner-icon="mdi-web"
                    variant="outlined"
                    placeholder="https://example.com"
                  ></v-text-field>
                </v-col>

                <!-- Tax Number -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.tax_number"
                    label="NPWP"
                    prepend-inner-icon="mdi-file-document"
                    variant="outlined"
                    placeholder="00.000.000.0-000.000"
                  ></v-text-field>
                </v-col>

                <!-- Address -->
                <v-col cols="12">
                  <v-textarea
                    v-model="companyData.address"
                    label="Alamat Lengkap"
                    prepend-inner-icon="mdi-map-marker"
                    variant="outlined"
                    rows="3"
                    :rules="[rules.required]"
                  ></v-textarea>
                </v-col>

                <!-- City -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.city"
                    label="Kota"
                    prepend-inner-icon="mdi-city"
                    variant="outlined"
                    :rules="[rules.required]"
                  ></v-text-field>
                </v-col>

                <!-- Province -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.province"
                    label="Provinsi"
                    prepend-inner-icon="mdi-map"
                    variant="outlined"
                    :rules="[rules.required]"
                  ></v-text-field>
                </v-col>

                <!-- Postal Code -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="companyData.postal_code"
                    label="Kode Pos"
                    prepend-inner-icon="mdi-mailbox"
                    variant="outlined"
                    type="number"
                  ></v-text-field>
                </v-col>

                <!-- Country -->
                <v-col cols="12" md="6">
                  <v-select
                    v-model="companyData.country"
                    label="Negara"
                    prepend-inner-icon="mdi-flag"
                    variant="outlined"
                    :items="['Indonesia', 'Malaysia', 'Singapore', 'Thailand']"
                    :rules="[rules.required]"
                  ></v-select>
                </v-col>

                <!-- Description -->
                <v-col cols="12">
                  <v-textarea
                    v-model="companyData.description"
                    label="Deskripsi Perusahaan"
                    prepend-inner-icon="mdi-text"
                    variant="outlined"
                    rows="4"
                    placeholder="Deskripsikan perusahaan Anda..."
                  ></v-textarea>
                </v-col>

                <!-- Save Button -->
                <v-col cols="12" class="text-right">
                  <v-btn
                    color="primary"
                    size="large"
                    type="submit"
                    :loading="loading"
                    prepend-icon="mdi-content-save"
                  >
                    Simpan Perubahan
                  </v-btn>
                </v-col>
              </v-row>
            </v-form>
          </v-card-text>
        </v-card>

        <!-- Application Settings -->
        <v-card v-if="activeTab === 'app'" elevation="0" class="content-card">
          <v-card-title class="text-h5 pa-6 pb-4">
            <v-icon class="mr-2" color="primary">mdi-application-cog</v-icon>
            Pengaturan Aplikasi
          </v-card-title>
          <v-divider></v-divider>
          
          <v-card-text class="pa-6">
            <v-form>
              <v-row>
                <!-- Timezone -->
                <v-col cols="12" md="6">
                  <v-select
                    v-model="appSettings.timezone"
                    label="Zona Waktu"
                    prepend-inner-icon="mdi-clock-outline"
                    variant="outlined"
                    :items="timezones"
                  ></v-select>
                </v-col>

                <!-- Date Format -->
                <v-col cols="12" md="6">
                  <v-select
                    v-model="appSettings.date_format"
                    label="Format Tanggal"
                    prepend-inner-icon="mdi-calendar"
                    variant="outlined"
                    :items="['DD/MM/YYYY', 'MM/DD/YYYY', 'YYYY-MM-DD']"
                  ></v-select>
                </v-col>

                <!-- Language -->
                <v-col cols="12" md="6">
                  <v-select
                    v-model="appSettings.language"
                    label="Bahasa"
                    prepend-inner-icon="mdi-translate"
                    variant="outlined"
                    :items="[
                      { title: 'Bahasa Indonesia', value: 'id' },
                      { title: 'English', value: 'en' }
                    ]"
                  ></v-select>
                </v-col>

                <!-- Currency -->
                <v-col cols="12" md="6">
                  <v-select
                    v-model="appSettings.currency"
                    label="Mata Uang"
                    prepend-inner-icon="mdi-currency-usd"
                    variant="outlined"
                    :items="['IDR', 'USD', 'SGD', 'MYR']"
                  ></v-select>
                </v-col>

                <!-- Save Button -->
                <v-col cols="12" class="text-right">
                  <v-btn
                    color="primary"
                    size="large"
                    prepend-icon="mdi-content-save"
                    @click="saveAppSettings"
                    :loading="loading"
                  >
                    Simpan Pengaturan
                  </v-btn>
                </v-col>
              </v-row>
            </v-form>
          </v-card-text>
        </v-card>

        <!-- Attendance Settings -->
        <v-card v-if="activeTab === 'attendance'" elevation="0" class="content-card">
          <v-card-title class="text-h5 pa-6 pb-4">
            <v-icon class="mr-2" color="primary">mdi-fingerprint</v-icon>
            Pengaturan Presensi
          </v-card-title>
          <v-divider></v-divider>
          
          <v-card-text class="pa-6">
            <v-form>
              <v-row>
                <!-- Work Start Time -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="attendanceSettings.work_start_time"
                    label="Jam Masuk"
                    prepend-inner-icon="mdi-clock-start"
                    variant="outlined"
                    type="time"
                  ></v-text-field>
                </v-col>

                <!-- Work End Time -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model="attendanceSettings.work_end_time"
                    label="Jam Pulang"
                    prepend-inner-icon="mdi-clock-end"
                    variant="outlined"
                    type="time"
                  ></v-text-field>
                </v-col>

                <!-- Late Tolerance -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model.number="attendanceSettings.late_tolerance"
                    label="Toleransi Keterlambatan (menit)"
                    prepend-inner-icon="mdi-timer-sand"
                    variant="outlined"
                    type="number"
                    suffix="menit"
                  ></v-text-field>
                </v-col>

                <!-- GPS Radius -->
                <v-col cols="12" md="6">
                  <v-text-field
                    v-model.number="attendanceSettings.gps_radius"
                    label="Radius GPS (meter)"
                    prepend-inner-icon="mdi-map-marker-radius"
                    variant="outlined"
                    type="number"
                    suffix="meter"
                  ></v-text-field>
                </v-col>

                <!-- Require Photo -->
                <v-col cols="12">
                  <v-switch
                    v-model="attendanceSettings.require_photo"
                    label="Wajib Foto Selfie"
                    color="primary"
                    hide-details
                  ></v-switch>
                </v-col>

                <!-- Require Face Recognition -->
                <v-col cols="12">
                  <v-switch
                    v-model="attendanceSettings.require_face_recognition"
                    label="Wajib Face Recognition"
                    color="primary"
                    hide-details
                  ></v-switch>
                </v-col>

                <!-- Allow Offline Mode -->
                <v-col cols="12">
                  <v-switch
                    v-model="attendanceSettings.allow_offline"
                    label="Izinkan Mode Offline"
                    color="primary"
                    hide-details
                  ></v-switch>
                </v-col>

                <!-- Save Button -->
                <v-col cols="12" class="text-right mt-4">
                  <v-btn
                    color="primary"
                    size="large"
                    prepend-icon="mdi-content-save"
                    @click="saveAttendanceSettings"
                    :loading="loading"
                  >
                    Simpan Pengaturan
                  </v-btn>
                </v-col>
              </v-row>
            </v-form>
          </v-card-text>
        </v-card>

        <!-- Users Management -->
        <UsersView v-if="activeTab === 'users'" />

        <!-- Notification Settings -->
        <v-card v-if="activeTab === 'notifications'" elevation="0" class="content-card">
          <v-card-title class="text-h5 pa-6 pb-4">
            <v-icon class="mr-2" color="primary">mdi-bell</v-icon>
            Pengaturan Notifikasi
          </v-card-title>
          <v-divider></v-divider>
          
          <v-card-text class="pa-6">
            <v-list>
              <v-list-item
                v-for="notif in notificationSettings"
                :key="notif.key"
              >
                <template v-slot:prepend>
                  <v-icon :icon="notif.icon" :color="notif.color"></v-icon>
                </template>
                <v-list-item-title>{{ notif.title }}</v-list-item-title>
                <v-list-item-subtitle>{{ notif.subtitle }}</v-list-item-subtitle>
                <template v-slot:append>
                  <v-switch
                    v-model="notif.enabled"
                    color="primary"
                    hide-details
                    @change="saveNotificationSettings"
                  ></v-switch>
                </template>
              </v-list-item>
            </v-list>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Success Snackbar -->
    <v-snackbar
      v-model="snackbar"
      :color="snackbarColor"
      :timeout="3000"
      location="top right"
    >
      {{ snackbarText }}
      <template v-slot:actions>
        <v-btn icon="mdi-close" size="small" @click="snackbar = false"></v-btn>
      </template>
    </v-snackbar>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import UsersView from './UsersView.vue'
import { usePermissionStore } from '@/stores/permission'

const router = useRouter()
const permissionStore = usePermissionStore()

const activeTab = ref('company')
const loading = ref(false)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const logoInput = ref(null)
const companyForm = ref(null)

const settingsMenu = [
  { title: 'Profil Perusahaan', icon: 'mdi-office-building', value: 'company' },
  { title: 'Manajemen User', icon: 'mdi-account-multiple', value: 'users' },
  { title: 'Pengaturan Hak Akses', icon: 'mdi-shield-key', value: 'permissions', route: '/settings/permissions', permission: 'manage_permissions' },
  { title: 'Pengaturan Aplikasi', icon: 'mdi-application-cog', value: 'app' },
  { title: 'Pengaturan Presensi', icon: 'mdi-fingerprint', value: 'attendance' },
  { title: 'Notifikasi', icon: 'mdi-bell', value: 'notifications' },
]

// Filter menu berdasarkan permission (reactive)
const visibleMenu = computed(() => {
  return settingsMenu.filter(menu => {
    if (menu.permission) {
      return permissionStore.hasPermission(menu.permission)
    }
    return true
  })
})

const companyData = ref({
  name: '',
  code: '',
  email: '',
  phone: '',
  website: '',
  tax_number: '',
  address: '',
  city: '',
  province: '',
  postal_code: '',
  country: 'Indonesia',
  description: '',
  logo: null,
})

const appSettings = ref({
  timezone: 'Asia/Jakarta',
  date_format: 'DD/MM/YYYY',
  language: 'id',
  currency: 'IDR',
})

const attendanceSettings = ref({
  work_start_time: '09:00',
  work_end_time: '17:00',
  late_tolerance: 15,
  gps_radius: 100,
  require_photo: true,
  require_face_recognition: true,
  allow_offline: true,
})

const notificationSettings = ref([
  {
    key: 'attendance_reminder',
    title: 'Pengingat Presensi',
    subtitle: 'Notifikasi untuk check-in dan check-out',
    icon: 'mdi-clock-alert',
    color: 'primary',
    enabled: true,
  },
  {
    key: 'leave_approval',
    title: 'Persetujuan Cuti',
    subtitle: 'Notifikasi saat ada pengajuan cuti',
    icon: 'mdi-calendar-check',
    color: 'success',
    enabled: true,
  },
  {
    key: 'payroll_generated',
    title: 'Penggajian',
    subtitle: 'Notifikasi saat slip gaji dibuat',
    icon: 'mdi-cash',
    color: 'orange',
    enabled: true,
  },
  {
    key: 'announcement',
    title: 'Pengumuman',
    subtitle: 'Notifikasi pengumuman dari manajemen',
    icon: 'mdi-bullhorn',
    color: 'info',
    enabled: true,
  },
])

const timezones = [
  'Asia/Jakarta',
  'Asia/Singapore',
  'Asia/Bangkok',
  'Asia/Kuala_Lumpur',
]

const rules = {
  required: value => !!value || 'Wajib diisi',
  email: value => /.+@.+\..+/.test(value) || 'Email tidak valid',
}

const handleLogoUpload = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  if (file.size > 2 * 1024 * 1024) {
    showSnackbar('Ukuran file maksimal 2MB', 'error')
    return
  }

  const reader = new FileReader()
  reader.onload = (e) => {
    companyData.value.logo = e.target.result
  }
  reader.readAsDataURL(file)
}

const saveCompanyProfile = async () => {
  const { valid } = await companyForm.value.validate()
  if (!valid) return

  loading.value = true
  try {
    await api.post('/company/profile', companyData.value)
    showSnackbar('Profil perusahaan berhasil disimpan', 'success')
  } catch (error) {
    console.error('Error saving company profile:', error)
    showSnackbar('Gagal menyimpan profil perusahaan', 'error')
  } finally {
    loading.value = false
  }
}

const saveAppSettings = async () => {
  loading.value = true
  try {
    await api.post('/settings/app', appSettings.value)
    showSnackbar('Pengaturan aplikasi berhasil disimpan', 'success')
  } catch (error) {
    console.error('Error saving app settings:', error)
    showSnackbar('Gagal menyimpan pengaturan aplikasi', 'error')
  } finally {
    loading.value = false
  }
}

const saveAttendanceSettings = async () => {
  loading.value = true
  try {
    await api.post('/settings/attendance', attendanceSettings.value)
    showSnackbar('Pengaturan presensi berhasil disimpan', 'success')
  } catch (error) {
    console.error('Error saving attendance settings:', error)
    showSnackbar('Gagal menyimpan pengaturan presensi', 'error')
  } finally {
    loading.value = false
  }
}

const saveNotificationSettings = async () => {
  try {
    await api.post('/settings/notifications', {
      notifications: notificationSettings.value.map(n => ({
        key: n.key,
        enabled: n.enabled
      }))
    })
    showSnackbar('Pengaturan notifikasi berhasil disimpan', 'success')
  } catch (error) {
    console.error('Error saving notification settings:', error)
    showSnackbar('Gagal menyimpan pengaturan notifikasi', 'error')
  }
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

const loadSettings = async () => {
  try {
    const response = await api.get('/company/profile')
    if (response.data.data) {
      companyData.value = { ...companyData.value, ...response.data.data }
    }
  } catch (error) {
    console.error('Error loading company profile:', error)
  }

  try {
    const response = await api.get('/settings/app')
    if (response.data.data) {
      appSettings.value = { ...appSettings.value, ...response.data.data }
    }
  } catch (error) {
    console.error('Error loading app settings:', error)
  }

  try {
    const response = await api.get('/settings/attendance')
    if (response.data.data) {
      attendanceSettings.value = { ...attendanceSettings.value, ...response.data.data }
    }
  } catch (error) {
    console.error('Error loading attendance settings:', error)
  }
}

onMounted(() => {
  loadSettings()
})
</script>

<style scoped>
.settings-container {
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

.logo-preview {
  border: 2px dashed rgba(var(--v-theme-primary), 0.3);
  background: rgba(var(--v-theme-surface-variant), 0.5);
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
