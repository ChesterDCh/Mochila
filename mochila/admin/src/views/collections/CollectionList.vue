<template>
  <div>
    <div class="header">
      <h1 class="title">Colecciones</h1>
      <el-button type="primary" :icon="Plus" @click="openCreate">Nueva colección</el-button>
    </div>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="collections" stripe>
        <el-table-column prop="name" label="Nombre" show-overflow-tooltip />
        <el-table-column label="Tipo" width="160">
          <template #default="{ row }">{{ typeLabel(row.content_types) }}</template>
        </el-table-column>
        <el-table-column label="Contenidos" width="110">
          <template #default="{ row }">{{ row.contents_count }}</template>
        </el-table-column>
        <el-table-column label="Visitas" width="100" align="right">
          <template #default="{ row }">{{ (row.views_count ?? 0).toLocaleString() }}</template>
        </el-table-column>
        <el-table-column label="Estado" width="140">
          <template #default="{ row }">
            <el-switch
              class="status-switch"
              :model-value="row.is_active"
              :loading="togglingId === row.id"
              inline-prompt
              active-text="Activa"
              inactive-text="Inactiva"
              @change="(value) => toggleActive(row, value)"
            />
          </template>
        </el-table-column>
        <el-table-column label="Acciones" width="180">
          <template #default="{ row }">
            <el-tooltip content="Editar" placement="top">
              <el-button size="small" :icon="Edit" @click="openEdit(row)" />
            </el-tooltip>
            <el-tooltip content="Contenido" placement="top">
              <el-button size="small" type="primary" :icon="FolderOpened" @click="openContent(row)" />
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

    <!-- Crear / editar colección -->
    <el-dialog v-model="dialogOpen" :title="editing ? 'Editar colección' : 'Nueva colección'" width="560px">
      <el-form :model="form" label-position="top">
        <el-form-item label="Nombre">
          <el-input v-model="form.name" />
        </el-form-item>
        <el-form-item label="Descripción">
          <el-input v-model="form.description" type="textarea" :rows="3" />
        </el-form-item>
        <div class="row">
          <el-form-item label="Tipo de contenido">
            <el-select
              v-model="form.content_types"
              multiple
              clearable
              collapse-tags
              collapse-tags-tooltip
              placeholder="Mixta (todas)"
              style="width: 100%"
            >
              <el-option label="Películas" value="movie" />
              <el-option label="Series" value="serie" />
              <el-option label="Música" value="music" />
              <el-option label="Documentos" value="document" />
              <el-option label="Compactados" value="archive" />
            </el-select>
          </el-form-item>
          <el-form-item label="Posición">
            <el-input-number v-model="form.position" :min="1" style="width: 100%" />
          </el-form-item>
        </div>
        <div class="row">
          <el-form-item label="Imagen">
            <div class="image-field">
              <img v-if="imagePreview" :src="imagePreview" class="preview" />
              <FilePicker ref="imageInput" accept="image/*" @change="(file) => onImageChange(file, 'image')" />
            </div>
          </el-form-item>
          <el-form-item label="Banner">
            <div class="image-field">
              <img v-if="bannerPreview" :src="bannerPreview" class="preview preview-wide" />
              <FilePicker ref="bannerInput" accept="image/*" @change="(file) => onImageChange(file, 'banner')" />
            </div>
          </el-form-item>
        </div>
        <el-form-item label="Activa">
          <el-switch v-model="form.is_active" />
        </el-form-item>
      </el-form>
      <el-progress v-if="saving" :percentage="saveProgress" class="progress" />
      <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button @click="dialogOpen = false" :disabled="saving">Cancelar</el-button>
        <el-button type="primary" :loading="saving" @click="save">Guardar</el-button>
      </template>
    </el-dialog>

    <!-- Gestionar contenido -->
    <el-dialog v-model="contentDialogOpen" :title="`Contenido de ${contentCollection?.name || ''}`" width="600px">
      <div class="table-scroll">
        <el-table :data="collectionContents" v-loading="loadingContent" size="small">
          <el-table-column label="#" width="50">
            <template #default="{ $index }">{{ $index + 1 }}</template>
          </el-table-column>
          <el-table-column prop="title" label="Título" show-overflow-tooltip />
          <el-table-column label="Tipo" width="90">
            <template #default="{ row }">{{ contentTypeLabels[row.type] || row.type }}</template>
          </el-table-column>
          <el-table-column label="Acciones" width="160">
            <template #default="{ row, $index }">
              <el-tooltip content="Subir" placement="top">
                <el-button size="small" :icon="Top" :disabled="$index === 0" @click="moveContent($index, -1)" />
              </el-tooltip>
              <el-tooltip content="Bajar" placement="top">
                <el-button
                  size="small"
                  :icon="Bottom"
                  :disabled="$index === collectionContents.length - 1"
                  @click="moveContent($index, 1)"
                />
              </el-tooltip>
              <el-tooltip content="Quitar" placement="top">
                <el-button size="small" type="danger" :icon="Close" @click="removeContentFromCollection(row)" />
              </el-tooltip>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <el-empty v-if="!loadingContent && !collectionContents.length" description="Esta colección no tiene contenido todavía" />

      <div class="upload-box">
        <el-form-item :label="`Agregar contenido (${typeLabel(contentCollection?.content_types)})`">
          <el-select
            v-model="selectedContentToAdd"
            filterable
            placeholder="Busca por título"
            style="width: 100%"
            :loading="loadingAvailable"
          >
            <el-option v-for="c in availableContents" :key="c.id" :label="c.title" :value="c.id">
              <span>{{ c.title }}</span>
              <span class="option-type">{{ contentTypeLabels[c.type] || c.type }}</span>
            </el-option>
          </el-select>
        </el-form-item>
        <el-button type="primary" :icon="Plus" :disabled="!selectedContentToAdd" :loading="addingContent" @click="addContentToCollection">
          Agregar
        </el-button>
      </div>

      <template #footer>
        <el-button @click="contentDialogOpen = false">Cerrar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { onMounted, onBeforeUnmount, reactive, ref, computed } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Bottom, Close, Delete, Edit, FolderOpened, Plus, Top } from '@element-plus/icons-vue'
