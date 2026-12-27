<template>
  <div>
    <div class="header">
      <h1 class="title">Usuarios</h1>
      <el-button type="primary" :icon="Plus" @click="openCreate">Nuevo usuario</el-button>
    </div>

    <div class="filters">
      <el-input
        v-model="filters.search"
        placeholder="Buscar por nombre o correo"
        clearable
        class="filter-search"
        @keyup.enter="applyFilters"
        @clear="applyFilters"
      />
      <el-select v-model="filters.role" placeholder="Rol" clearable class="filter-select" @change="applyFilters">
        <el-option label="Administrador" value="administrador" />
        <el-option label="Moderador" value="moderador" />
        <el-option label="Cliente" value="cliente" />
      </el-select>
      <el-select v-model="filters.is_active" placeholder="Estado" clearable class="filter-select" @change="applyFilters">
        <el-option label="Activo" value="1" />
        <el-option label="Inactivo" value="0" />
      </el-select>
      <el-button @click="applyFilters">Buscar</el-button>
    </div>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="users" stripe>
        <el-table-column prop="name" label="Nombre" />
        <el-table-column prop="email" label="Correo" />
        <el-table-column label="Rol" width="150">
          <template #default="{ row }">{{ roleLabel(row) }}</template>
        </el-table-column>
        <el-table-column label="Registro" width="160">
          <template #default="{ row }">
            <div class="origin-tags">
              <el-tag v-for="origin in originsOf(row)" :key="origin.value" :type="origin.type" size="small">
                {{ origin.label }}
              </el-tag>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="Estado" width="130">
          <template #default="{ row }">
            <el-switch
              class="status-switch"
              :model-value="row.is_active"
              :loading="togglingId === row.id"
              inline-prompt
              active-text="Activo"
              inactive-text="Inactivo"
              @change="(value) => toggleActive(row, value)"
            />
          </template>
        </el-table-column>
        <el-table-column label="Acciones" width="180">
          <template #default="{ row }">
            <el-tooltip content="Editar" placement="top">
              <el-button size="small" :icon="Edit" @click="openEdit(row)" />
            </el-tooltip>
            <!-- Las cuentas de Google/Facebook sin contraseña no tienen nada que restablecer -->
            <el-tooltip v-if="row.has_password" content="Enviar enlace de reset" placement="top">
              <el-button size="small" type="warning" :icon="Key" @click="resetPassword(row)" />
            </el-tooltip>
            <el-tooltip content="Eliminar" placement="top">
              <el-button size="small" type="danger" :icon="Delete" @click="remove(row)" />
            </el-tooltip>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <el-pagination
      v-if="total > perPage"
      class="pagination"
      layout="prev, pager, next"
      :total="total"
      :page-size="perPage"
      :current-page="page"
      @current-change="onPageChange"
    />

    <!-- Crear / editar usuario -->
    <el-dialog v-model="dialogOpen" :title="editing ? 'Editar usuario' : 'Nuevo usuario'" width="480px">
      <el-form :model="form" label-position="top">
        <el-form-item label="Nombre">
          <el-input v-model="form.name" />
        </el-form-item>
        <el-form-item label="Correo">
          <el-input v-model="form.email" type="email" />
        </el-form-item>
        <el-form-item v-if="!editing" label="Contraseña">
          <el-input v-model="form.password" type="password" show-password />
        </el-form-item>
        <div class="row">
          <el-form-item v-if="!editingClient" label="Rol">
            <el-select v-model="form.role" style="width: 100%">
              <el-option label="Administrador" value="administrador" />
              <el-option label="Moderador" value="moderador" />
            </el-select>
          </el-form-item>
          <el-form-item label="Activo">
            <el-switch v-model="form.is_active" />
          </el-form-item>
        </div>
      </el-form>
      <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button @click="dialogOpen = false" :disabled="saving">Cancelar</el-button>
        <el-button type="primary" :loading="saving" @click="save">Guardar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Edit, Key, Plus } from '@element-plus/icons-vue'
import { userService } from '@/services/userService'

const users = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = ref(15)

const filters = reactive({
  search: '',
  role: '',
  is_active: '',
})

const dialogOpen = ref(false)
const saving = ref(false)
const editing = ref(null)
const error = ref('')

