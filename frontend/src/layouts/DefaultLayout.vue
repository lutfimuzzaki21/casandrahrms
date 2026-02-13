<template>
  <v-app>
    <!-- Modern Sidebar (Hidden on Mobile) -->
    <v-navigation-drawer
      v-if="!mobile"
      v-model="drawer"
      :rail="rail"
      permanent
      class="modern-drawer"
      elevation="0"
    >
      <!-- User Profile Section -->
      <div class="pa-4 user-profile" @click="rail = false">
        <div class="d-flex align-center">
          <v-avatar
            :size="rail ? 40 : 56"
            class="user-avatar"
            color="primary"
          >
            <v-img v-if="user?.avatar" :src="user.avatar"></v-img>
            <span v-else class="text-h6">{{ user?.full_name?.charAt(0) }}</span>
          </v-avatar>
          
          <div v-if="!rail" class="ml-4 flex-grow-1">
            <div class="text-subtitle-1 font-weight-bold">{{ user?.full_name }}</div>
            <div class="text-caption text-medium-emphasis">{{ user?.role }}</div>
            <v-chip size="x-small" color="success" variant="flat" class="mt-1">
              <v-icon start size="x-small">mdi-circle</v-icon>
              Online
            </v-chip>
          </div>

          <v-btn
            v-if="!rail"
            icon
            variant="text"
            size="small"
            @click.stop="rail = !rail"
          >
            <v-icon>mdi-menu-open</v-icon>
          </v-btn>
        </div>
      </div>

      <v-divider class="my-2"></v-divider>

      <!-- Menu Items -->
      <v-list class="modern-menu" nav>
        <v-list-item
          v-for="item in filteredMenuItems"
          :key="item.title"
          :prepend-icon="item.icon"
          :title="$t(item.title)"
          :value="item.value"
          :to="item.to"
          class="menu-item"
          rounded="lg"
        >
          <template v-if="item.badge" v-slot:append>
            <v-badge :content="item.badge" color="error" inline></v-badge>
          </template>
        </v-list-item>

        <template v-for="group in filteredMenuGroups" :key="group.title">
          <v-list-group :value="group.value" class="menu-group">
            <template v-slot:activator="{ props }">
              <v-list-item
                v-bind="props"
                :prepend-icon="group.icon"
                :title="$t(group.title)"
                class="group-activator"
                rounded="lg"
              ></v-list-item>
            </template>

            <v-list-item
              v-for="child in group.items"
              :key="child.title"
              :prepend-icon="child.icon"
              :title="$t(child.title)"
              :value="child.value"
              :to="child.to"
              class="menu-item submenu-item"
              rounded="lg"
            ></v-list-item>
          </v-list-group>
        </template>
      </v-list>

      <!-- Rail Toggle Button -->
      <template v-slot:append v-if="rail">
        <div class="pa-2">
          <v-btn
            icon
            variant="text"
            @click="rail = false"
            block
          >
            <v-icon>mdi-menu</v-icon>
          </v-btn>
        </div>
      </template>
    </v-navigation-drawer>

    <!-- Modern App Bar -->
    <v-app-bar
      elevation="0"
      class="modern-appbar"
      :height="mobile ? 60 : 70"
    >
      <template v-slot:prepend v-if="!mobile">
        <v-app-bar-nav-icon
          @click="drawer = !drawer"
          class="ml-2"
        ></v-app-bar-nav-icon>
      </template>

      <div class="d-flex align-center">
        <v-avatar :size="mobile ? 36 : 40" rounded="lg" :class="mobile ? 'mr-2' : 'mr-3'" class="app-logo">
          <v-img v-if="companyProfile.logo" :src="getFileUrl(companyProfile.logo)" cover></v-img>
          <div v-else class="d-flex align-center justify-center" style="width: 100%; height: 100%; background: linear-gradient(135deg, rgb(var(--v-theme-primary)) 0%, rgb(var(--v-theme-secondary)) 100%);">
            <v-icon :size="mobile ? 20 : 28" color="white">mdi-briefcase-account</v-icon>
          </div>
        </v-avatar>
        <div>
          <div :class="mobile ? 'text-subtitle-1' : 'text-h6'" class="font-weight-bold">{{ companyProfile.name || appName }}</div>
          <div v-if="!mobile" class="text-caption text-medium-emphasis">{{ companyProfile.description || 'Human Resource Management' }}</div>
        </div>
      </div>

      <v-spacer></v-spacer>

      <!-- Search Bar (Hidden on Mobile) -->
      <v-text-field
        v-if="!mobile"
        density="compact"
        variant="solo"
        prepend-inner-icon="mdi-magnify"
        placeholder="Cari..."
        hide-details
        rounded="lg"
        class="search-field mr-4"
        style="max-width: 300px"
      ></v-text-field>
