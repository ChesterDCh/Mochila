<template>
  <div>
    <div class="header">
      <h1 class="title">Géneros</h1>
      <el-button type="primary" :icon="Plus" @click="openCreate">Nuevo género</el-button>
    </div>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="genres" stripe>
        <el-table-column prop="name" label="Nombre" />
        <el-table-column prop="slug" label="Slug" />
        <el-table-column prop="description" label="Descripción" show-overflow-tooltip />
        <el-table-column label="Contenidos" width="120">
          <template #default="{ row }">{{ row.contents_count }}</template>
        </el-table-column>
        <el-table-column label="Acciones" width="130">
          <template #default="{ row }">
            <el-tooltip content="Editar" placement="top">
              <el-button size="small" :icon="Edit" @click="openEdit(row)" />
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

    <el-dialog v-model="dialogOpen" :title="editing ? 'Editar género' : 'Nuevo género'">
      <el-form :model="form" label-position="top">
        <el-form-item label="Nombre">
          <el-input v-model="form.name" />
        </el-form-item>
        <el-form-item label="Slug (opcional)">
          <el-input v-model="form.slug" />
        </el-form-item>
        <el-form-item label="Descripción">
          <el-input v-model="form.description" type="textarea" :rows="3" />
        </el-form-item>
        <el-form-item label="URL del ícono">
          <el-input v-model="form.icon_url" />
        </el-form-item>
      </el-form>
      <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button @click="dialogOpen = false">Cancelar</el-button>
        <el-button type="primary" :loading="saving" @click="save">Guardar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Edit, Plus } from '@element-plus/icons-vue'
import { genreService } from '@/services/genreService'

const genres = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = ref(15)
const dialogOpen = ref(false)
const saving = ref(false)
const editing = ref(null)
const error = ref('')

const form = reactive({ name: '', slug: '', description: '', icon_url: '' })

async function load() {
  loading.value = true
  try {
    const result = await genreService.listPaginated({ page: page.value, perPage: perPage.value })
    genres.value = result.data
    total.value = result.total
    perPage.value = result.per_page
  } finally {
    loading.value = false
  }
}

function onPageChange(newPage) {
  page.value = newPage
  load()
}

function resetForm() {
  form.name = ''
  form.slug = ''
  form.description = ''
  form.icon_url = ''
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
  form.slug = row.slug
  form.description = row.description
  form.icon_url = row.icon_url
  error.value = ''
  dialogOpen.value = true
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    if (editing.value) {
      await genreService.update(editing.value.id, form)
    } else {
      await genreService.create(form)
    }
    dialogOpen.value = false
    await load()
    ElMessage.success('Género guardado')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar el género.'
  } finally {
    saving.value = false
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar el género "${row.name}"?`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await genreService.remove(row.id)
    await load()
    ElMessage.success('Género eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el género.')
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

.form-error {
  margin-top: 0.5rem;
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}
</style>
