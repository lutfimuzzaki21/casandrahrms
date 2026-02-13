import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { usePermissionStore } from '@/stores/permission'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'Login',
      component: () => import('@/views/auth/LoginView.vue'),
      meta: { guest: true }
    },
    {
      path: '/',
      component: () => import('@/layouts/DefaultLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'Dashboard',
          component: () => import('@/views/DashboardView.vue')
        },
        // Attendance routes
        {
          path: '/attendance',
          name: 'Attendance',
          component: () => import('@/views/attendance/AttendanceView.vue')
        },
        {
          path: '/attendance/record',
          name: 'AttendanceRecord',
          component: () => import('@/views/attendance/RecordView.vue')
        },
        {
          path: '/attendance/locations',
          name: 'AttendanceLocations',
          component: () => import('@/views/attendance/LocationsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        // Employee routes
        {
          path: '/employees',
          name: 'Employees',
          component: () => import('@/views/employees/EmployeeListView.vue'),
          meta: { roles: ['owner', 'admin', 'manager'] }
        },
        {
          path: '/employees/structure',
          name: 'OrganizationStructure',
          component: () => import('@/views/employees/OrganizationStructureView.vue'),
          meta: { roles: ['owner', 'admin', 'manager'] }
        },
        {
          path: '/employees/contracts',
          name: 'Contracts',
          component: () => import('@/views/employees/ContractsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        {
          path: '/employees/:id',
          name: 'EmployeeDetail',
          component: () => import('@/views/employees/EmployeeDetailView.vue'),
          meta: { roles: ['owner', 'admin', 'manager'] }
        },
        {
          path: '/departments',
          name: 'Departments',
          component: () => import('@/views/organization/DepartmentsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        {
          path: '/positions',
          name: 'Positions',
          component: () => import('@/views/organization/PositionsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        // Leave routes
        {
          path: '/leave/request',
          name: 'LeaveRequest',
          component: () => import('@/views/leave/RequestView.vue')
        },
        {
          path: '/leave/approval',
          name: 'LeaveApproval',
          component: () => import('@/views/leave/ApprovalView.vue'),
          meta: { roles: ['owner', 'admin', 'manager'] }
        },
        {
          path: '/leave/balance',
          name: 'LeaveBalance',
          component: () => import('@/views/leave/BalanceView.vue')
        },
        {
          path: '/leave/types',
          name: 'LeaveTypes',
          component: () => import('@/views/leave/TypesView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        // Payroll routes
        {
          path: '/payroll',
          name: 'Payroll',
          component: () => import('@/views/payroll/PayrollView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        {
          path: '/payroll/components',
          name: 'PayrollComponents',
          component: () => import('@/views/payroll/ComponentsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        {
          path: '/payroll/payslips',
          name: 'Payslips',
          component: () => import('@/views/payroll/PayslipsView.vue')
        },
        // Performance routes
        {
          path: '/performance',
          name: 'Performance',
          component: () => import('@/views/performance/PerformanceView.vue'),
          meta: { roles: ['owner', 'admin', 'manager'] }
        },
        // Recruitment routes
        {
          path: '/recruitment/jobs',
          name: 'JobPostings',
          component: () => import('@/views/recruitment/JobsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        {
          path: '/recruitment/applicants',
          name: 'Applicants',
          component: () => import('@/views/recruitment/ApplicantsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        // Reports routes
        {
          path: '/reports',
          name: 'Reports',
          component: () => import('@/views/reports/ReportsView.vue'),
          meta: { roles: ['owner', 'admin', 'manager'] }
        },
        // Loan routes
        {
          path: '/loans',
          name: 'Loans',
          component: () => import('@/views/loan/LoanView.vue')
        },
        // Settings routes
        {
          path: '/settings',
          name: 'Settings',
          component: () => import('@/views/settings/SettingsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        {
          path: '/settings/permissions',
          name: 'Permissions',
          component: () => import('@/views/settings/PermissionsView.vue'),
          meta: { roles: ['owner', 'admin'] }
        },
        // Profile
        {
          path: '/profile',
          name: 'Profile',
          component: () => import('@/views/ProfileView.vue')
        },
        // Access Denied
        {
          path: '/access-denied',
          name: 'AccessDenied',
          component: () => import('@/views/AccessDeniedView.vue')
        }
      ]
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'NotFound',
      component: () => import('@/views/NotFoundView.vue')
    }
  ]
})

// Navigation guard
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  const permissionStore = usePermissionStore()
  
  // Load permissions if authenticated but permissions not loaded yet
  if (authStore.isAuthenticated && permissionStore.permissionSlugs.length === 0) {
    try {
      await permissionStore.loadMyPermissions()
    } catch (error) {
      console.error('Failed to load permissions:', error)
      // Continue navigation even if permissions fail to load
    }
  }
  
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    next('/login')
  } else if (to.meta.guest && authStore.isAuthenticated) {
    next('/')
  } else if (to.meta.roles && !authStore.hasRole(to.meta.roles)) {
    next('/')
  } else {
    next()
  }
})

export default router