<!-- (Hidden on Mobile) -->
      <v-btn v-if="!mobile" icon variant="text" class="mr-2">
        <v-icon>mdi-translate</v-icon>
        <v-menu activator="parent">
          <v-list>
            <v-list-item @click="changeLocale('id')">
              <template v-slot:prepend>
                <span class="text-h6 mr-2">🇮🇩</span>
              </template>
              <v-list-item-title>Bahasa Indonesia</v-list-item-title>
            </v-list-item>
            <v-list-item @click="changeLocale('en')">
              <template v-slot:prepend>
                <span class="text-h6 mr-2">🇬🇧</span>
              </template>
              <v-list-item-title>English</v-list-item-title>
            </v-list-item>
          </v-list>
        </v-menu>
      </v-btn>

      <v-btn v-if="!mobile" icon variant="text" class="mr-2" @click="toggleTheme">
        <v-icon>{{ isDark ? 'mdi-white-balance-sunny' : 'mdi-moon-waning-crescent' }}</v-icon>
      </v-btn>

      <!-- Notifications with Badge -->
      <v-btn icon variant="text" class="mr-2">
        <v-badge
          :content="unreadNotifications"
          :model-value="unreadNotifications > 0"
          color="error"
          overlap
        >
          <v-icon>mdi-bell-outline</v-icon>
        </v-badge>
        
        <v-menu activator="parent" width="350">
          <v-card>
            <v-card-title class="d-flex align-center pa-4">
              <span>Notifikasi</span>
              <v-spacer></v-spacer>
              <v-chip size="small" color="primary">{{ unreadNotifications }} Baru</v-chip>
            </v-card-title>
            <v-divider></v-divider>
            <v-list>
              <v-list-item
                v-for="(notification, i) in notifications.slice(0, 5)"
                :key="i"
                :class="{ 'bg-blue-lighten-5': !notification.is_read }"
              >
                <template v-slot:prepend>
                  <v-avatar :color="notification.type === 'success' ? 'success' : 'info'">
                    <v-icon>{{ notification.icon }}</v-icon>
                  </v-avatar>
                </template>
                <v-list-item-title>{{ notification.title }}</v-list-item-title>
                <v-list-item-subtitle>{{ notification.message }}</v-list-item-subtitle>
              </v-list-item>
            </v-list>
            <v-divider></v-divider>
            <v-card-actions>
              <v-btn variant="text" block>Lihat Semua</v-btn>
            </v-card-actions>
          </v-card>
        </v-menu>
      </v-btn>

      <!-- User Menu -->
      <v-menu offset-y>
        <template v-slot:activator="{ props }">
          <v-btn
            v-bind="props"
            variant="text"
            class="user-menu-btn"
          >
            <v-avatar size="40" color="primary" class="mr-2">
              <v-img v-if="user?.avatar" :src="user.avatar"></v-img>
              <span v-else>{{ user?.full_name?.charAt(0) }}</span>
            </v-avatar>
            <div class="text-left mr-2 d-none d-sm-block">
              <div class="text-subtitle-2">{{ user?.full_name }}</div>
              <div class="text-caption text-medium-emphasis">{{ user?.role }}</div>
            </div>
            <v-icon>mdi-chevron-down</v-icon>
          </v-btn>
        </template>
        
        <v-card min-width="250">
          <v-list>
            <v-list-item :to="'/profile'">
              <template v-slot:prepend>
                <v-icon color="primary">mdi-account-circle</v-icon>
              </template>
              <v-list-item-title>{{ $t('nav.profile') }}</v-list-item-title>
            </v-list-item>
            <v-list-item :to="'/settings'">
              <template v-slot:prepend>
                <v-icon color="primary">mdi-cog</v-icon>
              </template>
              <v-list-item-title>{{ $t('nav.settings') }}</v-list-item-title>
            </v-list-item>
            <v-divider class="my-2"></v-divider>
            <v-list-item @click="handleLogout">
              <template v-slot:prepend>
                <v-icon color="error">mdi-logout</v-icon>
              </template>
              <v-list-item-title>{{ $t('auth.logout') }}</v-list-item-title>
            </v-list-item>
          </v-list>
        </v-card>
      </v-menu>
    </v-app-bar>

    <!-- Main Content -->
    <v-main class="modern-main" :class="{ 'mobile-main': mobile }">
      <v-container fluid :class="mobile ? 'pa-3 pb-20' : 'pa-6'">
        <router-view />
      </v-container>
    </v-main>

    <!-- Mobile Bottom Navigation -->
    <MobileBottomNavigation v-if="mobile" />
  </v-app>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useTheme, useDisplay } from 'vuetify'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { useAppStore } from '@/stores/app'
