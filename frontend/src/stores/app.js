import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useAppStore = defineStore('app', () => {
  const snackbar = ref({
    show: false,
    message: '',
    color: 'info',
    timeout: 3000
  })

  const theme = ref(localStorage.getItem('theme') || 'light')
  const locale = ref(localStorage.getItem('locale') || 'id')

  function showSnackbar(options) {
    snackbar.value = {
      show: true,
      message: options.message || '',
      color: options.color || 'info',
      timeout: options.timeout || 3000
    }
  }

  function setTheme(newTheme) {
    theme.value = newTheme
    localStorage.setItem('theme', newTheme)
  }

  function setLocale(newLocale) {
    locale.value = newLocale
    localStorage.setItem('locale', newLocale)
  }

  return {
    snackbar,
    theme,
    locale,
    showSnackbar,
    setTheme,
    setLocale
  }
})
