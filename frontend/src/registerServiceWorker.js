import { Workbox } from 'workbox-window'

if ('serviceWorker' in navigator) {
  const wb = new Workbox('/sw.js')

  wb.addEventListener('installed', (event) => {
    if (event.isUpdate) {
      console.log('New service worker installed')
      // Show update notification
      if (confirm('Versi baru tersedia! Muat ulang aplikasi?')) {
        window.location.reload()
      }
    } else {
      console.log('Service worker installed for the first time')
    }
  })

  wb.addEventListener('activated', (event) => {
    if (!event.isUpdate) {
      console.log('Service worker activated for the first time')
    }
  })

  wb.addEventListener('waiting', () => {
    console.log('A new service worker is waiting to activate')
  })

  wb.addEventListener('controlling', () => {
    console.log('Service worker is controlling the page')
  })

  wb.register()
}

// Push notification setup
export async function requestNotificationPermission() {
  if (!('Notification' in window)) {
    console.log('This browser does not support notifications')
    return false
  }

  if (Notification.permission === 'granted') {
    return true
  }

  if (Notification.permission !== 'denied') {
    const permission = await Notification.requestPermission()
    return permission === 'granted'
  }

  return false
}

export function showNotification(title, options = {}) {
  if (Notification.permission === 'granted') {
    const notification = new Notification(title, {
      icon: '/pwa-192x192.png',
      badge: '/pwa-192x192.png',
      ...options
    })

    notification.onclick = (event) => {
      event.preventDefault()
      window.focus()
      notification.close()
    }
  }
}

// Check if app is installed
export function isAppInstalled() {
  return window.matchMedia('(display-mode: standalone)').matches ||
         window.navigator.standalone === true
}

// Install prompt
let deferredPrompt = null

window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault()
  deferredPrompt = e
})

export async function showInstallPrompt() {
  if (!deferredPrompt) {
    return false
  }

  deferredPrompt.prompt()
  const { outcome } = await deferredPrompt.userChoice
  
  if (outcome === 'accepted') {
    console.log('User accepted the install prompt')
  }
  
  deferredPrompt = null
  return outcome === 'accepted'
}

export function canInstall() {
  return deferredPrompt !== null
}