import { useCompanyStore } from '@/stores/company'
import { storeToRefs } from 'pinia'
import MobileBottomNavigation from '@/components/MobileBottomNavigation.vue'
import { getFileUrl } from '@/utils/api-config'

const router = useRouter()
const theme = useTheme()
const { locale } = useI18n()
const { mobile } = useDisplay()
const authStore = useAuthStore()
const appStore = useAppStore()
const companyStore = useCompanyStore()

const { user } = storeToRefs(authStore)
const { profile: companyProfile } = storeToRefs(companyStore)

const drawer = ref(true)
const rail = ref(false)
const notifications = ref([])
const unreadNotifications = computed(() => notifications.value.filter(n => !n.is_read).length)

const appName = import.meta.env.VITE_APP_NAME || 'Casandra HRMS'
const isDark = computed(() => theme.global.current.value.dark)

const menuItems = [
  { title: 'nav.dashboard', icon: 'mdi-view-dashboard', value: 'dashboard', to: '/', roles: [] },
]

const menuGroups = [
  {
    title: 'nav.attendance',
    icon: 'mdi-fingerprint',
    value: 'attendance',
    roles: [],
    items: [
      { title: 'nav.checkInOut', icon: 'mdi-clock-in', value: 'attendance-check', to: '/attendance', roles: [] },
      { title: 'nav.attendanceRecord', icon: 'mdi-clipboard-text', value: 'attendance-record', to: '/attendance/record', roles: ['owner', 'admin', 'manager'] },
      { title: 'nav.locations', icon: 'mdi-map-marker-multiple', value: 'locations', to: '/attendance/locations', roles: ['owner', 'admin'] },
    ]
  },
  {
    title: 'nav.employees',
    icon: 'mdi-account-multiple',
    value: 'employees',
    roles: ['owner', 'admin', 'manager'],
    items: [
      { title: 'nav.employeeList', icon: 'mdi-account-group', value: 'employees-list', to: '/employees' },
      { title: 'nav.orgStructure', icon: 'mdi-sitemap', value: 'org-structure', to: '/employees/structure' },
      { title: 'nav.departments', icon: 'mdi-office-building', value: 'departments', to: '/departments', roles: ['owner', 'admin'] },
      { title: 'nav.positions', icon: 'mdi-briefcase', value: 'positions', to: '/positions', roles: ['owner', 'admin'] },
      { title: 'nav.contracts', icon: 'mdi-file-document-outline', value: 'contracts', to: '/employees/contracts', roles: ['owner', 'admin'] },
    ]
  },
  {
    title: 'nav.leave',
    icon: 'mdi-calendar-month',
    value: 'leave',
    roles: [],
    items: [
      { title: 'nav.leaveRequest', icon: 'mdi-calendar-plus', value: 'leave-request', to: '/leave/request' },
      { title: 'nav.leaveApproval', icon: 'mdi-calendar-check', value: 'leave-approval', to: '/leave/approval', roles: ['owner', 'admin', 'manager'] },
      { title: 'nav.leaveBalance', icon: 'mdi-calendar-clock', value: 'leave-balance', to: '/leave/balance' },
      { title: 'nav.leaveTypes', icon: 'mdi-tag-multiple', value: 'leave-types', to: '/leave/types', roles: ['owner', 'admin'] },
    ]
  },
  {
    title: 'nav.payroll',
    icon: 'mdi-cash-multiple',
    value: 'payroll',
    roles: ['owner', 'admin'],
    items: [
      { title: 'nav.salaryComponents', icon: 'mdi-cash', value: 'payroll-components', to: '/payroll/components' },
      { title: 'nav.processPayroll', icon: 'mdi-cash-register', value: 'payroll-process', to: '/payroll' },
      { title: 'nav.payslips', icon: 'mdi-file-document', value: 'payslips', to: '/payroll/payslips' },
      { title: 'nav.payrollReports', icon: 'mdi-chart-box', value: 'payroll-reports', to: '/payroll/reports' },
    ]
  },
  {
    title: 'nav.loans',
    icon: 'mdi-cash-refund',
    value: 'loans',
    roles: [],
    items: [
      { title: 'nav.loanList', icon: 'mdi-format-list-bulleted', value: 'loan-list', to: '/loans' },
      { title: 'nav.loanRequest', icon: 'mdi-cash-plus', value: 'loan-request', to: '/loans', roles: [] },
      { title: 'nav.loanApproval', icon: 'mdi-cash-check', value: 'loan-approval', to: '/loans', roles: ['owner', 'admin', 'manager'] },
    ]
  },
  {
    title: 'nav.performance',
    icon: 'mdi-chart-line',
    value: 'performance',
    roles: ['owner', 'admin', 'manager'],
    items: [
      { title: 'nav.kpi', icon: 'mdi-target', value: 'kpi', to: '/performance/kpi' },
      { title: 'nav.performanceReview', icon: 'mdi-star', value: 'performance-review', to: '/performance/review' },
      { title: 'nav.selfAssessment', icon: 'mdi-clipboard-account', value: 'self-assessment', to: '/performance/self-assessment', roles: [] },
      { title: 'nav.performanceReports', icon: 'mdi-chart-bar', value: 'performance-reports', to: '/performance/reports' },
    ]
  },
  {
    title: 'nav.recruitment',
    icon: 'mdi-account-search',
    value: 'recruitment',
    roles: ['owner', 'admin'],
    items: [
      { title: 'nav.jobPostings', icon: 'mdi-briefcase-search', value: 'job-postings', to: '/recruitment/jobs' },
      { title: 'nav.applicants', icon: 'mdi-account-multiple-check', value: 'applicants', to: '/recruitment/applicants' },
      { title: 'nav.interviews', icon: 'mdi-calendar-account', value: 'interviews', to: '/recruitment/interviews' },
    ]
  },
  {
    title: 'nav.reports',
    icon: 'mdi-chart-box',
    value: 'reports',
    roles: ['owner', 'admin', 'manager'],
    items: [
      { title: 'nav.analytics', icon: 'mdi-google-analytics', value: 'analytics', to: '/reports' },
      { title: 'nav.attendanceReports', icon: 'mdi-clock-check', value: 'attendance-reports', to: '/reports/attendance' },
      { title: 'nav.payrollReports', icon: 'mdi-cash-multiple', value: 'payroll-reports-list', to: '/reports/payroll' },
      { title: 'nav.leaveReports', icon: 'mdi-calendar-month', value: 'leave-reports', to: '/reports/leave' },
      { title: 'nav.exportData', icon: 'mdi-download', value: 'export-data', to: '/reports/export' },
    ]
  },
  {
    title: 'nav.settings',
    icon: 'mdi-cog',
    value: 'settings',
    roles: ['owner', 'admin'],
    items: [
      { title: 'nav.companySettings', icon: 'mdi-office-building-cog', value: 'company-settings', to: '/settings' },
    ]
  },
]