import { collectionService } from '@/services/collectionService'
import { contentService } from '@/services/contentService'
import FilePicker from '@/components/FilePicker.vue'

const typeLabels = { movie: 'Películas', serie: 'Series', music: 'Música', document: 'Documentos', archive: 'Compactados' }
// Tipo de cada contenido (contents.type) en singular, para el buscador y la tabla.
const contentTypeLabels = { movie: 'Película', serie: 'Serie', music: 'Canción', album: 'Álbum', document: 'Documento', archive: 'Compactado' }
// Tipos de contenido que entran en cada tipo de colección; la sección Música
// incluye canciones sueltas y álbumes. Colección mixta = todos.
const contentTypesByCollectionType = {
  movie: ['movie'],
  serie: ['serie'],
  music: ['music', 'album'],
  document: ['document'],
  archive: ['archive'],
}
const ALL_CONTENT_TYPES = ['movie', 'serie', 'music', 'album', 'document', 'archive']

function contentTypesFor(collection) {
  const types = collection?.content_types
  if (!types?.length) return ALL_CONTENT_TYPES
  return [...new Set(types.flatMap((t) => contentTypesByCollectionType[t] || []))]
}
function typeLabel(types) {
  if (!types?.length) return 'Mixta'
  return types.map((t) => typeLabels[t] || t).join(', ')
}

const collections = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = ref(15)

const dialogOpen = ref(false)
const saving = ref(false)
const saveProgress = ref(0)
const editing = ref(null)
const error = ref('')

const form = reactive({
  name: '',
  description: '',
  content_types: [],
  position: null,
  is_active: true,
})

const imageFile = ref(null)
const bannerFile = ref(null)
const imagePreview = ref('')
const bannerPreview = ref('')
const imageInput = ref(null)
const bannerInput = ref(null)

const contentDialogOpen = ref(false)
const contentCollection = ref(null)
const collectionContents = ref([])
const loadingContent = ref(false)
const allContents = ref([])
const loadingAvailable = ref(false)
const selectedContentToAdd = ref(null)
const addingContent = ref(false)

const availableContents = computed(() => {
  const usedIds = new Set(collectionContents.value.map((c) => c.id))
  return allContents.value.filter((c) => !usedIds.has(c.id))
})

