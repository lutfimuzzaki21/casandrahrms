import { defineStore } from 'pinia'
import axios from 'axios'
import { useAuthStore } from './auth'

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8080/api'

export const useLoanStore = defineStore('loan', {
  state: () => ({
    loans: [],
    myLoans: [],
    currentLoan: null,
    loading: false,
    error: null
  }),

  getters: {
    pendingLoans: (state) => state.loans.filter(l => l.status === 'pending'),
    activeLoans: (state) => state.loans.filter(l => l.status === 'active'),
    completedLoans: (state) => state.loans.filter(l => l.status === 'completed'),
    rejectedLoans: (state) => state.loans.filter(l => l.status === 'rejected'),
  },

  actions: {
    async fetchLoans(filters = {}) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        const params = new URLSearchParams(filters).toString()
        const response = await axios.get(`${API_URL}/loans${params ? `?${params}` : ''}`, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        this.loans = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to fetch loans'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchMyLoans() {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        const response = await axios.get(`${API_URL}/loans/my`, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        this.myLoans = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to fetch my loans'
        throw error
      } finally {
        this.loading = false
      }
    },

    async fetchLoanDetail(id) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        const response = await axios.get(`${API_URL}/loans/${id}`, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        this.currentLoan = response.data.data
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to fetch loan detail'
        throw error
      } finally {
        this.loading = false
      }
    },

    async createLoan(loanData) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        await axios.post(`${API_URL}/loans`, loanData, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        // Refresh list
        if (authStore.user?.role === 'employee') {
          await this.fetchMyLoans()
        } else {
          await this.fetchLoans()
        }
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to create loan'
        throw error
      } finally {
        this.loading = false
      }
    },

    async updateLoan(id, loanData) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        await axios.put(`${API_URL}/loans/${id}`, loanData, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        await this.fetchLoans()
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to update loan'
        throw error
      } finally {
        this.loading = false
      }
    },

    async deleteLoan(id) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        await axios.delete(`${API_URL}/loans/${id}`, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        await this.fetchLoans()
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to delete loan'
        throw error
      } finally {
        this.loading = false
      }
    },

    async approveLoan(id) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        await axios.put(`${API_URL}/loans/${id}/approve`, {}, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        await this.fetchLoans()
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to approve loan'
        throw error
      } finally {
        this.loading = false
      }
    },

    async rejectLoan(id, notes) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        await axios.put(`${API_URL}/loans/${id}/reject`, { notes }, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        await this.fetchLoans()
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to reject loan'
        throw error
      } finally {
        this.loading = false
      }
    },

    async recordPayment(id, amount) {
      this.loading = true
      this.error = null
      try {
        const authStore = useAuthStore()
        await axios.post(`${API_URL}/loans/${id}/payment`, { amount }, {
          headers: { Authorization: `Bearer ${authStore.token}` }
        })
        await this.fetchLoanDetail(id)
      } catch (error) {
        this.error = error.response?.data?.message || 'Failed to record payment'
        throw error
      } finally {
        this.loading = false
      }
    }
  }
})