const filteredMenuItems = computed(() => {
  return menuItems.filter(item => {
    if (!item.roles || item.roles.length === 0) return true
    return authStore.hasRole(item.roles)
  })
})

const filteredMenuGroups = computed(() => {
  return menuGroups
    .filter(group => {
      if (!group.roles || group.roles.length === 0) return true
      return authStore.hasRole(group.roles)
    })
    .map(group => ({
      ...group,
      items: group.items.filter(item => {
        if (!item.roles || item.roles.length === 0) return true
        return authStore.hasRole(item.roles)
      })
    }))
    .filter(group => group.items.length > 0)
})

function toggleTheme() {
  theme.global.name.value = isDark.value ? 'light' : 'dark'
  appStore.setTheme(theme.global.name.value)
}

function changeLocale(newLocale) {
  locale.value = newLocale
  appStore.setLocale(newLocale)
}

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
  appStore.showSnackbar({
    message: 'Berhasil keluar',
    color: 'success'
  })
}

onMounted(() => {
  // Load company data
  companyStore.init()
  
  // Load notifications
  // In real app, fetch from API
})
</script>

<style scoped>
/* Modern Drawer Styles */
.modern-drawer {
  background: linear-gradient(180deg, rgba(var(--v-theme-surface), 0.98) 0%, rgba(var(--v-theme-surface), 1) 100%) !important;
  border-right: 1px solid rgba(var(--v-theme-on-surface), 0.08) !important;
}

