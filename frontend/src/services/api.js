import axios from 'axios'
import { useAuthStore } from '@/stores/auth'
import { useAppStore } from '@/stores/app'
import router from '@/router'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8080/api',
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
})

// Request interceptor
api.interceptors.request.use(
  (config) => {
    const authStore = useAuthStore()
    if (authStore.token) {
      config.headers.Authorization = `Bearer ${authStore.token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// Response interceptor
api.interceptors.response.use(
  (response) => {
    return response
  },
  (error) => {
    const appStore = useAppStore()
    const authStore = useAuthStore()

    if (error.response) {
      switch (error.response.status) {
        case 401:
          // Unauthorized
          authStore.logout()
          router.push('/login')
          appStore.showSnackbar({
            message: 'Sesi Anda telah berakhir, silakan login kembali',
            color: 'error'
          })
          break
        case 403:
          // Forbidden
          appStore.showSnackbar({
            message: 'Anda tidak memiliki akses ke resource ini',
            color: 'error'
          })
          break
        case 404:
          // Not found
          appStore.showSnackbar({
            message: 'Data tidak ditemukan',
            color: 'error'
          })
          break
        case 500:
          // Server error
          appStore.showSnackbar({
            message: 'Terjadi kesalahan pada server',
            color: 'error'
          })
          break
        default:
          appStore.showSnackbar({
            message: error.response.data.message || 'Terjadi kesalahan',
            color: 'error'
          })
      }
    } else if (error.request) {
      // Network error
      appStore.showSnackbar({
        message: 'Tidak dapat terhubung ke server',
        color: 'error'
      })
    }

    return Promise.reject(error)
  }
)

export default api
