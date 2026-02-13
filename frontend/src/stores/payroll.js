import { defineStore } from 'pinia'
import api from '@/services/api'

export const usePayrollStore = defineStore('payroll', {
  state: () => ({
    components: [],
    payrolls: [],
    myPayslips: [],
    currentPayroll: null,
    summary: null,
    loading: false,
    error: null
  }),

  getters: {
    allowanceComponents: (state) => state.components.filter(c => c.type === 'allowance'),
    deductionComponents: (state) => state.components.filter(c => c.type === 'deduction'),
    
    draftPayrolls: (state) => state.payrolls.filter(p => p.status === 'draft'),
    approvedPayrolls: (state) => state.payrolls.filter(p => p.status === 'approved'),
    paidPayrolls: (state) => state.payrolls.filter(p => p.status === 'paid'),
  },

  actions: {
    // Salary Components
    async fetchComponents(type = null) {
      try {
        this.loading = true
        this.error = null
        const params = type ? { type } : {}
        const response = await api.get('/payroll/components', { params })
        this.components = response.data.data
        return response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data komponen'
        throw error
      } finally {
        this.loading = false
      }
    },

    async createComponent(data) {
      try {
        this.loading = true
        this.error = null
        const response = await api.post('/payroll/components', data)
        await this.fetchComponents()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal membuat komponen'
        throw error
      } finally {
        this.loading = false
      }
    },

    async updateComponent(id, data) {
      try {
        this.loading = true
        this.error = null
        const response = await api.put(`/payroll/components/${id}`, data)
        await this.fetchComponents()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengupdate komponen'
        throw error
      } finally {
        this.loading = false
      }
    },

    async deleteComponent(id) {
      try {
        this.loading = true
        this.error = null
        const response = await api.delete(`/payroll/components/${id}`)
        await this.fetchComponents()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal menghapus komponen'
        throw error
      } finally {
        this.loading = false
      }
    },

    // Payroll Management
    async fetchPayrolls(filters = {}) {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/payroll', { params: filters })
        this.payrolls = response.data.data
        return response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data payroll'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchPayrollDetail(id) {
      try {
        this.loading = true
        this.error = null
        const response = await api.get(`/payroll/${id}`)
        this.currentPayroll = response.data.data
        return response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil detail payroll'
        throw error
      } finally {
        this.loading = false
      }
    },

    async generatePayroll(data) {
      try {
        this.loading = true
        this.error = null
        const response = await api.post('/payroll/generate', data)
        await this.fetchPayrolls({ 
          month: data.month, 
          year: data.year 
        })
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal generate payroll'
        throw error
      } finally {
        this.loading = false
      }
    },

    async approvePayroll(id) {
      try {
        this.loading = true
        this.error = null
        const response = await api.put(`/payroll/${id}/approve`)
        await this.fetchPayrolls()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal menyetujui payroll'
        throw error
      } finally {
        this.loading = false
      }
    },

    async markAsPaid(id, paymentDate) {
      try {
        this.loading = true
        this.error = null
        const response = await api.put(`/payroll/${id}/pay`, { payment_date: paymentDate })
        await this.fetchPayrolls()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal menandai sebagai dibayar'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchSummary(month, year) {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/payroll/summary', { 
          params: { month, year } 
        })
        this.summary = response.data.data
        return response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil summary'
        throw error
      } finally {
        this.loading = false
      }
    },

    // Employee Payslips
    async fetchMyPayslips(year = null) {
      try {
        this.loading = true
        this.error = null
        const params = year ? { year } : {}
        const response = await api.get('/payroll/my-payslips', { params })
        this.myPayslips = response.data.data
        return response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil slip gaji'
        throw error
      } finally {
        this.loading = false
      }
    }
  }
})
