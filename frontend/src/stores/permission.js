import { defineStore } from 'pinia'
import api from '@/services/api'

export const usePermissionStore = defineStore('permission', {
  state: () => ({
    permissions: [],
    permissionSlugs: [],
    allPermissions: {},
    roles: [],
    loading: false,
    error: null
  }),

  getters: {
    /**
     * Check if user has specific permission
     */
    hasPermission: (state) => (slug) => {
      return state.permissionSlugs.includes(slug)
    },

    /**
     * Check if user has any of the permissions
     */
    hasAnyPermission: (state) => (slugs) => {
      return slugs.some(slug => state.permissionSlugs.includes(slug))
    },

    /**
     * Check if user has all permissions
     */
    hasAllPermissions: (state) => (slugs) => {
      return slugs.every(slug => state.permissionSlugs.includes(slug))
    },

    /**
     * Get permissions by module
     */
    getPermissionsByModule: (state) => (module) => {
      return state.permissions.filter(p => p.module === module)
    }
  },

  actions: {
    /**
     * Load current user's permissions
     */
    async loadMyPermissions() {
      this.loading = true
      this.error = null

      try {
        const response = await api.get('/permissions/me')
        this.permissions = response.data.data.permissions
        this.permissionSlugs = response.data.data.permission_slugs
      } catch (error) {
        console.error('Failed to load permissions:', error)
        this.error = error.response?.data?.message || 'Failed to load permissions'
        throw error
      } finally {
        this.loading = false
      }
    },

    /**
     * Load all permissions (for admin UI)
     */
    async loadAllPermissions() {
      this.loading = true
      this.error = null

      try {
        const response = await api.get('/permissions')
        this.allPermissions = response.data.data
      } catch (error) {
        console.error('Failed to load all permissions:', error)
        this.error = error.response?.data?.message || 'Failed to load all permissions'
        throw error
      } finally {
        this.loading = false
      }
    },

    /**
     * Load available roles
     */
    async loadRoles() {
      this.loading = true
      this.error = null

      try {
        const response = await api.get('/permissions/roles')
        this.roles = response.data.data
      } catch (error) {
        console.error('Failed to load roles:', error)
        this.error = error.response?.data?.message || 'Failed to load roles'
        throw error
      } finally {
        this.loading = false
      }
    },

    /**
     * Get permissions by role
     */
    async getPermissionsByRole(role) {
      this.loading = true
      this.error = null

      try {
        const response = await api.get(`/permissions/role/${role}`)
        return response.data.data
      } catch (error) {
        console.error(`Failed to load permissions for role: ${role}`, error)
        this.error = error.response?.data?.message || 'Failed to load role permissions'
        throw error
      } finally {
        this.loading = false
      }
    },

    /**
     * Update role permissions
     */
    async updateRolePermissions(role, permissionIds) {
      this.loading = true
      this.error = null

      try {
        const response = await api.post(`/permissions/role/${role}`, {
          permission_ids: permissionIds
        })
        return response.data.data
      } catch (error) {
        console.error(`Failed to update permissions for role: ${role}`, error)
        this.error = error.response?.data?.message || 'Failed to update role permissions'
        throw error
      } finally {
        this.loading = false
      }
    },

    /**
     * Clear permissions (on logout)
     */
    clearPermissions() {
      this.permissions = []
      this.permissionSlugs = []
      this.allPermissions = {}
      this.roles = []
      this.error = null
    }
  }
})
