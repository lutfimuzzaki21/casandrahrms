import { createApp } from 'vue'
import { createPinia } from 'pinia'
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate'

import App from './App.vue'
import router from './router'
import vuetify from './plugins/vuetify'
import i18n from './plugins/i18n'

// Import global styles
import './styles/main.scss'
import 'leaflet/dist/leaflet.css'

// Import face-api.js models (will be loaded on demand)
import './utils/faceRecognition'

// Import PWA
import './registerServiceWorker'

const app = createApp(App)

const pinia = createPinia()
pinia.use(piniaPluginPersistedstate)

app.use(pinia)
app.use(router)
app.use(vuetify)
app.use(i18n)

app.mount('#app')
