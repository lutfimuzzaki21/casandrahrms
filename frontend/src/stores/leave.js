import { defineStore } from 'pinia'
import api from '@/services/api'

export const useLeaveStore = defineStore('leave', {
  state: () => ({
    leaveTypes: [],
    myRequests: [],
    pendingRequests: [],
    allRequests: [],
    balance: [],
    statistics: {
      total_requests: 0,
      pending: 0,
      approved: 0,
      rejected: 0
    },
    loading: false,
    error: null
  }),

  getters: {
    activeLeaveTypes: (state) => state.leaveTypes.filter(t => t.is_active),
    
    pendingCount: (state) => state.statistics.pending,
    
    approvedRequests: (state) => state.myRequests.filter(r => r.status === 'approved'),
    
    rejectedRequests: (state) => state.myRequests.filter(r => r.status === 'rejected'),
    
    getBalanceByType: (state) => (typeId) => {
      return state.balance.find(b => b.leave_type_id === typeId)
    },
    
    totalLeaveUsed: (state) => {
      return state.balance.reduce((sum, b) => sum + b.used_days, 0)
    },
    
    totalLeaveRemaining: (state) => {
      return state.balance.reduce((sum, b) => sum + b.remaining_days, 0)
    }
  },

  actions: {
    async fetchLeaveTypes() {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/leave/types')
        this.leaveTypes = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data jenis cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchActiveLeaveTypes() {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/leave/types/active')
        this.leaveTypes = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data jenis cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchMyRequests(filters = {}) {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/leave/requests', { params: filters })
        this.myRequests = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data pengajuan cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchPendingRequests() {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/leave/pending')
        this.pendingRequests = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data pending'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchAllRequests(filters = {}) {
      try {
        this.loading = true
        this.error = null
        const response = await api.get('/leave/requests/all', { params: filters })
        this.allRequests = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil semua data cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchBalance(year = null) {
      try {
        this.loading = true
        this.error = null
        const params = year ? { year } : {}
        const response = await api.get('/leave/balance', { params })
        this.balance = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengambil data saldo cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchStatistics() {
      try {
        const response = await api.get('/leave/statistics')
        this.statistics = response.data.data
      } catch (error) {
        console.error('Failed to fetch statistics:', error)
      }
    },

    async createRequest(data) {
      try {
        this.loading = true
        this.error = null
        
        // Clean up data - remove File object and undefined fields
        const cleanData = {
          leave_type_id: data.leave_type_id,
          start_date: data.start_date,
          end_date: data.end_date,
          reason: data.reason
        }
        
        // Only include attachment if it's a base64 string
        if (data.attachment && typeof data.attachment === 'string') {
          cleanData.attachment = data.attachment
        }
        
        const response = await api.post('/leave/requests', cleanData)
        await this.fetchMyRequests()
        await this.fetchBalance()
        await this.fetchStatistics()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengajukan cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async updateRequestStatus(id, status, notes = '') {
      try {
        this.loading = true
        this.error = null
        const response = await api.put(`/leave/requests/${id}/status`, { status, notes })
        await this.fetchPendingRequests()
        await this.fetchAllRequests()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengupdate status'
        throw error
      } finally {
        this.loading = false
      }
    },

    async cancelRequest(id) {
      try {
        this.loading = true
        this.error = null
        const response = await api.put(`/leave/requests/${id}/cancel`)
        await this.fetchMyRequests()
        await this.fetchBalance()
        await this.fetchStatistics()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal membatalkan cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async createLeaveType(data) {
      try {
        this.loading = true
        this.error = null
        const response = await api.post('/leave/types', data)
        await this.fetchLeaveTypes()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal membuat jenis cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async updateLeaveType(id, data) {
      try {
        this.loading = true
        this.error = null
        const response = await api.put(`/leave/types/${id}`, data)
        await this.fetchLeaveTypes()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal mengupdate jenis cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    async deleteLeaveType(id) {
      try {
        this.loading = true
        this.error = null
        const response = await api.delete(`/leave/types/${id}`)
        await this.fetchLeaveTypes()
        return response.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Gagal menghapus jenis cuti'
        throw error
      } finally {
        this.loading = false
      }
    },

    clearError() {
      this.error = null
    }
  }
})
