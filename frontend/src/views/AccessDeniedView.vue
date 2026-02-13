<template>
  <v-container class="fill-height" fluid>
    <v-row align="center" justify="center">
      <v-col cols="12" sm="8" md="6" lg="5">
        <v-card class="mx-auto text-center pa-8" elevation="4">
          <v-avatar size="120" color="error" class="mb-6">
            <v-icon size="80" color="white">mdi-lock-alert</v-icon>
          </v-avatar>

          <h1 class="text-h3 font-weight-bold mb-2 text-error">403</h1>
          <h2 class="text-h5 mb-4">{{ $t('accessDenied.title') }}</h2>
          
          <p class="text-body-1 text-medium-emphasis mb-6">
            {{ $t('accessDenied.message') }}
          </p>

          <v-alert
            v-if="requiredPermission"
            type="warning"
            variant="tonal"
            class="mb-6 text-left"
          >
            <div class="text-subtitle-2 font-weight-bold mb-1">
              {{ $t('accessDenied.requiredPermission') }}:
            </div>
            <div class="text-body-2 font-mono">{{ requiredPermission }}</div>
          </v-alert>

          <v-alert
            v-if="userRole"
            type="info"
            variant="tonal"
            class="mb-6 text-left"
          >
            <div class="text-subtitle-2 font-weight-bold mb-1">
              {{ $t('accessDenied.yourRole') }}:
            </div>
            <v-chip size="small" color="primary">{{ userRole }}</v-chip>
          </v-alert>

          <div class="d-flex flex-column gap-3">
            <v-btn
              color="primary"
              size="large"
              variant="flat"
              prepend-icon="mdi-home"
              @click="goHome"
              block
            >
              {{ $t('accessDenied.goHome') }}
            </v-btn>

            <v-btn
              color="grey"
              size="large"
              variant="outlined"
              prepend-icon="mdi-arrow-left"
              @click="goBack"
              block
            >
              {{ $t('accessDenied.goBack') }}
            </v-btn>
          </div>

          <v-divider class="my-6"></v-divider>

          <p class="text-caption text-medium-emphasis">
            {{ $t('accessDenied.contactAdmin') }}
          </p>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { usePermission } from '@/composables/usePermission'

const router = useRouter()
const route = useRoute()
const { userRole } = usePermission()

const requiredPermission = ref(null)

onMounted(() => {
  // Get required permission from route query if available
  requiredPermission.value = route.query.permission || null
})

const goHome = () => {
  router.push('/')
}

const goBack = () => {
  router.go(-1)
}
</script>

<style scoped>
.font-mono {
  font-family: 'Courier New', monospace;
}

.gap-3 {
  gap: 12px;
}
</style>
