import { computed } from 'vue'
import { usePermissionStore } from '@/stores/permission'
import { useAuthStore } from '@/stores/auth'

/**
 * Permission check composable
 * Usage in components:
 * 
 * const { can, cannot, canAny, canAll } = usePermission()
 * 
 * <v-btn v-if="can('edit_employee')">Edit</v-btn>
 * <v-btn v-if="canAny(['edit_employee', 'delete_employee'])">Manage</v-btn>
 */
export function usePermission() {
  const permissionStore = usePermissionStore()
  const authStore = useAuthStore()

  const userRole = computed(() => authStore.user?.role)

  /**
   * Check if user is owner (has all permissions)
   */
  const isOwner = computed(() => userRole.value === 'owner')

  /**
   * Check if user is admin
   */
  const isAdmin = computed(() => userRole.value === 'admin')

  /**
   * Check if user is manager
   */
  const isManager = computed(() => userRole.value === 'manager')

  /**
   * Check if user is employee
   */
  const isEmployee = computed(() => userRole.value === 'employee')

  /**
   * Check if user has specific permission
   */
  const can = (permission) => {
    // Owner has all permissions
    if (isOwner.value) return true
    
    return permissionStore.hasPermission(permission)
  }

  /**
   * Check if user does NOT have permission
   */
  const cannot = (permission) => {
    return !can(permission)
  }

  /**
   * Check if user has any of the permissions
   */
  const canAny = (permissions) => {
    // Owner has all permissions
    if (isOwner.value) return true
    
    return permissionStore.hasAnyPermission(permissions)
  }

  /**
   * Check if user has all permissions
   */
  const canAll = (permissions) => {
    // Owner has all permissions
    if (isOwner.value) return true
    
    return permissionStore.hasAllPermissions(permissions)
  }

  /**
   * Check if user has specific role
   */
  const hasRole = (role) => {
    if (Array.isArray(role)) {
      return role.includes(userRole.value)
    }
    return userRole.value === role
  }

  /**
   * Check if user has any of the roles
   */
  const hasAnyRole = (roles) => {
    return roles.includes(userRole.value)
  }

  return {
    can,
    cannot,
    canAny,
    canAll,
    hasRole,
    hasAnyRole,
    isOwner,
    isAdmin,
    isManager,
    isEmployee,
    userRole
  }
}
