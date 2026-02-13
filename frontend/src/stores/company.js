import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'

export const useCompanyStore = defineStore('company', () => {
  const profile = ref({
    name: 'Casandra HRMS',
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

  const settings = ref({
    timezone: 'Asia/Jakarta',
    date_format: 'DD/MM/YYYY',
    language: 'id',
    currency: 'IDR',
    work_start_time: '09:00',
    work_end_time: '17:00',
    late_tolerance: 15,
    gps_radius: 100,
    require_photo: true,
    require_face_recognition: true,
    allow_offline: true,
  })

  const loading = ref(false)

  /**
   * Load company profile from API
   */
  const loadProfile = async () => {
    try {
      loading.value = true
      const response = await api.get('/company/profile')
      if (response.data.data) {
        profile.value = { ...profile.value, ...response.data.data }
      }
    } catch (error) {
      console.error('Error loading company profile:', error)
    } finally {
      loading.value = false
    }
  }

  /**
   * Load application settings from API
   */
  const loadSettings = async () => {
    try {
      // Load app settings
      const appResponse = await api.get('/settings/app')
      if (appResponse.data.data) {
        settings.value = { ...settings.value, ...appResponse.data.data }
      }

      // Load attendance settings
      const attendanceResponse = await api.get('/settings/attendance')
      if (attendanceResponse.data.data) {
        settings.value = { ...settings.value, ...attendanceResponse.data.data }
      }
    } catch (error) {
      console.error('Error loading settings:', error)
    }
  }

  /**
   * Initialize company data
   */
  const init = async () => {
    await Promise.all([
      loadProfile(),
      loadSettings()
    ])
  }

  return {
    profile,
    settings,
    loading,
    loadProfile,
    loadSettings,
    init
  }
})
