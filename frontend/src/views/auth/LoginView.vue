<template>
  <v-app>
    <v-main>
      <v-container fluid class="fill-height pa-0">
        <v-row no-gutters class="fill-height">
          <!-- Left Side - Image/Branding -->
          <v-col
            cols="12"
            md="6"
            class="d-none d-md-flex align-center justify-center bg-gradient"
          >
            <div class="text-center pa-8">
              <v-avatar v-if="companyProfile.logo" size="120" rounded="lg" class="mb-4">
                <v-img :src="`http://localhost:8080/${companyProfile.logo}`" cover></v-img>
              </v-avatar>
              <v-icon v-else size="120" color="white">mdi-briefcase-account</v-icon>
              <h1 class="text-h3 font-weight-bold text-white mt-4">{{ companyProfile.name || appName }}</h1>
              <p class="text-h6 text-white mt-2">Modern Human Resource Management System</p>
              <v-chip class="mt-4" color="white" variant="outlined" prepend-icon="mdi-check-circle">
                GPS Attendance
              </v-chip>
              <v-chip class="mt-4 ml-2" color="white" variant="outlined" prepend-icon="mdi-face-recognition">
                Face Recognition
              </v-chip>
              <v-chip class="mt-4 ml-2" color="white" variant="outlined" prepend-icon="mdi-cellphone">
                PWA Ready
              </v-chip>
            </div>
          </v-col>

          <!-- Right Side - Login Form -->
          <v-col cols="12" md="6" class="d-flex align-center justify-center">
            <v-card
              class="elevation-12 rounded-xl pa-6"
              max-width="450"
              width="100%"
            >
              <div class="text-center mb-6">
                <v-avatar v-if="companyProfile.logo" size="64" rounded="lg" class="mb-2">
                  <v-img :src="`http://localhost:8080/${companyProfile.logo}`" cover></v-img>
                </v-avatar>
                <v-icon v-else size="64" color="primary">mdi-briefcase-account</v-icon>
                <h2 class="text-h4 font-weight-bold mt-2">{{ $t('auth.welcomeBack') }}</h2>
                <p class="text-subtitle-1 text-medium-emphasis">{{ $t('auth.loginSubtitle') }}</p>
              </div>

              <v-form @submit.prevent="handleLogin" ref="formRef">
                <v-text-field
                  v-model="credentials.email"
                  :label="$t('auth.email')"
                  prepend-inner-icon="mdi-email"
                  type="email"
                  variant="outlined"
                  :rules="[rules.required, rules.email]"
                  :disabled="loading"
                  class="mb-2"
                ></v-text-field>

                <v-text-field
                  v-model="credentials.password"
                  :label="$t('auth.password')"
                  :type="showPassword ? 'text' : 'password'"
                  prepend-inner-icon="mdi-lock"
                  :append-inner-icon="showPassword ? 'mdi-eye' : 'mdi-eye-off'"
                  @click:append-inner="showPassword = !showPassword"
                  variant="outlined"
                  :rules="[rules.required]"
                  :disabled="loading"
                  class="mb-2"
                ></v-text-field>

                <div class="d-flex justify-space-between align-center mb-4">
                  <v-checkbox
                    v-model="credentials.remember"
                    :label="$t('auth.rememberMe')"
                    hide-details
                    density="compact"
                    :disabled="loading"
                  ></v-checkbox>

                  <v-btn
                    variant="text"
                    size="small"
                    color="primary"
                    :disabled="loading"
                  >
                    {{ $t('auth.forgotPassword') }}
                  </v-btn>
                </div>

                <v-btn
                  type="submit"
                  color="primary"
                  size="large"
                  block
                  :loading="loading"
                  class="mb-4"
                >
                  {{ $t('auth.login') }}
                </v-btn>

                <v-alert
                  v-if="error"
                  type="error"
                  variant="tonal"
                  closable
                  @click:close="error = ''"
                >
                  {{ error }}
                </v-alert>
              </v-form>

              <v-divider class="my-6"></v-divider>

              <div class="text-center">
                <p class="text-caption text-medium-emphasis">
                  © {{ new Date().getFullYear() }} Moezza Co. All rights reserved.
                </p>
              </div>
            </v-card>
          </v-col>
        </v-row>
      </v-container>
    </v-main>
  </v-app>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useAppStore } from '@/stores/app'
import { useCompanyStore } from '@/stores/company'
import { storeToRefs } from 'pinia'

const router = useRouter()
const authStore = useAuthStore()
const appStore = useAppStore()
const companyStore = useCompanyStore()

const { profile: companyProfile } = storeToRefs(companyStore)

const appName = import.meta.env.VITE_APP_NAME || 'Casandra HRMS'

const formRef = ref(null)
const credentials = ref({
  email: '',
  password: '',
  remember: false
})

const showPassword = ref(false)
const loading = ref(false)
const error = ref('')

const rules = {
  required: (value) => !!value || 'Field ini wajib diisi',
  email: (value) => {
    const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    return pattern.test(value) || 'Email tidak valid'
  }
}

async function handleLogin() {
  const { valid } = await formRef.value.validate()
  
  if (!valid) return

  loading.value = true
  error.value = ''

  try {
    await authStore.login({
      email: credentials.value.email,
      password: credentials.value.password
    })

    appStore.showSnackbar({
      message: 'Berhasil masuk!',
      color: 'success'
    })

    router.push('/')
  } catch (err) {
    error.value = err.response?.data?.message || 'Username atau password salah'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  // Load company profile only (no auth required)
  companyStore.loadProfile()
})
</script>

<style scoped>
.bg-gradient {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.fill-height {
  min-height: 100vh;
}
</style>