async function load() {
  loading.value = true
  try {
    const result = await collectionService.list({ page: page.value, per_page: perPage.value })
    collections.value = result.data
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

function revokePreviews() {
  if (imagePreview.value) URL.revokeObjectURL(imagePreview.value)
  if (bannerPreview.value) URL.revokeObjectURL(bannerPreview.value)
}

function resetForm() {
  form.name = ''
  form.description = ''
  form.content_types = []
  form.position = null
  form.is_active = true
  error.value = ''
  saveProgress.value = 0
  imageFile.value = null
  bannerFile.value = null
  revokePreviews()
  imagePreview.value = ''
  bannerPreview.value = ''
  imageInput.value?.clear()
  bannerInput.value?.clear()
}

function openCreate() {
  editing.value = null
  resetForm()
  dialogOpen.value = true
}

function openEdit(row) {
  editing.value = row
  form.name = row.name
  form.description = row.description
  form.content_types = [...(row.content_types || [])]
  form.position = row.position
  form.is_active = row.is_active
  error.value = ''
  saveProgress.value = 0
  imageFile.value = null
  bannerFile.value = null
  revokePreviews()
  imagePreview.value = row.image_url || ''
  bannerPreview.value = row.banner_url || ''
  imageInput.value?.clear()
  bannerInput.value?.clear()
  dialogOpen.value = true
}

function onImageChange(file, kind) {
  if (!file) return
  if (kind === 'image') {
    imageFile.value = file
    if (imagePreview.value) URL.revokeObjectURL(imagePreview.value)
    imagePreview.value = URL.createObjectURL(file)
  } else {
    bannerFile.value = file
    if (bannerPreview.value) URL.revokeObjectURL(bannerPreview.value)
    bannerPreview.value = URL.createObjectURL(file)
  }
}

async function save() {
  saving.value = true
  saveProgress.value = 0
  error.value = ''
  const payload = { ...form, imageFile: imageFile.value, bannerFile: bannerFile.value }
  try {
    const onProgress = (pct) => (saveProgress.value = pct)
    if (editing.value) {
      await collectionService.update(editing.value.id, payload, { onProgress })
    } else {
      await collectionService.create(payload, { onProgress })
    }
    dialogOpen.value = false
    await load()
    ElMessage.success('Colección guardada')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar la colección.'
  } finally {
    saving.value = false
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar la colección "${row.name}"?`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await collectionService.remove(row.id)
    await load()
    ElMessage.success('Colección eliminada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar la colección.')
  }
}

async function openContent(row) {
  contentCollection.value = row
  selectedContentToAdd.value = null
  allContents.value = []
  contentDialogOpen.value = true
  await Promise.all([loadCollectionContents(), loadAvailableContents()])
}

async function loadCollectionContents() {
  loadingContent.value = true
  try {
    // El detalle público es por slug (GET /collections/{slug}); las demás
    // acciones de esta colección (add/remove/reorder-content) siguen por id.
    const detail = await collectionService.show(contentCollection.value.slug)
    collectionContents.value = detail.contents || []
  } finally {
    loadingContent.value = false
  }
}

// Se recarga en cada apertura: depende de los tipos de la colección abierta.
async function loadAvailableContents() {
  loadingAvailable.value = true
  try {
    const result = await contentService.list({ type: undefined, types: contentTypesFor(contentCollection.value), per_page: 200 })
    allContents.value = result.data
  } finally {
    loadingAvailable.value = false
  }
}

const togglingId = ref(null)

async function toggleActive(row, value) {
  togglingId.value = row.id
  try {
    await collectionService.setActive(row.id, value)
    row.is_active = value
    ElMessage.success(value ? 'Colección activada' : 'Colección desactivada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo cambiar el estado de la colección.')
  } finally {
    togglingId.value = null
  }
}

async function addContentToCollection() {
  if (!selectedContentToAdd.value) return
  addingContent.value = true
  try {
    await collectionService.addContent(contentCollection.value.id, selectedContentToAdd.value)
    selectedContentToAdd.value = null
    await loadCollectionContents()
    await load()
    // Cada contenido va en una sola colección: si estaba en otra, se movió a esta
    ElMessage.success('Contenido agregado (si estaba en otra colección, se movió a esta)')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo agregar el contenido.')
  } finally {
    addingContent.value = false
  }
}

async function removeContentFromCollection(row) {
  try {
    await ElMessageBox.confirm(`¿Quitar "${row.title}" de la colección?`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await collectionService.removeContent(contentCollection.value.id, row.id)
    await loadCollectionContents()
    await load()
    ElMessage.success('Contenido removido')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo remover el contenido.')
  }
}

async function moveContent(index, delta) {
  const target = index + delta
  if (target < 0 || target >= collectionContents.value.length) return

  const items = [...collectionContents.value]
  ;[items[index], items[target]] = [items[target], items[index]]
  collectionContents.value = items

  const payload = items.map((c, idx) => ({ content_id: c.id, position: idx + 1 }))
  try {
    await collectionService.reorderContent(contentCollection.value.id, payload)
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo reordenar.')
    await loadCollectionContents()
  }
}

onMounted(load)
onBeforeUnmount(revokePreviews)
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

.row {
  display: flex;
  gap: 1rem;
}

.row .el-form-item {
  flex: 1;
  min-width: 0;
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

.preview-wide {
  width: 100%;
  height: 80px;
}

.form-error {
  margin-top: 0.5rem;
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}

.upload-box {
  border-top: 1px solid var(--border);
  padding-top: 1rem;
  margin-top: 1rem;
}

.option-type {
  float: right;
  margin-left: 1rem;
  color: var(--el-text-color-secondary);
  font-size: 0.85em;
}

.progress {
  margin: 0.8rem 0;
}

@media (max-width: 640px) {
  .row {
    flex-direction: column;
    gap: 0;
  }
}
</style>
