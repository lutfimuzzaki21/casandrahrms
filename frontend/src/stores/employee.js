import { defineStore } from 'pinia'
import api from '@/services/api'

export const useEmployeeStore = defineStore('employee', {
  state: () => ({
    employees: [],
    currentEmployee: null,
    loading: false,
    error: null
  }),

  actions: {
    async fetchEmployees(filters = {}) {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/employees', { params: filters })
        this.employees = response.data.data
        return response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data karyawan'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchEmployeeById(id) {
      try {
        this.loading = true
        this.error = null
        const response = await api.get(`/employees/${id}`)
        this.currentEmployee = response.data.data
        return response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data karyawan'
        throw error
      } finally {
        this.loading = false
      }
    }
  }
})
