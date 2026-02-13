<template>
  <v-container fluid>
    <v-row>
      <v-col cols="12">
        <v-card elevation="2">
          <v-card-title class="d-flex align-center pa-4">
            <v-icon icon="mdi-sitemap" class="mr-2" color="primary"></v-icon>
            <span class="text-h5">Struktur Organisasi</span>
            <v-spacer></v-spacer>
            <v-btn-toggle v-model="viewMode" mandatory variant="outlined" divided>
              <v-btn value="chart">
                <v-icon>mdi-chart-tree</v-icon>
                Chart
              </v-btn>
              <v-btn value="list">
                <v-icon>mdi-view-list</v-icon>
                List
              </v-btn>
            </v-btn-toggle>
          </v-card-title>

          <v-divider></v-divider>

          <!-- Chart View -->
          <v-card-text v-if="viewMode === 'chart'" class="pa-6">
            <div class="org-chart-container">
              <!-- Department Cards -->
              <v-row>
                <v-col v-for="dept in departments" :key="dept.id" cols="12" md="6" lg="4">
                  <v-card variant="outlined" class="department-card">
                    <v-card-title class="bg-primary">
                      <div class="d-flex align-center text-white">
                        <v-icon class="mr-2">mdi-office-building</v-icon>
                        {{ dept.name }}
                        <v-spacer></v-spacer>
                        <v-chip size="small" color="white" variant="flat">
                          {{ dept.code }}
                        </v-chip>
                      </div>
                    </v-card-title>

                    <v-card-text class="pa-4">
                      <!-- Manager -->
                      <div v-if="dept.manager_id" class="mb-3">
                        <v-chip color="info" variant="tonal" size="small" class="mb-2">
                          <v-icon start>mdi-account-tie</v-icon>
                          Manager
                        </v-chip>
                        <div class="d-flex align-center mb-3">
                          <v-avatar size="40" color="info" class="mr-3">
                            <span>{{ getManagerInitial(dept.manager_id) }}</span>
                          </v-avatar>
                          <div>
                            <div class="font-weight-bold">{{ getManagerName(dept.manager_id) }}</div>
                            <div class="text-caption text-grey">{{ getManagerPosition(dept.manager_id) }}</div>
                          </div>
                        </div>
                      </div>

                      <v-divider class="my-3"></v-divider>

                      <!-- Employees by Position -->
                      <div v-for="position in getPositionsInDepartment(dept.id)" :key="position.id" class="mb-3">
                        <v-chip color="primary" variant="tonal" size="small" class="mb-2">
                          <v-icon start>mdi-briefcase</v-icon>
                          {{ position.name }}
                        </v-chip>
                        
                        <div v-for="employee in getEmployeesByDeptAndPosition(dept.id, position.id)" 
                             :key="employee.id" 
                             class="employee-item d-flex align-center mb-2">
                          <v-avatar size="32" color="primary" class="mr-2">
                            <v-img v-if="employee.avatar" :src="`http://localhost:8080/${employee.avatar}`"></v-img>
                            <span v-else class="text-caption">{{ employee.full_name?.charAt(0) }}</span>
                          </v-avatar>
                          <div class="flex-grow-1">
                            <div class="text-body-2">{{ employee.full_name }}</div>
                            <div class="text-caption text-grey">{{ employee.nip }}</div>
                          </div>
                          <v-btn 
                            icon="mdi-eye" 
                            size="x-small" 
                            variant="text"
                            @click="$router.push(`/employees/${employee.id}`)"
                          ></v-btn>
                        </div>

                        <div v-if="getEmployeesByDeptAndPosition(dept.id, position.id).length === 0" 
                             class="text-caption text-grey ml-10">
                          Tidak ada karyawan
                        </div>
                      </div>

                      <!-- Total employees -->
                      <v-divider class="my-3"></v-divider>
                      <div class="text-center">
                        <v-chip color="success" variant="flat" size="small">
                          <v-icon start>mdi-account-group</v-icon>
                          {{ getEmployeesInDepartment(dept.id).length }} Karyawan
                        </v-chip>
                      </div>
                    </v-card-text>
                  </v-card>
                </v-col>
              </v-row>
            </div>
          </v-card-text>

          <!-- List View -->
          <v-card-text v-else class="pa-6">
            <v-data-table
              :headers="headers"
              :items="allEmployees"
              :loading="loading"
              class="elevation-1"
            >
              <template v-slot:item.full_name="{ item }">
                <div class="d-flex align-center py-2">
                  <v-avatar size="40" color="primary" class="mr-3">
                    <v-img v-if="item.avatar" :src="`http://localhost:8080/${item.avatar}`"></v-img>
                    <span v-else>{{ item.full_name?.charAt(0) }}</span>
                  </v-avatar>
                  <div>
                    <div class="font-weight-bold">{{ item.full_name }}</div>
                    <div class="text-caption text-grey">{{ item.nip }}</div>
                  </div>
                </div>
              </template>

              <template v-slot:item.department="{ item }">
                <v-chip color="primary" size="small" variant="tonal">
                  {{ item.department_name || '-' }}
                </v-chip>
              </template>

              <template v-slot:item.position="{ item }">
                <v-chip color="info" size="small" variant="tonal">
                  {{ item.position_name || '-' }}
                </v-chip>
              </template>

              <template v-slot:item.role="{ item }">
                <v-chip :color="getRoleColor(item.role)" size="small" variant="flat">
                  {{ getRoleText(item.role) }}
                </v-chip>
              </template>

              <template v-slot:item.actions="{ item }">
                <v-btn
                  icon="mdi-eye"
                  size="small"
                  variant="text"
                  color="primary"
                  @click="$router.push(`/employees/${item.id}`)"
                ></v-btn>
              </template>
            </v-data-table>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Snackbar -->
    <v-snackbar v-model="snackbar" :color="snackbarColor" timeout="3000">
      {{ snackbarText }}
    </v-snackbar>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'

