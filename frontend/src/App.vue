<template>
  <v-app>
    <router-view />
    
    <!-- Global Snackbar -->
    <v-snackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      :timeout="snackbar.timeout"
      location="top"
    >
      {{ snackbar.message }}
      <template v-slot:actions>
        <v-btn
          variant="text"
          @click="snackbar.show = false"
        >
          {{ $t('common.close') }}
        </v-btn>
      </template>
    </v-snackbar>

    <!-- Update Available Dialog -->
    <v-dialog v-model="updateAvailable" max-width="400" persistent>
      <v-card>
        <v-card-title class="bg-primary">
          <v-icon start>mdi-download</v-icon>
          {{ $t('pwa.updateAvailable') }}
        </v-card-title>
        <v-card-text class="py-4">
          {{ $t('pwa.updateMessage') }}
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn @click="updateAvailable = false">
            {{ $t('common.later') }}
          </v-btn>
          <v-btn color="primary" @click="updateApp">
            {{ $t('pwa.updateNow') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-app>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAppStore } from '@/stores/app'
import { storeToRefs } from 'pinia'

const appStore = useAppStore()
const { snackbar } = storeToRefs(appStore)

const updateAvailable = ref(false)
let registration = null

onMounted(() => {
  // Listen for PWA update
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.ready.then((reg) => {
      registration = reg
      reg.addEventListener('updatefound', () => {
        const newWorker = reg.installing
        newWorker.addEventListener('statechange', () => {
          if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
            updateAvailable.value = true
          }
        })
      })
    })
  }

  // Check for online/offline status
  window.addEventListener('online', () => {
    appStore.showSnackbar({
      message: 'Koneksi internet tersambung',
      color: 'success'
    })
  })

  window.addEventListener('offline', () => {
    appStore.showSnackbar({
      message: 'Mode offline - Data akan tersinkron otomatis saat online',
      color: 'warning',
      timeout: 5000
    })
  })
})

const updateApp = () => {
  updateAvailable.value = false
  if (registration && registration.waiting) {
    registration.waiting.postMessage({ type: 'SKIP_WAITING' })
    window.location.reload()
  }
}
</script>

<style scoped>
/* Add any global styles here */
</style>
