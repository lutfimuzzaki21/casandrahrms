import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import axios from '@/services/api'
import { usePermissionStore } from '@/stores/permission'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token') || null)
  const isAuthenticated = computed(() => !!token.value)

  function setToken(newToken) {
    token.value = newToken
    localStorage.setItem('token', newToken)
    axios.defaults.headers.common['Authorization'] = `Bearer ${newToken}`
  }

  function setUser(userData) {
    user.value = userData
  }

  async function login(credentials) {
    try {
      const response = await axios.post('/auth/login', credentials)
      // Backend returns { status, message, data: { user, token } }
      const { user: userData, token: tokenData } = response.data.data
      setToken(tokenData)
      setUser(userData)
      
      // Load user permissions after successful login
      const permissionStore = usePermissionStore()
      try {
        await permissionStore.loadMyPermissions()
      } catch (error) {
        console.error('Failed to load permissions:', error)
        // Don't fail login if permissions fail to load
      }
      
      return response.data
    } catch (error) {
      throw error
    }
  }

  async function logout() {
    // Clear permissions
    const permissionStore = usePermissionStore()
    permissionStore.clearPermissions()
    
    // JWT is stateless, no need to call backend
    // Just clear local data
    token.value = null
    user.value = null
    localStorage.removeItem('token')
    delete axios.defaults.headers.common['Authorization']
  }

  async function fetchUser() {
    try {
      const response = await axios.get('/auth/me')
      setUser(response.data)
      return response.data
    } catch (error) {
      console.error('Fetch user error:', error)
      throw error
    }
  }

  function hasRole(roles) {
    if (!user.value) return false
    if (Array.isArray(roles)) {
      return roles.includes(user.value.role)
    }
    return user.value.role === roles
  }

  return {
    user,
    token,
    isAuthenticated,
    login,
    logout,
    fetchUser,
    setUser,
    setToken,
    hasRole
  }
}, {
  persist: {
    paths: ['token', 'user']
  }
})
