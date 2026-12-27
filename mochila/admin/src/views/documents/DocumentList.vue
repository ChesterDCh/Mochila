<template>
  <div>
    <div class="header">
      <h1 class="title">{{ labels.plural }}</h1>
      <el-button type="primary" :icon="Plus" @click="openCreate">{{ labels.create }}</el-button>
    </div>

    <p class="hint intro">
      <template v-if="isArchive">
        Sube el compactado ya protegido con contraseña ({{ ACCEPT[type] }}). La contraseña se muestra al usuario junto al botón de
        descarga.
      </template>
      <template v-else>Formatos aceptados: {{ ACCEPT[type] }}. El archivo solo se descarga con la verificación anti-robot.</template>
    </p>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="items" stripe :empty-text="`Aún no hay ${labels.plural.toLowerCase()}.`">
        <el-table-column prop="title" label="Título" min-width="200" show-overflow-tooltip />
        <el-table-column label="Colección" width="170" show-overflow-tooltip>
          <template #default="{ row }">{{ row.collections?.[0]?.name || '—' }}</template>
        </el-table-column>
        <el-table-column label="Archivo" width="150">
          <template #default="{ row }">
            <template v-if="row.media_files?.[0]">
              <el-tag size="small">{{ row.media_files[0].file_format?.toUpperCase() }}</el-tag>
              {{ formatSize(row.media_files[0].file_size) }}
            </template>
            <el-tag v-else size="small" type="warning">Sin archivo</el-tag>
          </template>
        </el-table-column>
        <el-table-column v-if="isArchive" label="Contraseña" width="140" show-overflow-tooltip>
          <template #default="{ row }"><code>{{ row.archive_password || '—' }}</code></template>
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

    <el-dialog v-model="dialogOpen" :title="editing ? `Editar ${labels.singular.toLowerCase()}` : labels.create" width="min(900px, 95vw)">
      <el-form :model="form" label-position="top">
        <el-form-item label="Título" required>
          <el-input v-model="form.title" maxlength="255" />
        </el-form-item>
        <el-form-item label="Descripción">
          <el-input v-model="form.description" type="textarea" :rows="3" maxlength="1000" />
        </el-form-item>
        <el-form-item label="Colección" required>
          <CollectionSelect v-model="form.collection_id" :content-type="type" />
        </el-form-item>
        <el-form-item label="Géneros">
          <el-select v-model="form.genre_ids" multiple placeholder="Opcional" style="width: 100%">
            <el-option v-for="g in genres" :key="g.id" :label="g.name" :value="g.id" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="isArchive" label="Contraseña del compactado">
          <el-input v-model="form.archive_password" :placeholder="defaultPassword ? `Por defecto: ${defaultPassword}` : ''" />
          <p class="hint field-hint">La que usaste al comprimir. Si la dejas vacía se usa la contraseña por defecto.</p>
        </el-form-item>
        <el-form-item label="Portada (opcional)">
          <div class="image-field">
            <img v-if="posterPreview" :src="posterPreview" class="preview" />
            <FilePicker ref="posterInput" accept="image/*" @change="onPosterChange" />
          </div>
        </el-form-item>
        <el-form-item :label="editing?.media_files?.length ? 'Reemplazar archivo' : 'Archivo'" :required="!editing?.media_files?.length">
          <FilePicker ref="fileInput" :accept="ACCEPT[type]" @change="(f) => (selectedFile = f)" />
          <p v-if="editing?.media_files?.[0]" class="hint field-hint">
            Actual: {{ editing.media_files[0].file_format?.toUpperCase() }} · {{ formatSize(editing.media_files[0].file_size) }}
          </p>
        </el-form-item>
        <el-form-item label="Activo">
          <el-switch v-model="form.is_active" />
        </el-form-item>
      </el-form>
      <el-progress v-if="saving && selectedFile" :percentage="uploadProgress" class="progress" />
      <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button :disabled="saving" @click="dialogOpen = false">Cancelar</el-button>
        <el-button type="primary" :loading="saving" @click="save">Guardar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Edit, Plus } from '@element-plus/icons-vue'
import { documentService } from '@/services/documentService'
import { genreService } from '@/services/genreService'
import FilePicker from '@/components/FilePicker.vue'
import CollectionSelect from '@/components/CollectionSelect.vue'

// La misma vista sirve /documentos y /compactados
const props = defineProps({
  type: { type: String, required: true, validator: (v) => ['document', 'archive'].includes(v) },
})

// Deben coincidir con MediaFileController::DOCUMENT_EXTENSIONS en el backend
const ACCEPT = {
  document: '.pdf,.doc,.docx,.odt,.rtf,.txt,.epub,.xls,.xlsx,.ods,.ppt,.pptx,.odp',
  archive: '.zip,.rar,.7z,.tar,.gz,.tgz',
}

const LABELS = {
  document: { plural: 'Documentos', singular: 'Documento', create: 'Nuevo documento' },
  archive: { plural: 'Compactados', singular: 'Compactado', create: 'Nuevo compactado' },
}

const isArchive = computed(() => props.type === 'archive')
const labels = computed(() => LABELS[props.type])

const items = ref([])
const genres = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = ref(15)
const defaultPassword = ref('')

