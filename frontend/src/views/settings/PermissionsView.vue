<template>
  <v-container fluid>
    <v-row>
      <v-col cols="12">
        <v-card>
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2">mdi-shield-key</v-icon>
            {{ $t('permissions.title') }}
          </v-card-title>
          
          <v-divider></v-divider>

          <v-card-text>
            <v-alert type="info" variant="tonal" class="mb-4">
              {{ $t('permissions.description') }}
            </v-alert>

            <!-- Role Tabs -->
            <v-tabs v-model="selectedRole" bg-color="primary">
              <v-tab
                v-for="role in roles"
                :key="role.value"
                :value="role.value"
                :disabled="!role.editable"
              >
                <v-icon class="mr-2">{{ getRoleIcon(role.value) }}</v-icon>
                {{ role.label }}
                <v-chip v-if="!role.editable" size="x-small" class="ml-2">Locked</v-chip>
              </v-tab>
            </v-tabs>

            <v-card flat class="mt-4">
              <v-card-text>
                <v-alert v-if="!currentRole?.editable" type="warning" variant="tonal" class="mb-4">
                  {{ $t('permissions.ownerLocked') }}
                </v-alert>

                <div v-if="currentRole?.description" class="text-body-2 text-medium-emphasis mb-4">
                  {{ currentRole.description }}
                </div>

                <!-- Loading State -->
                <v-progress-linear v-if="loading" indeterminate color="primary"></v-progress-linear>

                <!-- Permissions Grid -->
                <div v-else>
                  <v-expansion-panels v-model="expandedPanels" multiple>
                    <v-expansion-panel
                      v-for="(permissions, module) in groupedPermissions"
                      :key="module"
                      :value="module"
                    >
                      <v-expansion-panel-title>
                        <div class="d-flex align-center justify-space-between w-100">
                          <div class="d-flex align-center">
                            <v-icon class="mr-2">{{ getModuleIcon(module) }}</v-icon>
                            <span class="text-h6">{{ $t(`modules.${module}`) }}</span>
                          </div>
                          <v-chip size="small" color="primary">
                            {{ getSelectedCount(module) }} / {{ permissions.length }}
                          </v-chip>
                        </div>
                      </v-expansion-panel-title>

                      <v-expansion-panel-text>
                        <v-row>
                          <v-col
                            v-for="permission in permissions"
                            :key="permission.id"
                            cols="12"
                            sm="6"
                            md="4"
                          >
                            <v-checkbox
                              v-model="selectedPermissions"
                              :value="permission.id"
                              :label="permission.name"
                              :hint="permission.description"
                              persistent-hint
                              :disabled="!currentRole?.editable"
                              hide-details="auto"
                              density="comfortable"
                            ></v-checkbox>
                          </v-col>
                        </v-row>
                      </v-expansion-panel-text>
                    </v-expansion-panel>
                  </v-expansion-panels>
                </div>

                <!-- Action Buttons -->
                <v-card-actions v-if="currentRole?.editable" class="mt-6 px-0">
                  <v-spacer></v-spacer>
                  <v-btn
                    @click="selectAll"
                    prepend-icon="mdi-checkbox-marked"
                    variant="outlined"
                  >
                    Select All
                  </v-btn>
                  <v-btn
                    @click="deselectAll"
                    prepend-icon="mdi-checkbox-blank-outline"
                    variant="outlined"
                  >
                    Deselect All
                  </v-btn>
                  <v-btn
                    @click="savePermissions"
                    :loading="saving"
                    prepend-icon="mdi-content-save"
                    color="primary"
                    variant="flat"
                  >
                    Save Changes
                  </v-btn>
                </v-card-actions>
              </v-card-text>
            </v-card>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Success Snackbar -->
    <v-snackbar v-model="snackbar" :color="snackbarColor" timeout="3000">
      {{ snackbarMessage }}
    </v-snackbar>
  </v-container>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { usePermissionStore } from '@/stores/permission'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const permissionStore = usePermissionStore()

const selectedRole = ref('admin')
const selectedPermissions = ref([])
const expandedPanels = ref([])
const loading = ref(false)
const saving = ref(false)
const snackbar = ref(false)
const snackbarMessage = ref('')
const snackbarColor = ref('success')

const roles = computed(() => permissionStore.roles)
const currentRole = computed(() => 
  roles.value.find(r => r.value === selectedRole.value)
)

const groupedPermissions = computed(() => permissionStore.allPermissions)

const getSelectedCount = (module) => {
  const modulePermissions = groupedPermissions.value[module] || []
  const modulePermissionIds = modulePermissions.map(p => p.id)
  return modulePermissionIds.filter(id => selectedPermissions.value.includes(id)).length
}

const getModuleIcon = (module) => {
  const icons = {
    dashboard: 'mdi-view-dashboard',
    employees: 'mdi-account-group',
    attendance: 'mdi-calendar-check',
    leave: 'mdi-calendar-remove',
    payroll: 'mdi-cash-multiple',
    loans: 'mdi-hand-coin',
    recruitment: 'mdi-account-search',
    reports: 'mdi-chart-box',
    performance: 'mdi-trophy',
    organization: 'mdi-office-building',
    users: 'mdi-account-cog',
    settings: 'mdi-cog'
  }
  return icons[module] || 'mdi-folder'
}

const getRoleIcon = (role) => {
  const icons = {
    owner: 'mdi-crown',
    admin: 'mdi-shield-account',
    manager: 'mdi-account-tie',
    employee: 'mdi-account'
  }
  return icons[role] || 'mdi-account'
}

const selectAll = () => {
  const allIds = []
  Object.values(groupedPermissions.value).forEach(permissions => {
    permissions.forEach(p => allIds.push(p.id))
  })
  selectedPermissions.value = allIds
}

const deselectAll = () => {
  selectedPermissions.value = []
}

const loadRolePermissions = async () => {
  if (!selectedRole.value || selectedRole.value === 'owner') return

  loading.value = true
  try {
    const data = await permissionStore.getPermissionsByRole(selectedRole.value)
    selectedPermissions.value = data.permission_ids || []
  } catch (error) {
    console.error('Failed to load role permissions:', error)
    showSnackbar('Failed to load permissions', 'error')
  } finally {
    loading.value = false
  }
}

const savePermissions = async () => {
  if (!selectedRole.value || selectedRole.value === 'owner') return

  saving.value = true
  try {
    await permissionStore.updateRolePermissions(selectedRole.value, selectedPermissions.value)
    showSnackbar('Permissions updated successfully', 'success')
  } catch (error) {
    console.error('Failed to save permissions:', error)
    showSnackbar(error.response?.data?.message || 'Failed to save permissions', 'error')
  } finally {
    saving.value = false
  }
}

const showSnackbar = (message, color = 'success') => {
  snackbarMessage.value = message
  snackbarColor.value = color
  snackbar.value = true
}

// Watch role change
watch(selectedRole, () => {
  loadRolePermissions()
})

onMounted(async () => {
  // Load roles and all permissions
  loading.value = true
  try {
    await Promise.all([
      permissionStore.loadRoles(),
      permissionStore.loadAllPermissions()
    ])
    
    // Expand all panels by default
    expandedPanels.value = Object.keys(groupedPermissions.value)
    
    // Load initial role permissions
    await loadRolePermissions()
  } catch (error) {
    console.error('Failed to initialize permissions page:', error)
    showSnackbar('Failed to load data', 'error')
  } finally {
    loading.value = false
  }
})
</script>
