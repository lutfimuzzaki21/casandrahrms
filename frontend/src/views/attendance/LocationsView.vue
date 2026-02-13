<template>
  <div>
    <!-- Page Header -->
    <v-row class="mb-6">
      <v-col>
        <h1 class="text-h4 font-weight-bold">Lokasi Presensi</h1>
        <p class="text-subtitle-1 text-medium-emphasis">Kelola lokasi kantor untuk presensi karyawan</p>
      </v-col>
      <v-col class="text-right">
        <v-btn color="primary" size="large" prepend-icon="mdi-plus" @click="openDialog()">
          Tambah Lokasi
        </v-btn>
      </v-col>
    </v-row>

    <!-- Locations List -->
    <v-row>
      <v-col v-for="location in locations" :key="location.id" cols="12" md="6" lg="4">
        <v-card elevation="2" class="location-card">
          <v-card-title class="d-flex align-center">
            <v-icon color="primary" class="mr-2">mdi-map-marker</v-icon>
            {{ location.name }}
            <v-spacer></v-spacer>
            <v-chip :color="location.status === 'active' ? 'success' : 'grey'" size="small">
              {{ location.status === 'active' ? 'Aktif' : 'Nonaktif' }}
            </v-chip>
          </v-card-title>
          
          <v-card-text>
            <div class="mb-3">
              <v-icon size="small" class="mr-2">mdi-map-marker-outline</v-icon>
              <span class="text-body-2">{{ location.address || '-' }}</span>
            </div>
            
            <div class="mb-2">
              <v-chip size="small" variant="outlined" class="mr-2">
                <v-icon left size="small">mdi-latitude</v-icon>
                {{ location.latitude }}
              </v-chip>
              <v-chip size="small" variant="outlined">
                <v-icon left size="small">mdi-longitude</v-icon>
                {{ location.longitude }}
              </v-chip>
            </div>
            
            <div class="mb-2">
              <v-chip size="small" color="info" variant="tonal">
                <v-icon left size="small">mdi-radar</v-icon>
                Radius: {{ location.radius }}m
              </v-chip>
            </div>

            <div class="text-caption text-medium-emphasis">
              <v-icon size="small">mdi-clock-outline</v-icon>
              {{ location.work_start }} - {{ location.work_end }}
            </div>
          </v-card-text>

          <v-card-actions>
            <v-btn variant="text" color="primary" @click="openDialog(location)">
              <v-icon left>mdi-pencil</v-icon>
              Edit
            </v-btn>
            <v-btn variant="text" color="error" @click="confirmDelete(location)">
              <v-icon left>mdi-delete</v-icon>
              Hapus
            </v-btn>
            <v-spacer></v-spacer>
            <v-btn variant="text" @click="viewOnMap(location)">
              <v-icon left>mdi-map</v-icon>
              Lihat di Map
            </v-btn>
          </v-card-actions>
        </v-card>
      </v-col>

      <!-- Empty State -->
      <v-col v-if="!loading && locations.length === 0" cols="12">
        <v-card elevation="0" class="text-center pa-12">
          <v-icon size="100" color="grey-lighten-1">mdi-map-marker-off</v-icon>
          <h3 class="text-h5 mt-4">Belum Ada Lokasi</h3>
          <p class="text-medium-emphasis">Tambahkan lokasi kantor untuk memulai presensi</p>
          <v-btn color="primary" class="mt-4" prepend-icon="mdi-plus" @click="openDialog()">
            Tambah Lokasi Pertama
          </v-btn>
        </v-card>
      </v-col>
    </v-row>

    <!-- Add/Edit Dialog -->
    <v-dialog v-model="dialog" max-width="700">
      <v-card>
        <v-card-title>
          <span class="text-h5">{{ editMode ? 'Edit Lokasi' : 'Tambah Lokasi' }}</span>
        </v-card-title>

        <v-card-text>
          <v-form ref="formRef" v-model="valid">
            <v-row>
              <v-col cols="12">
                <v-text-field
                  v-model="form.name"
                  label="Nama Lokasi *"
                  :rules="[rules.required]"
                  variant="outlined"
                  prepend-inner-icon="mdi-office-building"
                ></v-text-field>
              </v-col>

              <v-col cols="12">
                <v-textarea
                  v-model="form.address"
                  label="Alamat"
                  variant="outlined"
                  rows="2"
                  prepend-inner-icon="mdi-map-marker"
                ></v-textarea>
              </v-col>

              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.latitude"
                  label="Latitude *"
                  type="number"
                  step="0.000001"
                  :rules="[rules.required]"
                  variant="outlined"
                  prepend-inner-icon="mdi-latitude"
                ></v-text-field>
              </v-col>

              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.longitude"
                  label="Longitude *"
                  type="number"
                  step="0.000001"
                  :rules="[rules.required]"
                  variant="outlined"
                  prepend-inner-icon="mdi-longitude"
                ></v-text-field>
              </v-col>

              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.radius"
                  label="Radius (meter) *"
                  type="number"
                  :rules="[rules.required]"
                  variant="outlined"
                  prepend-inner-icon="mdi-radar"
                  hint="Jarak maksimal untuk check-in"
                ></v-text-field>
              </v-col>

              <v-col cols="12" sm="6">
                <v-select
                  v-model="form.status"
                  label="Status *"
                  :items="statusOptions"
                  :rules="[rules.required]"
                  variant="outlined"
                  prepend-inner-icon="mdi-check-circle"
                ></v-select>
              </v-col>

              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.work_start"
                  label="Jam Kerja Mulai"
                  type="time"
                  variant="outlined"
                  prepend-inner-icon="mdi-clock-start"
                ></v-text-field>
              </v-col>

              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.work_end"
                  label="Jam Kerja Selesai"
                  type="time"
                  variant="outlined"
                  prepend-inner-icon="mdi-clock-end"
                ></v-text-field>
              </v-col>

              <v-col cols="12">
                <v-btn
                  color="primary"
                  variant="outlined"
                  block
                  @click="getCurrentLocation"
                  :loading="gettingLocation"
                >
                  <v-icon left>mdi-crosshairs-gps</v-icon>
                  Gunakan Lokasi Saat Ini
                </v-btn>
              </v-col>
            </v-row>
          </v-form>
        </v-card-text>

        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="closeDialog">Batal</v-btn>
          <v-btn color="primary" :loading="saving" @click="saveLocation">
            {{ editMode ? 'Update' : 'Simpan' }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Delete Confirmation Dialog -->
    <v-dialog v-model="deleteDialog" max-width="400">
      <v-card>
        <v-card-title>Hapus Lokasi?</v-card-title>
        <v-card-text>
          Apakah Anda yakin ingin menghapus lokasi <strong>{{ locationToDelete?.name }}</strong>?
          Tindakan ini tidak dapat dibatalkan.
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn variant="text" @click="deleteDialog = false">Batal</v-btn>
          <v-btn color="error" :loading="deleting" @click="deleteLocation">Hapus</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAppStore } from '@/stores/app'