const dialogOpen = ref(false)
const editing = ref(null)
const saving = ref(false)
const uploadProgress = ref(0)
const error = ref('')

const form = reactive({
  title: '',
  description: '',
  collection_id: null,
  genre_ids: [],
  archive_password: '',
  is_active: true,
})
const selectedFile = ref(null)
const fileInput = ref(null)
const posterFile = ref(null)
const posterPreview = ref('')
const posterInput = ref(null)

function formatSize(bytes) {
  if (!bytes) return ''
  const units = ['B', 'KB', 'MB', 'GB']
  let value = Number(bytes)
  let unit = 0
  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024
    unit++
  }
  return `${value.toFixed(unit ? 1 : 0)} ${units[unit]}`
}

const togglingId = ref(null)

async function toggleActive(row, value) {
  togglingId.value = row.id
  try {
    await documentService.setActive(row.id, value)
    row.is_active = value
    ElMessage.success(value ? `${labels.value.singular} activado` : `${labels.value.singular} desactivado`)
  } catch (e) {
    ElMessage.error(e.response?.data?.message || `No se pudo cambiar el estado del ${labels.value.singular.toLowerCase()}.`)
  } finally {
    togglingId.value = null
  }
}

async function load() {
  loading.value = true
  try {
    const result = await documentService.list(props.type, { page: page.value, per_page: perPage.value })
    items.value = result.data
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

function revokePoster() {
  if (posterPreview.value.startsWith('blob:')) URL.revokeObjectURL(posterPreview.value)
}

function resetFiles(posterUrl = '') {
  selectedFile.value = null
  fileInput.value?.clear()
  posterFile.value = null
  revokePoster()
  posterPreview.value = posterUrl
  posterInput.value?.clear()
  uploadProgress.value = 0
  error.value = ''
}

function openCreate() {
  editing.value = null
  Object.assign(form, {
    title: '',
    description: '',
    collection_id: null,
    genre_ids: [],
    archive_password: defaultPassword.value,
    is_active: true,
  })
  resetFiles()
  dialogOpen.value = true
}

function openEdit(row) {
  editing.value = row
  Object.assign(form, {
    title: row.title,
    description: row.description || '',
    collection_id: row.collections?.[0]?.id ?? null,
    genre_ids: row.genres?.map((g) => g.id) || [],
    archive_password: row.archive_password || '',
    is_active: row.is_active,
  })
  resetFiles(row.poster_url || '')
  dialogOpen.value = true
}

function onPosterChange(file) {
  revokePoster()
  posterFile.value = file
  posterPreview.value = file ? URL.createObjectURL(file) : editing.value?.poster_url || ''
}

function errorMessage(e, fallback) {
  const errors = e.response?.data?.errors
  return (errors && Object.values(errors)[0]?.[0]) || e.response?.data?.message || fallback
}

async function save() {
  if (!form.title.trim()) return (error.value = 'El título es obligatorio.')
  if (!form.collection_id) return (error.value = 'Elige la colección a la que pertenece.')
  if (!editing.value?.media_files?.length && !selectedFile.value) return (error.value = 'Selecciona el archivo.')

  saving.value = true
  error.value = ''
  const payload = { ...form, title: form.title.trim(), posterFile: posterFile.value }
  let content = editing.value
  try {
    content = editing.value
      ? await documentService.update(props.type, editing.value.id, payload)
      : await documentService.create(props.type, payload)
  } catch (e) {
    error.value = errorMessage(e, 'No se pudo guardar.')
    saving.value = false
    return
  }

  try {
    if (selectedFile.value) {
      await documentService.uploadFile(content.id, selectedFile.value, { onProgress: (p) => (uploadProgress.value = p) })
    }
    dialogOpen.value = false
    ElMessage.success(`${labels.value.singular} guardado`)
  } catch (e) {
    // El contenido ya existe: se queda abierto en modo edición para reintentar la subida
    editing.value = { ...content, media_files: editing.value?.media_files || [] }
    error.value = errorMessage(e, 'Se guardaron los datos, pero no se pudo subir el archivo.')
  } finally {
    saving.value = false
    await load()
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar "${row.title}"? También se borra su archivo.`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await documentService.remove(row.id)
    await load()
    ElMessage.success(`${labels.value.singular} eliminado`)
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar.')
  }
}

// /documentos ↔ /compactados reutilizan el componente
watch(
  () => props.type,
  () => {
    page.value = 1
    dialogOpen.value = false
    load()
  },
)

onMounted(async () => {
  load()
  genres.value = await genreService.list()
  try {
    defaultPassword.value = (await documentService.config()).default_archive_password || ''
  } catch {
    defaultPassword.value = ''
  }
})

onBeforeUnmount(revokePoster)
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

.hint {
  color: var(--el-text-color-secondary);
  font-size: 0.9rem;
}

.intro {
  margin: -0.6rem 0 1rem;
}

.field-hint {
  margin: 0.3rem 0 0;
  font-size: 0.8rem;
  line-height: 1.3;
}

.image-field {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  min-width: 0;
}

.preview {
  width: 100px;
  height: 140px;
  object-fit: cover;
  border-radius: 4px;
  border: 1px solid var(--border);
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}

.progress,
.form-error {
  margin-top: 0.8rem;
}
</style>