const form = reactive({
  name: '',
  email: '',
  password: '',
  role: 'moderador',
  is_active: true,
})

const roleLabels = {
  administrador: 'Administrador',
  moderador: 'Moderador',
  cliente: 'Cliente',
}

const providerLabels = {
  google: 'Google',
  facebook: 'Facebook',
}

// «Sitio» si tiene contraseña propia, más una etiqueta por cada red social
// vinculada (una cuenta del sitio puede haberse vinculado luego con Google)
function originsOf(row) {
  const origins = row.has_password ? [{ value: 'site', label: 'Sitio', type: 'info' }] : []
  for (const { provider } of row.social_accounts || []) {
    origins.push({ value: provider, label: providerLabels[provider] || provider, type: 'primary' })
  }
  return origins
}

function roleOf(row) {
  return row.roles?.[0]?.name || 'cliente'
}

function roleLabel(row) {
  const role = roleOf(row)
  return roleLabels[role] || role
}

// El rol de un cliente no se puede cambiar: se oculta el selector y no se envía
const editingClient = computed(() => !!editing.value && roleOf(editing.value) === 'cliente')

async function load() {
  loading.value = true
  try {
    const params = { page: page.value }
    if (filters.search) params.search = filters.search
    if (filters.role) params.role = filters.role
    if (filters.is_active) params.is_active = filters.is_active
    const result = await userService.list(params)
    users.value = result.data
    total.value = result.total
    perPage.value = result.per_page
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  load()
}

function onPageChange(newPage) {
  page.value = newPage
  load()
}

function resetForm() {
  form.name = ''
  form.email = ''
  form.password = ''
  form.role = 'moderador'
  form.is_active = true
  error.value = ''
}

function openCreate() {
  editing.value = null
  resetForm()
  dialogOpen.value = true
}

function openEdit(row) {
  editing.value = row
  form.name = row.name
  form.email = row.email
  form.password = ''
  form.role = row.roles?.[0]?.name === 'administrador' ? 'administrador' : 'moderador'
  form.is_active = row.is_active
  error.value = ''
  dialogOpen.value = true
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    if (editing.value) {
      const { name, email, role, is_active } = form
      const payload = { name, email, is_active }
      if (!editingClient.value) payload.role = role
      await userService.update(editing.value.id, payload)
      ElMessage.success('Usuario actualizado')
    } else {
      await userService.create({ ...form })
      ElMessage.success('Usuario creado')
    }
    dialogOpen.value = false
    await load()
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar el usuario.'
  } finally {
    saving.value = false
  }
}

const togglingId = ref(null)

// El endpoint invierte el estado; se usa el valor que devuelve el backend
async function toggleActive(row) {
  togglingId.value = row.id
  try {
    const user = await userService.toggleStatus(row.id)
    row.is_active = user.is_active
    ElMessage.success(user.is_active ? 'Usuario activado' : 'Usuario desactivado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo actualizar el estado.')
  } finally {
    togglingId.value = null
  }
}

async function resetPassword(row) {
  try {
    await ElMessageBox.confirm(
      `Se enviará a ${row.name} un enlace por correo para que elija una nueva contraseña. ¿Continuar?`,
      'Confirmar',
      { type: 'warning' }
    )
  } catch {
    return
  }
  try {
    await userService.resetPassword(row.id)
    ElMessage.success('Enlace enviado por correo')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo enviar el enlace.')
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar al usuario "${row.name}"?`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await userService.remove(row.id)
    await load()
    ElMessage.success('Usuario eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el usuario.')
  }
}

onMounted(load)
</script>

<style scoped>
.header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 1.2rem;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-bottom: 1rem;
}

.filter-search {
  flex: 1;
  min-width: 220px;
}

.filter-select {
  width: 160px;
}

.row {
  display: flex;
  gap: 1rem;
}

.row .el-form-item {
  flex: 1;
  min-width: 0;
}

.origin-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.3rem;
}

.form-error {
  margin-top: 0.5rem;
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}

@media (max-width: 640px) {
  .row {
    flex-direction: column;
    gap: 0;
  }

  .filter-select {
    width: 100%;
  }
}
</style>