import axios from '@/services/api'

const appStore = useAppStore()

const locations = ref([])
const loading = ref(false)
const dialog = ref(false)
const deleteDialog = ref(false)
const formRef = ref(null)
const valid = ref(false)
const editMode = ref(false)
const saving = ref(false)
const deleting = ref(false)
const gettingLocation = ref(false)
const locationToDelete = ref(null)

const form = ref({
  id: null,
  name: '',
  address: '',
  latitude: '',
  longitude: '',
  radius: 100,
  status: 'active',
  work_start: '08:00',
  work_end: '17:00'
})

const statusOptions = [
  { title: 'Aktif', value: 'active' },
  { title: 'Nonaktif', value: 'inactive' }
]

const rules = {
  required: (value) => !!value || 'Field ini wajib diisi'
}

onMounted(() => {
  fetchLocations()
})

async function fetchLocations() {
  loading.value = true
  try {
    const response = await axios.get('/attendance/locations')
    locations.value = response.data.data
  } catch (error) {
    appStore.showSnackbar({
      message: 'Gagal memuat data lokasi',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

function openDialog(location = null) {
  if (location) {
    editMode.value = true
    form.value = { ...location }
  } else {
    editMode.value = false
    form.value = {
      id: null,
      name: '',
      address: '',
      latitude: '',
      longitude: '',
      radius: 100,
      status: 'active',
      work_start: '08:00',
      work_end: '17:00'
    }
  }
  dialog.value = true
}

function closeDialog() {
  dialog.value = false
  formRef.value?.reset()
}

async function getCurrentLocation() {
  gettingLocation.value = true
  try {
    const position = await new Promise((resolve, reject) => {
      navigator.geolocation.getCurrentPosition(resolve, reject, {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 0
      })
    })

    form.value.latitude = position.coords.latitude.toFixed(8)
    form.value.longitude = position.coords.longitude.toFixed(8)

    appStore.showSnackbar({
      message: 'Lokasi berhasil diambil',
      color: 'success'
    })
  } catch (error) {
    appStore.showSnackbar({
      message: 'Gagal mengambil lokasi',
      color: 'error'
    })
  } finally {
    gettingLocation.value = false
  }
}

async function saveLocation() {
  const { valid: isValid } = await formRef.value.validate()
  if (!isValid) return

  saving.value = true
  try {
    if (editMode.value) {
      await axios.put(`/attendance/locations/${form.value.id}`, form.value)
      appStore.showSnackbar({
        message: 'Lokasi berhasil diupdate',
        color: 'success'
      })
    } else {
      await axios.post('/attendance/locations', form.value)
      appStore.showSnackbar({
        message: 'Lokasi berhasil ditambahkan',
        color: 'success'
      })
    }
    
    closeDialog()
    fetchLocations()
  } catch (error) {
    appStore.showSnackbar({
      message: error.response?.data?.message || 'Gagal menyimpan lokasi',
      color: 'error'
    })
  } finally {
    saving.value = false
  }
}

function confirmDelete(location) {
  locationToDelete.value = location
  deleteDialog.value = true
}

async function deleteLocation() {
  deleting.value = true
  try {
    await axios.delete(`/attendance/locations/${locationToDelete.value.id}`)
    appStore.showSnackbar({
      message: 'Lokasi berhasil dihapus',
      color: 'success'
    })
    deleteDialog.value = false
    fetchLocations()
  } catch (error) {
    appStore.showSnackbar({
      message: 'Gagal menghapus lokasi',
      color: 'error'
    })
  } finally {
    deleting.value = false
  }
}

function viewOnMap(location) {
  const url = `https://www.google.com/maps?q=${location.latitude},${location.longitude}`
  window.open(url, '_blank')
}
</script>

<style scoped>
.location-card {
  transition: transform 0.2s;
}

.location-card:hover {
  transform: translateY(-4px);
}
</style>
