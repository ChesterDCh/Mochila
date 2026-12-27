<template>
  <div>
    <div class="header">
      <h1 class="title">Películas</h1>
      <el-button type="primary" :icon="Plus" @click="openCreate">Nueva película</el-button>
    </div>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="movies" stripe>
        <el-table-column prop="title" label="Título" show-overflow-tooltip />
        <el-table-column label="Géneros" width="220">
          <template #default="{ row }">{{ genreNames(row) }}</template>
        </el-table-column>
        <el-table-column label="Colección" width="170" show-overflow-tooltip>
          <template #default="{ row }">{{ row.collections?.[0]?.name || '—' }}</template>
        </el-table-column>
        <el-table-column prop="release_year" label="Año" width="90" />
        <el-table-column label="Creado por" width="150">
          <template #default="{ row }">{{ row.created_by || row.creator?.name || '—' }}</template>
        </el-table-column>
        <el-table-column label="Video" width="130">
          <template #default="{ row }">
            <el-tag :type="row.media_files_count ? 'success' : 'info'">
              {{ row.media_files_count ? 'Con video' : 'Sin video' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="Reacciones" width="130">
          <template #default="{ row }">
            <ReactionCounts :likes="row.likes_count" :dislikes="row.dislikes_count" />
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
        <el-table-column label="Acciones" width="220">
          <template #default="{ row }">
            <el-tooltip content="Editar" placement="top">
              <el-button size="small" :icon="Edit" @click="openEdit(row)" />
            </el-tooltip>
            <el-tooltip content="Video" placement="top">
              <el-button size="small" type="primary" :icon="VideoCamera" @click="openVideo(row)" />
            </el-tooltip>
            <el-tooltip content="Ver" placement="top">
              <el-button size="small" type="success" :icon="VideoPlay" :disabled="!row.media_files_count" @click="openPlayer(row)" />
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

    <!-- Crear / editar película -->
    <el-dialog v-model="dialogOpen" :title="editing ? 'Editar película' : 'Nueva película'" width="900px">
      <el-form :model="form" label-position="top">
        <el-form-item label="Título">
          <el-input v-model="form.title" />
        </el-form-item>
        <el-form-item label="Descripción">
          <el-input v-model="form.description" type="textarea" :rows="3" />
        </el-form-item>
        <el-form-item label="Colección" required>
          <CollectionSelect v-model="form.collection_id" content-type="movie" />
        </el-form-item>
        <el-form-item label="Géneros">
          <el-select v-model="form.genre_ids" multiple placeholder="Selecciona uno o varios géneros" style="width: 100%">
            <el-option v-for="g in genres" :key="g.id" :label="g.name" :value="g.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="Año de estreno">
          <el-input-number v-model="form.release_year" :min="1900" :max="2100" style="width: 100%" />
        </el-form-item>
        <el-form-item label="Banner" required>
          <div class="image-field">
            <img v-if="backdropPreview" :src="backdropPreview" class="preview preview-wide" />
            <FilePicker ref="backdropInput" accept="image/*" @change="onBackdropChange" />
          </div>
        </el-form-item>
        <el-form-item label="Activo">
          <el-switch v-model="form.is_active" />
        </el-form-item>
        <AdContentFields v-model:ads-enabled="form.ads_enabled" v-model:ad-id="form.ad_id" />
      </el-form>
      <el-progress v-if="saving" :percentage="saveProgress" class="progress" />
      <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button @click="dialogOpen = false" :disabled="saving">Cancelar</el-button>
        <el-button type="primary" :loading="saving" @click="save">Guardar</el-button>
      </template>
    </el-dialog>

    <!-- Gestionar video -->
    <el-dialog v-model="videoDialogOpen" :title="`Video de ${videoMovie?.title || ''}`" width="560px">
      <div class="table-scroll">
        <el-table :data="mediaFiles" v-loading="loadingMedia" size="small" class="media-table">
          <el-table-column prop="quality" label="Calidad" width="100" />
          <el-table-column prop="file_format" label="Formato" width="90" />
          <el-table-column label="Tamaño" width="100">
            <template #default="{ row }">{{ formatSize(row.file_size) }}</template>
          </el-table-column>
          <el-table-column label="Estado" width="110">
            <template #default="{ row }">
              <el-tag size="small" :type="row.status === 'completed' ? 'success' : 'warning'">
                {{ row.status }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="HLS" width="110">
            <template #default="{ row }">
              <el-tag size="small" :type="hlsTagType(row.hls_status)">{{ hlsLabel(row.hls_status) }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="Acciones">
            <template #default="{ row }">
              <el-link v-if="row.url" :href="row.url" target="_blank" class="link">Ver</el-link>
              <el-tooltip v-if="canRetryHls(row)" content="Reintentar conversión" placement="top">
                <el-button size="small" type="warning" :icon="RefreshRight" @click="retryHls(row)" />
              </el-tooltip>
              <el-tooltip content="Eliminar" placement="top">
                <el-button size="small" type="danger" :icon="Delete" @click="deleteVideo(row)" />
              </el-tooltip>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <el-empty v-if="!loadingMedia && !mediaFiles.length" description="Este contenido no tiene video todavía" />

      <div class="upload-box">
        <el-alert
          v-if="currentVideo"
          title="Una película solo puede tener un video. El archivo que elijas reemplazará al actual."
          type="info"
          show-icon
          :closable="false"
          class="form-error"
        />
        <el-form-item v-if="!currentVideo" label="Calidad">
          <el-select v-model="uploadQuality" style="width: 100%">
            <el-option v-for="q in qualities" :key="q" :label="q" :value="q" />
          </el-select>
        </el-form-item>
        <FilePicker ref="fileInput" accept="video/*" @change="onFileChange" />
        <p class="upload-hint">Resolución máxima: 480p. Se publica en 480p, 360p, 240p y 144p.</p>
        <el-progress v-if="uploading" :percentage="uploadProgress" class="progress" />
        <el-alert v-if="uploadError" :title="uploadError" type="error" show-icon :closable="false" class="form-error" />
        <el-button type="primary" :icon="Upload" :loading="uploading" :disabled="!selectedFile" @click="doUpload" class="upload-btn">
          {{ currentVideo ? 'Reemplazar video' : 'Subir video' }}
        </el-button>
      </div>

      <h3 class="section-title">Subtítulos</h3>
      <div class="table-scroll">
        <el-table :data="subtitles" v-loading="loadingSubtitles" size="small" class="media-table">
          <el-table-column prop="language" label="Idioma" width="90" />
          <el-table-column prop="format" label="Formato" width="90" />
          <el-table-column label="Predeterminado" width="130">
            <template #default="{ row }">
              <el-tag v-if="row.is_default" size="small" type="success">Sí</el-tag>
              <el-button v-else size="small" :icon="Check" @click="makeDefaultSubtitle(row)">Hacer predeterminado</el-button>
            </template>
          </el-table-column>
          <el-table-column label="Acciones">
            <template #default="{ row }">
              <el-link v-if="row.url" :href="row.url" target="_blank" class="link">Ver</el-link>
              <el-tooltip content="Eliminar" placement="top">
                <el-button size="small" type="danger" :icon="Delete" @click="deleteSubtitle(row)" />
              </el-tooltip>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <el-empty v-if="!loadingSubtitles && !subtitles.length" description="Este contenido no tiene subtítulos todavía" />

      <div class="upload-box">
        <div class="row">
          <el-form-item label="Idioma (ej. es, en)">
            <el-input v-model="subtitleLanguage" maxlength="10" placeholder="es" />
          </el-form-item>
          <el-form-item label="Predeterminado">
            <el-switch v-model="subtitleIsDefault" />
          </el-form-item>
        </div>
        <FilePicker ref="subtitleInput" accept=".srt,.vtt,.ass,.ssa,.txt" @change="onSubtitleFileChange" />
        <el-progress v-if="uploadingSubtitle" :percentage="subtitleProgress" class="progress" />
        <el-alert v-if="subtitleError" :title="subtitleError" type="error" show-icon :closable="false" class="form-error" />
        <el-button
          type="primary"
          :icon="Upload"
          :loading="uploadingSubtitle"
          :disabled="!selectedSubtitleFile || !subtitleLanguage"
          @click="doUploadSubtitle"
          class="upload-btn"
        >
          Subir subtítulo
        </el-button>
      </div>

      <template #footer>
        <el-button @click="videoDialogOpen = false">Cerrar</el-button>
      </template>
    </el-dialog>

    <!-- Ver película -->
    <el-dialog
      v-model="playerDialogOpen"
      :title="`Ver ${playerMovie?.title || ''}`"
      width="720px"
      @close="stopPlayer"
      v-loading="loadingPlayer"
    >
      <video v-if="playerUrl" :src="playerUrl" controls autoplay class="player">
        <track
          v-for="t in playerSubtitles"
          :key="t.id"
          kind="subtitles"
          :src="t.url"
          :srclang="t.language"
          :label="t.language"
          :default="t.is_default"
        />
      </video>
      <el-empty v-else-if="!loadingPlayer" description="Esta película no tiene video disponible" />
      <p v-if="playerSubtitlesNote" class="subtitle-note">{{ playerSubtitlesNote }}</p>
      <template #footer>
        <el-button @click="playerDialogOpen = false">Cerrar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Check, Delete, Edit, Plus, RefreshRight, Upload, VideoCamera, VideoPlay } from '@element-plus/icons-vue'
import { contentService } from '@/services/contentService'
import { genreService } from '@/services/genreService'
import FilePicker from '@/components/FilePicker.vue'
import CollectionSelect from '@/components/CollectionSelect.vue'
import AdContentFields from '@/components/AdContentFields.vue'
import ReactionCounts from '@/components/ReactionCounts.vue'

const qualities = ['480p', '360p', '240p', '144p']

const movies = ref([])
const genres = ref([])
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
  title: '',
  description: '',
  genre_ids: [],
  collection_id: null,
  release_year: null,
  is_active: true,
  ads_enabled: null,
  ad_id: null,
})

const backdropFile = ref(null)
const backdropPreview = ref('')
const backdropInput = ref(null)

const videoDialogOpen = ref(false)
const videoMovie = ref(null)
const mediaFiles = ref([])
const loadingMedia = ref(false)
const fileInput = ref(null)
const selectedFile = ref(null)
const uploadQuality = ref('480p')
const uploading = ref(false)
const uploadProgress = ref(0)
const uploadError = ref('')

const subtitles = ref([])
const loadingSubtitles = ref(false)
const subtitleInput = ref(null)
const selectedSubtitleFile = ref(null)
const subtitleLanguage = ref('')
const subtitleIsDefault = ref(false)
const uploadingSubtitle = ref(false)
const subtitleProgress = ref(0)
const subtitleError = ref('')

const playerDialogOpen = ref(false)
const loadingPlayer = ref(false)
const playerMovie = ref(null)
const playerUrl = ref('')
const playerSubtitles = ref([])
const playerSubtitlesNote = ref('')

function genreNames(row) {
  if (row.genres?.length) return row.genres.map((g) => g.name).join(', ')
  return row.genre?.name || '—'
}

const togglingId = ref(null)

async function toggleActive(row, value) {
  togglingId.value = row.id
  try {
    await contentService.setActive(row.id, value)
    row.is_active = value
    ElMessage.success(value ? 'Película activada' : 'Película desactivada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo cambiar el estado de la película.')
  } finally {
    togglingId.value = null
  }
}

async function load() {
  loading.value = true
  try {
    const result = await contentService.list({ page: page.value, per_page: perPage.value })
    movies.value = result.data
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
  if (backdropPreview.value) URL.revokeObjectURL(backdropPreview.value)
}

function resetForm() {
  form.title = ''
  form.description = ''
  form.genre_ids = []
  form.collection_id = null
  form.release_year = null
  form.is_active = true
  form.ads_enabled = null
  form.ad_id = null
  error.value = ''
  saveProgress.value = 0
  backdropFile.value = null
  revokePreviews()
  backdropPreview.value = ''
  backdropInput.value?.clear()
}

function openCreate() {
  editing.value = null
  resetForm()
  dialogOpen.value = true
}

function openEdit(row) {
  editing.value = row
  form.title = row.title
  form.description = row.description
  form.genre_ids = row.genres?.length ? row.genres.map((g) => g.id) : row.genre_id ? [row.genre_id] : []
  form.collection_id = row.collections?.[0]?.id ?? null
  form.release_year = row.release_year
  form.is_active = row.is_active
  form.ads_enabled = row.ads_enabled ?? null
  form.ad_id = row.ad_id ?? null
  error.value = ''
  saveProgress.value = 0
  backdropFile.value = null
  revokePreviews()
  backdropPreview.value = row.backdrop_url || ''
  backdropInput.value?.clear()
  dialogOpen.value = true
}

function onBackdropChange(file) {
  if (!file) return
  backdropFile.value = file
  if (backdropPreview.value) URL.revokeObjectURL(backdropPreview.value)
  backdropPreview.value = URL.createObjectURL(file)
}

async function save() {
  if (!form.collection_id) {
    error.value = 'Elige la colección a la que pertenece la película.'
    return
  }
  // Al editar, la vista previa conserva la imagen ya guardada, así que basta con que exista
  if (!backdropPreview.value) {
    error.value = 'El banner es obligatorio.'
    return
  }
  saving.value = true
  saveProgress.value = 0
  error.value = ''
  const payload = { ...form, backdropFile: backdropFile.value }
  try {
    const onProgress = (pct) => (saveProgress.value = pct)
    if (editing.value) {
      await contentService.update(editing.value.id, payload, { onProgress })
    } else {
      await contentService.create(payload, { onProgress })
    }
    dialogOpen.value = false
    await load()
    ElMessage.success('Película guardada')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar la película.'
  } finally {
    saving.value = false
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar la película "${row.title}"?`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await contentService.remove(row.id)
    await load()
    ElMessage.success('Película eliminada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar la película.')
  }
}

function formatSize(bytes) {
  if (!bytes) return '—'
  const gb = bytes / (1024 * 1024 * 1024)
  if (gb >= 1) return `${gb.toFixed(2)} GB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

async function openVideo(row) {
  videoMovie.value = row
  selectedFile.value = null
  uploadQuality.value = '480p'
  uploadError.value = ''
  uploadProgress.value = 0
  selectedSubtitleFile.value = null
  subtitleLanguage.value = ''
  subtitleIsDefault.value = false
  subtitleError.value = ''
  subtitleProgress.value = 0
  subtitleInput.value?.clear()
  videoDialogOpen.value = true
  await Promise.all([loadMediaFiles(), loadSubtitles()])
}

async function loadSubtitles() {
  loadingSubtitles.value = true
  try {
    subtitles.value = await contentService.subtitles(videoMovie.value.id)
  } finally {
    loadingSubtitles.value = false
  }
}

function onSubtitleFileChange(file) {
  selectedSubtitleFile.value = file
  subtitleError.value = ''
}

async function doUploadSubtitle() {
  if (!selectedSubtitleFile.value || !subtitleLanguage.value) return
  uploadingSubtitle.value = true
  subtitleProgress.value = 0
  subtitleError.value = ''
  try {
    await contentService.uploadSubtitle(videoMovie.value.id, selectedSubtitleFile.value, {
      language: subtitleLanguage.value,
      isDefault: subtitleIsDefault.value,
      onProgress: (pct) => (subtitleProgress.value = pct),
    })
    selectedSubtitleFile.value = null
    subtitleLanguage.value = ''
    subtitleIsDefault.value = false
    subtitleInput.value?.clear()
    await loadSubtitles()
    ElMessage.success('Subtítulo subido exitosamente')
  } catch (e) {
    subtitleError.value = e.response?.data?.message || 'No se pudo subir el subtítulo.'
  } finally {
    uploadingSubtitle.value = false
  }
}

async function makeDefaultSubtitle(row) {
  try {
    await contentService.setDefaultSubtitle(row.id)
    await loadSubtitles()
    ElMessage.success('Subtítulo predeterminado actualizado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo actualizar el subtítulo.')
  }
}

async function deleteSubtitle(row) {
  try {
    await ElMessageBox.confirm('¿Eliminar este subtítulo?', 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await contentService.removeSubtitle(row.id)
    await loadSubtitles()
    ElMessage.success('Subtítulo eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el subtítulo.')
  }
}

async function openPlayer(row) {
  playerMovie.value = row
  playerUrl.value = ''
  playerSubtitles.value = []
  playerSubtitlesNote.value = ''
  loadingPlayer.value = true
  playerDialogOpen.value = true

  const [files, subs] = await Promise.all([contentService.mediaFiles(row.id), contentService.subtitles(row.id)])
  const best =
    files.find((f) => f.status === 'completed' && f.quality === 'original') ||
    files.find((f) => f.status === 'completed') ||
    files[0]
  playerUrl.value = best?.url || ''
  loadingPlayer.value = false

  playerSubtitles.value = subs.filter((s) => s.format === 'vtt')
  const skipped = subs.length - playerSubtitles.value.length
  playerSubtitlesNote.value = skipped
    ? `${skipped} subtítulo(s) en formato no compatible con la vista previa (solo .vtt se muestra aquí); el archivo sigue disponible para la app.`
    : ''
}

function stopPlayer() {
  playerUrl.value = ''
}

// Una película tiene un único video; si ya existe, el formulario lo reemplaza
const currentVideo = computed(() => mediaFiles.value[0] ?? null)

const HLS_LABELS = { pending: 'En cola', processing: 'Convirtiendo', completed: 'Listo', failed: 'Falló' }
const hlsLabel = (status) => HLS_LABELS[status] ?? 'Sin HLS'
const hlsTagType = (status) =>
  ({ completed: 'success', processing: 'warning', pending: 'warning', failed: 'danger' })[status] ?? 'info'
// Fallida o sin HLS (subida anterior): sin conversión, un AVI o MKV no se ve en el navegador
const canRetryHls = (row) => !['pending', 'processing', 'completed'].includes(row.hls_status)

async function retryHls(row) {
  try {
    await contentService.retryTranscode(row.id)
    await loadMediaFiles()
    ElMessage.success('Conversión encolada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo reintentar la conversión.')
  }
}

// Refresca el estado HLS mientras el diálogo está abierto y la conversión no terminó
let hlsPoll = null
function stopHlsPoll() {
  clearInterval(hlsPoll)
  hlsPoll = null
}
watch([videoDialogOpen, () => currentVideo.value?.hls_status], ([open, status]) => {
  const converting = status === 'pending' || status === 'processing'
  if (open && converting && !hlsPoll) {
    hlsPoll = setInterval(async () => {
      mediaFiles.value = await contentService.mediaFiles(videoMovie.value.id).catch(() => mediaFiles.value)
    }, 5000)
  } else if (!(open && converting)) {
    stopHlsPoll()
  }
})

async function loadMediaFiles() {
  loadingMedia.value = true
  try {
    mediaFiles.value = await contentService.mediaFiles(videoMovie.value.id)
  } finally {
    loadingMedia.value = false
  }
}

function onFileChange(file) {
  selectedFile.value = file
  uploadError.value = ''
}

async function doUpload() {
  if (!selectedFile.value) return
  uploading.value = true
  uploadProgress.value = 0
  uploadError.value = ''
  try {
    const onProgress = (pct) => (uploadProgress.value = pct)
    const replacing = !!currentVideo.value
    if (replacing) {
      await contentService.replaceVideo(currentVideo.value.id, selectedFile.value, { onProgress })
    } else {
      await contentService.uploadVideo(videoMovie.value.id, selectedFile.value, {
        quality: uploadQuality.value,
        onProgress,
      })
    }
    selectedFile.value = null
    fileInput.value?.clear()
    await loadMediaFiles()
    await load()
    ElMessage.success(replacing ? 'Video reemplazado; se está convirtiendo a HLS' : 'Video subido; se está convirtiendo a HLS')
  } catch (e) {
    uploadError.value = e.response?.data?.message || 'No se pudo subir el video.'
  } finally {
    uploading.value = false
  }
}

async function deleteVideo(row) {
  try {
    await ElMessageBox.confirm('¿Eliminar este video?', 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await contentService.removeVideo(row.id)
    await loadMediaFiles()
    await load()
    ElMessage.success('Video eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el video.')
  }
}

onMounted(async () => {
  genres.value = await genreService.list()
  await load()
})

onBeforeUnmount(() => {
  revokePreviews()
  stopHlsPoll()
})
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

.media-table {
  margin-bottom: 1rem;
}

.link {
  margin-right: 0.6rem;
}

.upload-box {
  border-top: 1px solid var(--border);
  padding-top: 1rem;
}

.progress {
  margin: 0.8rem 0;
}

.upload-btn {
  margin-top: 0.8rem;
}

.section-title {
  margin: 1.4rem 0 0.6rem;
  font-size: 1rem;
}

.player {
  width: 100%;
  max-height: 60vh;
  background: #000;
  border-radius: 4px;
}

.subtitle-note {
  margin-top: 0.6rem;
  font-size: 0.85rem;
  color: var(--el-text-color-secondary);
}

@media (max-width: 640px) {
  .row {
    flex-direction: column;
    gap: 0;
  }
}

.upload-hint {
  margin: 6px 0 0;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
</style>