const viewMode = ref('chart')
const loading = ref(false)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const departments = ref([])
const positions = ref([])
const employees = ref([])
const users = ref([])

const headers = [
  { title: 'Nama', key: 'full_name', sortable: true },
  { title: 'Departemen', key: 'department', sortable: true },
  { title: 'Jabatan', key: 'position', sortable: true },
  { title: 'Role', key: 'role', sortable: true },
  { title: 'Aksi', key: 'actions', sortable: false, align: 'center' }
]

const allEmployees = computed(() => {
  return employees.value.map(emp => {
    const user = users.value.find(u => u.id === emp.user_id)
    return {
      ...emp,
      ...user,
      id: emp.id // Use employee id for detail view
    }
  })
})

const loadDepartments = async () => {
  try {
    const response = await api.get('/departments')
    departments.value = response.data.data || []
  } catch (error) {
    console.error('Error loading departments:', error)
  }
}

const loadPositions = async () => {
  try {
    const response = await api.get('/positions')
    positions.value = response.data.data || []
  } catch (error) {
    console.error('Error loading positions:', error)
  }
}

const loadEmployees = async () => {
  loading.value = true
  try {
    const response = await api.get('/employees')
    employees.value = response.data.data || []
  } catch (error) {
    console.error('Error loading employees:', error)
    showSnackbar('Gagal memuat data karyawan', 'error')
  } finally {
    loading.value = false
  }
}

const loadUsers = async () => {
  try {
    const response = await api.get('/users')
    users.value = response.data.data || []
  } catch (error) {
    console.error('Error loading users:', error)
  }
}

const getPositionsInDepartment = (deptId) => {
  const empPositionIds = employees.value
    .filter(e => e.department_id === deptId)
    .map(e => e.position_id)
  return positions.value.filter(p => empPositionIds.includes(p.id))
}

const getEmployeesByDeptAndPosition = (deptId, positionId) => {
  return allEmployees.value.filter(e => 
    e.department_id === deptId && e.position_id === positionId
  )
}

const getEmployeesInDepartment = (deptId) => {
  return allEmployees.value.filter(e => e.department_id === deptId)
}

const getManagerName = (managerId) => {
  const manager = users.value.find(u => u.id === managerId)
  return manager ? manager.full_name : '-'
}

const getManagerInitial = (managerId) => {
  const manager = users.value.find(u => u.id === managerId)
  return manager ? manager.full_name.charAt(0) : 'M'
}

const getManagerPosition = (managerId) => {
  const employee = employees.value.find(e => e.user_id === managerId)
  if (!employee) return '-'
  const position = positions.value.find(p => p.id === employee.position_id)
  return position ? position.name : '-'
}

const getRoleColor = (role) => {
  const colors = {
    owner: 'purple',
    admin: 'indigo',
    manager: 'blue',
    employee: 'teal'
  }
  return colors[role] || 'grey'
}

const getRoleText = (role) => {
  const texts = {
    owner: 'Owner',
    admin: 'Admin',
    manager: 'Manager',
    employee: 'Employee'
  }
  return texts[role] || role
}

const showSnackbar = (text, color = 'success') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

onMounted(() => {
  loadDepartments()
  loadPositions()
  loadUsers()
  loadEmployees()
})
</script>

<style scoped>
.org-chart-container {
  min-height: 400px;
}

.department-card {
  transition: all 0.3s ease;
}

.department-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0,0,0,0.15);
}

.employee-item {
  padding: 4px 8px;
  border-radius: 8px;
  transition: background-color 0.2s;
}

.employee-item:hover {
  background-color: rgba(var(--v-theme-primary), 0.05);
}
</style>