.user-profile {
  background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.1) 0%, rgba(var(--v-theme-primary), 0.05) 100%);
  border-radius: 12px;
  margin: 8px;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.user-profile:hover {
  background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.15) 0%, rgba(var(--v-theme-primary), 0.08) 100%);
  transform: translateY(-2px);
}

.user-avatar {
  border: 3px solid rgba(var(--v-theme-primary), 0.2);
  box-shadow: 0 4px 12px rgba(var(--v-theme-primary), 0.15);
  transition: all 0.3s ease;
}

.user-profile:hover .user-avatar {
  box-shadow: 0 6px 20px rgba(var(--v-theme-primary), 0.25);
  transform: scale(1.05);
}

/* Modern Menu Styles */
.modern-menu {
  padding: 8px 12px;
}

.menu-item {
  margin-bottom: 4px;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.menu-item:hover {
  background: rgba(var(--v-theme-primary), 0.08) !important;
  transform: translateX(4px);
}

.menu-item.v-list-item--active {
  background: linear-gradient(90deg, rgba(var(--v-theme-primary), 0.15) 0%, rgba(var(--v-theme-primary), 0.08) 100%) !important;
  border-left: 3px solid rgb(var(--v-theme-primary));
  font-weight: 600;
}

.submenu-item {
  margin-left: 0;
  padding-left: 32px !important;
  font-size: 0.9rem;
}

.menu-group {
  margin-bottom: 8px;
}

.group-activator {
  font-weight: 600;
  margin-bottom: 4px;
}

/* Modern AppBar Styles */
.modern-appbar {
  background: rgba(var(--v-theme-surface), 0.98) !important;
  backdrop-filter: blur(10px);
  border-bottom: 1px solid rgba(var(--v-theme-on-surface), 0.08) !important;
}

.app-logo {
  background: white;
  border: 2px solid rgba(var(--v-theme-on-surface), 0.12);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.search-field {
  background: rgba(var(--v-theme-surface-variant), 0.5);
}

.user-menu-btn {
  border-radius: 24px;
  padding: 4px 12px 4px 4px;
  transition: all 0.3s ease;
}

.user-menu-btn:hover {
  background: rgba(var(--v-theme-primary), 0.08);
}

/* Modern Main Content */
.modern-main {
  background: linear-gradient(180deg, 
    rgba(var(--v-theme-surface), 1) 0%, 
    rgba(var(--v-theme-surface-variant), 0.3) 100%);
  min-height: 100vh;
}

.mobile-main {
  padding-bottom: 65px !important;
}

/* Smooth Transitions */
.v-navigation-drawer {
  transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.v-list-item {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Icon Animations */
@keyframes pulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

.v-badge:has(.v-badge__badge) {
  animation: pulse 2s infinite;
}
</style>
