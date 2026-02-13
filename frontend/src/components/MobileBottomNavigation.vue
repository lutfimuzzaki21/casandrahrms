<template>
  <v-bottom-navigation
    v-model="activeTab"
    bg-color="surface"
    elevation="8"
    grow
    class="mobile-bottom-nav"
    height="65"
  >
    <v-btn
      v-for="item in mainMenuItems"
      :key="item.value"
      :value="item.value"
      :to="item.to"
      color="primary"
      class="bottom-nav-btn"
    >
      <v-icon size="24">{{ item.icon }}</v-icon>
      <span class="text-caption mt-1">{{ $t(item.title) }}</span>
    </v-btn>

    <!-- More Menu -->
    <v-btn value="more" @click="showMoreMenu = true" color="primary" class="bottom-nav-btn">
      <v-icon size="24">mdi-menu</v-icon>
      <span class="text-caption mt-1">{{ $t('nav.more') }}</span>
    </v-btn>
  </v-bottom-navigation>

  <!-- More Menu Bottom Sheet -->
  <v-bottom-sheet v-model="showMoreMenu" class="mobile-menu-sheet">
    <v-card rounded="t-xl">
      <!-- Header -->
      <div class="pa-4 d-flex align-center bg-primary">
        <v-avatar size="48" color="white" class="mr-3">
          <v-img v-if="user?.avatar" :src="user.avatar"></v-img>
          <span v-else class="text-primary text-h6">{{ user?.full_name?.charAt(0) }}</span>
        </v-avatar>
        <div class="flex-grow-1">
          <div class="text-subtitle-1 font-weight-bold text-white">{{ user?.full_name }}</div>
          <div class="text-caption text-white opacity-80">{{ user?.email }}</div>
        </div>
        <v-btn icon size="small" variant="text" @click="showMoreMenu = false">
          <v-icon color="white">mdi-close</v-icon>
        </v-btn>
      </div>

      <v-divider></v-divider>

      <!-- Menu Items -->
      <v-list class="pa-2">
        <template v-for="(item, index) in moreMenuItems" :key="item.value || item.header || `divider-${index}`">
          <v-list-subheader v-if="item.header" class="text-uppercase text-caption font-weight-bold">
            {{ $t(item.header) }}
          </v-list-subheader>

          <v-divider v-else-if="item.divider" class="my-2"></v-divider>

          <v-list-item
            v-else-if="item.title"
            :to="item.to"
            :prepend-icon="item.icon"
            :title="$t(item.title)"
            :subtitle="item.subtitle ? $t(item.subtitle) : undefined"
            rounded="lg"
            class="mb-1"
            @click="handleMenuClick(item)"
          >
            <template v-if="item.badge" v-slot:append>
              <v-badge :content="item.badge" color="error" inline></v-badge>
            </template>
          </v-list-item>
        </template>
      </v-list>
    </v-card>
  </v-bottom-sheet>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const { t } = useI18n()

const activeTab = ref('dashboard')
const showMoreMenu = ref(false)

const user = computed(() => authStore.user)

// Main bottom navigation items (4 most important)
const mainMenuItems = [
  {
    title: 'nav.dashboard',
    icon: 'mdi-view-dashboard',
    to: '/',
    value: 'dashboard'
  },
  {
    title: 'nav.attendance',
    icon: 'mdi-calendar-clock',
    to: '/attendance',
    value: 'attendance'
  },
  {
    title: 'nav.employees',
    icon: 'mdi-account-group',
    to: '/employees',
    value: 'employees'
  },
  {
    title: 'nav.payroll',
    icon: 'mdi-cash-multiple',
    to: '/payroll',
    value: 'payroll'
  }
]

// More menu items
const moreMenuItems = computed(() => {
  const items = [
    { header: 'nav.main' },
    {
      title: 'nav.profile',
      subtitle: 'nav.view_profile',
      icon: 'mdi-account-circle',
      to: '/profile',
      value: 'profile'
    },
    {
      title: 'nav.leave',
      icon: 'mdi-calendar-remove',
      to: '/leave',
      value: 'leave'
    },
    {
      title: 'nav.payslips',
      icon: 'mdi-file-document',
      to: '/payslips',
      value: 'payslips'
    },
    { divider: true }
  ]

  // Add management items if user has permission
  if (authStore.hasRole(['owner', 'admin'])) {
    items.push({ header: 'nav.management' })
    items.push({
      title: 'nav.departments',
      icon: 'mdi-office-building',
      to: '/departments',
      value: 'departments'
    })
    items.push({
      title: 'nav.positions',
      icon: 'mdi-briefcase',
      to: '/positions',
      value: 'positions'
    })
    items.push({
      title: 'nav.organization',
      icon: 'mdi-sitemap',
      to: '/organization',
      value: 'organization'
    })
    items.push({ divider: true })
  }

  // Settings and logout
  items.push({ header: 'nav.system' })
  items.push({
    title: 'nav.settings',
    icon: 'mdi-cog',
    to: '/settings',
    value: 'settings'
  })
  items.push({
    title: 'auth.logout',
    icon: 'mdi-logout',
    value: 'logout',
    action: 'logout'
  })

  return items
})

const handleMenuClick = (item) => {
  if (item.action === 'logout') {
    handleLogout()
  } else {
    showMoreMenu.value = false
  }
}

const handleLogout = async () => {
  try {
    await authStore.logout()
    router.push('/login')
  } catch (error) {
    console.error('Logout failed:', error)
  }
}
</script>

<style scoped>
.mobile-bottom-nav {
  border-top: 1px solid rgba(var(--v-border-color), 0.12);
  position: fixed !important;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 1000;
}

.bottom-nav-btn {
  height: 65px !important;
  flex-direction: column !important;
  padding: 8px !important;
}

.bottom-nav-btn .v-icon {
  margin-bottom: 2px;
}

.mobile-menu-sheet .v-card {
  max-height: 80vh;
  overflow-y: auto;
}

/* Touch-friendly spacing */
.v-list-item {
  min-height: 56px !important;
}

/* Active state */
.v-btn--active {
  background-color: rgba(var(--v-theme-primary), 0.08) !important;
}
</style>
