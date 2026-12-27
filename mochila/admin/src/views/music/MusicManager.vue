<template>
  <div>
    <div class="header">
      <h1 class="title">Música</h1>
      <div class="header-actions">
        <el-button :icon="FolderOpened" type="primary" :disabled="uploading" @click="folderInput?.click()">
          Subir carpeta
        </el-button>
        <!-- Carpeta = álbum: cada subcarpeta con pistas se convierte en un álbum -->
        <input ref="folderInput" type="file" webkitdirectory multiple class="file-input" @change="onFolderSelected" />
        <input ref="tracksInput" type="file" multiple :accept="ACCEPT" class="file-input" @change="onTracksSelected" />
      </div>
    </div>

    <p class="hint intro">
      Cada carpeta es un álbum: su nombre es el título y cada mp3 o video (mp4, webm…) es una pista, en el orden
      de los nombres de archivo. Si la carpeta tiene <code>cover.jpg</code> o <code>folder.jpg</code>, se usa como portada.
    </p>

    <el-card v-if="uploadQueue.length" shadow="never" class="upload-card">
      <p class="upload-title">Subiendo música…</p>
      <div v-for="item in uploadQueue" :key="item.id" class="upload-row">
        <span class="upload-name">{{ item.album }} · {{ item.name }}</span>
        <el-progress
          :percentage="item.progress"
          :status="item.state === 'error' ? 'exception' : item.state === 'done' ? 'success' : ''"
          :indeterminate="item.state === 'processing'"
          :format="() => uploadLabel(item)"
          class="upload-progress"
        />
      </div>
    </el-card>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="albums" empty-text="Aún no hay álbumes. Usa «Subir carpeta» para agregar música.">
        <el-table-column label="Portada" width="90">
          <template #default="{ row }">
            <img v-if="row.poster_url" :src="row.poster_url" alt="" class="cover" />
            <div v-else class="cover cover-empty">♪</div>
          </template>
        </el-table-column>
        <el-table-column prop="title" label="Álbum" min-width="220" show-overflow-tooltip />
        <el-table-column label="Género" min-width="120">
          <template #default="{ row }">{{ row.genre?.name || '—' }}</template>
        </el-table-column>
        <el-table-column label="Colección" min-width="140" show-overflow-tooltip>
          <template #default="{ row }">{{ row.collections?.[0]?.name || '—' }}</template>
        </el-table-column>
        <el-table-column label="Activo" width="90">
          <template #default="{ row }">
            <el-switch :model-value="row.is_active" size="small" @change="(v) => toggleActive(row, v)" />
          </template>
        </el-table-column>
        <el-table-column label="Acciones" width="240">
          <template #default="{ row }">
            <el-tooltip content="Editar álbum" placement="top">
              <el-button size="small" :icon="Edit" @click="openEditAlbum(row)" />
            </el-tooltip>
            <el-tooltip content="Pistas" placement="top">
              <el-button size="small" :icon="Headset" @click="openTracks(row)" />
            </el-tooltip>
            <el-tooltip content="Agregar pistas" placement="top">
              <el-button size="small" :icon="Upload" :disabled="uploading" @click="pickTracksFor(row)" />
            </el-tooltip>
            <el-tooltip content="Eliminar" placement="top">
              <el-button size="small" type="danger" :icon="Delete" @click="removeAlbum(row)" />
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

    <!-- Vista previa de la carpeta antes de subir -->
    <el-dialog v-model="previewOpen" title="Subir carpeta" width="min(720px, 95vw)">
      <div v-for="album in preview" :key="album.path" class="preview-album">
        <div class="preview-head">
          <img v-if="album.coverUrl" :src="album.coverUrl" alt="" class="cover" />
          <div v-else class="cover cover-empty">♪</div>
          <div class="preview-fields">
            <el-input v-model="album.title" placeholder="Título del álbum" />
            <div class="preview-row">
              <el-input v-model="album.artist" placeholder="Artista (opcional)" />
              <el-select v-model="album.genre_id" placeholder="Género (opcional)" clearable filterable>
                <el-option v-for="g in genres" :key="g.id" :label="g.name" :value="g.id" />
              </el-select>
            </div>
            <CollectionSelect v-model="album.collection_id" content-type="music" />
          </div>
        </div>
        <ol class="preview-tracks">
          <li v-for="track in album.tracks" :key="track.file.name">
            <el-input v-model="track.title" size="small" />
            <el-tag v-if="isVideoFile(track.file)" size="small" type="warning">video</el-tag>
          </li>
        </ol>
      </div>
      <p v-if="!preview.length" class="hint">La carpeta no tiene archivos de música compatibles.</p>
      <template #footer>
        <el-button @click="previewOpen = false">Cancelar</el-button>
        <span v-if="preview.length && !previewHasCollections" class="hint footer-hint">Elige la colección de cada álbum.</span>
        <el-button type="primary" :disabled="!preview.length || !previewHasCollections" @click="uploadPreview">
          Subir {{ preview.length }} álbum(es) · {{ previewTrackCount }} pista(s)
        </el-button>
      </template>
    </el-dialog>

    <!-- Editar nombre, género, estado y portada del álbum -->
    <el-dialog v-model="albumDialogOpen" title="Editar álbum" width="min(900px, 95vw)" @closed="resetAlbumForm">
      <el-form :model="albumForm" label-position="top">
        <el-form-item label="Nombre del álbum" required>
          <el-input v-model="albumForm.title" maxlength="255" />
        </el-form-item>
        <el-form-item label="Colección" required>
          <CollectionSelect v-model="albumForm.collection_id" content-type="music" />
        </el-form-item>
        <el-form-item label="Género">
          <el-select v-model="albumForm.genre_id" placeholder="Sin género" clearable filterable>
            <el-option v-for="g in genres" :key="g.id" :label="g.name" :value="g.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="Portada">
          <div class="poster-field">
            <img v-if="albumPosterPreview" :src="albumPosterPreview" alt="" class="poster-preview" />
            <div v-else class="poster-preview cover-empty">♪</div>
            <div class="poster-picker">
              <FilePicker ref="posterPicker" accept="image/*" label="Elegir imagen" @change="onPosterChange" />
              <p class="hint">JPG, PNG o WebP, máximo 5 MB. Se ve mejor cuadrada.</p>
            </div>
          </div>
        </el-form-item>
        <el-form-item label="Activo">
          <el-switch v-model="albumForm.is_active" />
        </el-form-item>
      </el-form>
      <el-alert v-if="albumError" :title="albumError" type="error" show-icon :closable="false" />
      <template #footer>
        <el-button @click="albumDialogOpen = false">Cancelar</el-button>
        <el-button type="primary" :loading="savingAlbum" :disabled="!albumForm.title.trim() || !albumForm.collection_id" @click="saveAlbum">
          Guardar
        </el-button>
      </template>
    </el-dialog>

    <!-- Pistas de un álbum -->
    <el-dialog v-model="tracksOpen" :title="currentAlbum?.title || 'Pistas'" width="min(820px, 95vw)">
      <div class="table-scroll">
        <el-table v-loading="tracksLoading" :data="currentAlbum?.songs || []" empty-text="Este álbum no tiene pistas.">
          <el-table-column prop="track_number" label="#" width="60" />
          <el-table-column label="Título" min-width="200">
            <template #default="{ row }">
              <el-input v-if="editingTrack?.id === row.id" v-model="trackForm.title" size="small" />
              <template v-else>{{ row.title }}</template>
            </template>
          </el-table-column>
          <el-table-column label="Artista" min-width="150">
            <template #default="{ row }">
              <el-input v-if="editingTrack?.id === row.id" v-model="trackForm.artist" size="small" />
              <template v-else>{{ row.artist }}</template>
            </template>
          </el-table-column>
          <el-table-column label="Tipo" width="80">
            <template #default="{ row }">
              <el-tag size="small" :type="trackIsVideo(row) ? 'warning' : 'info'">
                {{ trackIsVideo(row) ? 'video' : 'audio' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="Duración" width="90">
            <template #default="{ row }">{{ formatDuration(row.duration) }}</template>
          </el-table-column>
          <el-table-column label="Acciones" width="130">
            <template #default="{ row }">
              <template v-if="editingTrack?.id === row.id">
                <el-button size="small" type="primary" :icon="Check" :loading="savingTrack" @click="saveTrack" />
                <el-button size="small" :icon="Close" @click="editingTrack = null" />
              </template>
              <template v-else>
                <el-button size="small" :icon="Edit" @click="editTrack(row)" />
                <el-button size="small" type="danger" :icon="Delete" @click="removeTrack(row)" />
              </template>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Check, Close, Delete, Edit, FolderOpened, Headset, Upload } from '@element-plus/icons-vue'
import { musicService } from '@/services/musicService'
import { genreService } from '@/services/genreService'
import FilePicker from '@/components/FilePicker.vue'
import CollectionSelect from '@/components/CollectionSelect.vue'

const AUDIO_EXTENSIONS = ['mp3', 'm4a', 'ogg', 'oga', 'wav', 'flac', 'aac', 'opus']
const VIDEO_EXTENSIONS = ['mp4', 'webm', 'mkv', 'mov', 'm4v']
const ACCEPT = [...AUDIO_EXTENSIONS, ...VIDEO_EXTENSIONS].map((e) => `.${e}`).join(',')
const COVER_NAMES = ['cover', 'folder', 'front', 'portada']

const albums = ref([])
const genres = ref([])
const loading = ref(false)
const page = ref(1)
const perPage = 15
const total = ref(0)
const folderInput = ref(null)
const tracksInput = ref(null)
const uploading = ref(false)
const uploadQueue = ref([])
const previewOpen = ref(false)
const preview = ref([])
const tracksOpen = ref(false)
const tracksLoading = ref(false)
const currentAlbum = ref(null)
const editingTrack = ref(null)
const savingTrack = ref(false)
const trackForm = reactive({ title: '', artist: '' })
const albumDialogOpen = ref(false)
const editingAlbum = ref(null)
const albumForm = reactive({ title: '', genre_id: null, collection_id: null, is_active: true, posterFile: null })
const albumPosterPreview = ref('')
const albumError = ref('')
const savingAlbum = ref(false)
const posterPicker = ref(null)
// Álbum existente al que se agregan pistas sueltas
let tracksTarget = null

const previewTrackCount = computed(() => preview.value.reduce((n, a) => n + a.tracks.length, 0))
const previewHasCollections = computed(() => preview.value.every((a) => a.collection_id))

const extensionOf = (name) => name.split('.').pop().toLowerCase()
const isVideoFile = (file) => VIDEO_EXTENSIONS.includes(extensionOf(file.name))
const isMusicFile = (file) => [...AUDIO_EXTENSIONS, ...VIDEO_EXTENSIONS].includes(extensionOf(file.name))
const trackIsVideo = (song) => VIDEO_EXTENSIONS.includes((song.media_files?.[0]?.file_format || '').toLowerCase())
const byName = (a, b) => a.name.localeCompare(b.name, undefined, { numeric: true, sensitivity: 'base' })

// "01 - Mi tema.mp3" / "01. Mi tema.mp3" → "Mi tema"
function titleFromFilename(name) {
  const base = name.replace(/\.[^.]+$/, '')
  return base.replace(/^\s*\d{1,3}\s*[-._)]?\s+/, '').replace(/_/g, ' ').trim() || base
}

async function load() {
  loading.value = true
  try {
    const data = await musicService.list({ page: page.value, per_page: perPage })
    albums.value = data.data
    total.value = data.total
  } finally {
    loading.value = false
  }
}

function onPageChange(p) {
  page.value = p
  load()
}

// Agrupa los archivos por la carpeta que los contiene (webkitRelativePath)
function onFolderSelected(e) {
  const files = [...e.target.files]
  e.target.value = ''
  if (!files.length) return

  const groups = new Map()
  for (const file of files) {
    const parts = (file.webkitRelativePath || file.name).split('/')
    parts.pop()
    const path = parts.join('/')
    if (!groups.has(path)) groups.set(path, { path, title: parts.at(-1) || 'Álbum', files: [] })
    groups.get(path).files.push(file)
  }

  preview.value.forEach((a) => a.coverUrl && URL.revokeObjectURL(a.coverUrl))
  preview.value = [...groups.values()]
    .map((group) => {
      const images = group.files.filter((f) => f.type.startsWith('image/'))
      const cover =
        images.find((f) => COVER_NAMES.includes(f.name.replace(/\.[^.]+$/, '').toLowerCase())) || images[0] || null
      return reactive({
        path: group.path,
        title: group.title,
        artist: '',
        genre_id: null,
        collection_id: null,
        cover,
        coverUrl: cover ? URL.createObjectURL(cover) : null,
        tracks: group.files
          .filter(isMusicFile)
          .sort(byName)
          .map((file) => ({ file, title: titleFromFilename(file.name) })),
      })
    })
    .filter((album) => album.tracks.length)
    .sort((a, b) => a.path.localeCompare(b.path, undefined, { numeric: true }))

  previewOpen.value = true
}

function queueItem(album, track) {
  return reactive({
    id: `${Date.now()}-${Math.random()}`,
    album,
    name: track.file.name,
    track,
    progress: 0,
    state: 'pending',
  })
}

// Sube una a una para mostrar el progreso de cada archivo (y no mandar varios GB de golpe)
async function runQueue(items, albumId, artist) {
  for (const item of items) {
    item.state = 'uploading'
    try {
      await musicService.uploadTrack(
        albumId,
        { file: item.track.file, title: item.track.title, artist },
        (p) => {
          item.progress = p
          if (p === 100) item.state = 'processing'
        },
      )
      item.state = 'done'
      item.progress = 100
    } catch (err) {
      item.state = 'error'
      item.error = err.response?.data?.message || 'Error al subir'
    }
  }
}

async function uploadPreview() {
  const toUpload = preview.value
  previewOpen.value = false
  uploading.value = true

  const plan = toUpload.map((album) => ({ album, items: album.tracks.map((t) => queueItem(album.title, t)) }))
  uploadQueue.value = plan.flatMap((p) => p.items)

  for (const { album, items } of plan) {
    try {
      const created = await musicService.createAlbum({
        title: album.title,
        genre_id: album.genre_id,
        collection_id: album.collection_id,
        posterFile: album.cover,
      })
      await runQueue(items, created.id, album.artist)
    } catch (err) {
      items.forEach((i) => Object.assign(i, { state: 'error', error: err.response?.data?.message || 'No se creó el álbum' }))
    }
  }

  finishUpload()
}

function pickTracksFor(album) {
  tracksTarget = album
  tracksInput.value?.click()
}

async function onTracksSelected(e) {
  const files = [...e.target.files].filter(isMusicFile).sort(byName)
  e.target.value = ''
  if (!files.length || !tracksTarget) return

  uploading.value = true
  const items = files.map((file) => queueItem(tracksTarget.title, { file, title: titleFromFilename(file.name) }))
  uploadQueue.value = items
  await runQueue(items, tracksTarget.id, null)
  finishUpload()
}

function finishUpload() {
  const failed = uploadQueue.value.filter((i) => i.state === 'error')
  if (failed.length) {
    ElMessage.error(`${failed.length} pista(s) no se pudieron subir`)
  } else {
    ElMessage.success(`${uploadQueue.value.length} pista(s) subidas`)
    uploadQueue.value = []
  }
  uploading.value = false
  load()
}

function uploadLabel(item) {
  if (item.state === 'processing') return 'Procesando…'
  if (item.state === 'error') return item.error
  if (item.state === 'done') return 'Listo'
  return `${item.progress}%`
}

async function toggleActive(row, value) {
  try {
    await musicService.updateAlbum(row.id, { is_active: value })
    row.is_active = value
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo actualizar el álbum.')
  }
}

function openEditAlbum(row) {
  editingAlbum.value = row
  Object.assign(albumForm, {
    title: row.title,
    genre_id: row.genre_id,
    collection_id: row.collections?.[0]?.id ?? null,
    is_active: row.is_active,
    posterFile: null,
  })
  albumPosterPreview.value = row.poster_url || ''
  albumError.value = ''
  albumDialogOpen.value = true
}

function onPosterChange(file) {
  if (albumPosterPreview.value.startsWith('blob:')) URL.revokeObjectURL(albumPosterPreview.value)
  albumForm.posterFile = file
  albumPosterPreview.value = file ? URL.createObjectURL(file) : editingAlbum.value?.poster_url || ''
}

function resetAlbumForm() {
  if (albumPosterPreview.value.startsWith('blob:')) URL.revokeObjectURL(albumPosterPreview.value)
  albumPosterPreview.value = ''
  albumForm.posterFile = null
  posterPicker.value?.clear()
}

async function saveAlbum() {
  savingAlbum.value = true
  albumError.value = ''
  try {
    const updated = await musicService.saveAlbum(editingAlbum.value.id, { ...albumForm, title: albumForm.title.trim() })
    Object.assign(editingAlbum.value, {
      title: updated.title,
      genre_id: updated.genre_id,
      genre: genres.value.find((g) => g.id === updated.genre_id) || null,
      is_active: updated.is_active,
      poster_url: updated.poster_url,
      collections: updated.collections,
    })
    albumDialogOpen.value = false
    ElMessage.success('Álbum guardado')
  } catch (e) {
    const errors = e.response?.data?.errors
    albumError.value = (errors && Object.values(errors)[0]?.[0]) || e.response?.data?.message || 'No se pudo guardar el álbum.'
  } finally {
    savingAlbum.value = false
  }
}

async function removeAlbum(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar el álbum "${row.title}" y todas sus pistas? Se borrarán los archivos.`, 'Confirmar', {
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await musicService.removeAlbum(row.id)
    ElMessage.success('Álbum eliminado')
    load()
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el álbum.')
  }
}

async function openTracks(row) {
  currentAlbum.value = { ...row, songs: [] }
  editingTrack.value = null
  tracksOpen.value = true
  tracksLoading.value = true
  try {
    currentAlbum.value = await musicService.get(row.id)
  } finally {
    tracksLoading.value = false
  }
}

function editTrack(row) {
  editingTrack.value = row
  trackForm.title = row.title
  trackForm.artist = row.artist
}

async function saveTrack() {
  savingTrack.value = true
  try {
    const updated = await musicService.updateTrack(editingTrack.value.id, { ...trackForm })
    Object.assign(editingTrack.value, { title: updated.title, artist: updated.artist })
    editingTrack.value = null
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo guardar la pista.')
  } finally {
    savingTrack.value = false
  }
}

async function removeTrack(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar "${row.title}"? Se borrará el archivo.`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await musicService.removeTrack(row.id)
    currentAlbum.value.songs = currentAlbum.value.songs.filter((s) => s.id !== row.id)
    ElMessage.success('Pista eliminada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar la pista.')
  }
}

function formatDuration(seconds) {
  if (!seconds) return '—'
  const m = Math.floor(seconds / 60)
  const s = String(seconds % 60).padStart(2, '0')
  return `${m}:${s}`
}

onMounted(async () => {
  load()
  try {
    genres.value = await genreService.list()
  } catch {
    // El género es opcional
  }
})
</script>

<style scoped>
.header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.6rem;
}

.file-input {
  display: none;
}

.hint {
  color: var(--el-text-color-secondary);
  font-size: 0.9rem;
}

.intro {
  margin-bottom: 1.2rem;
}

.upload-card {
  margin-bottom: 1.2rem;
}

.upload-title {
  font-weight: 600;
  margin-bottom: 0.6rem;
}

.upload-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
  gap: 1rem;
  align-items: center;
  margin-bottom: 0.4rem;
}

.upload-name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cover {
  width: 56px;
  height: 56px;
  border-radius: 6px;
  object-fit: cover;
  flex-shrink: 0;
}

.cover-empty {
  display: grid;
  place-items: center;
  background: var(--el-fill-color);
  color: var(--el-text-color-secondary);
  font-size: 1.4rem;
}

.poster-field {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
  width: 100%;
}

.poster-preview {
  width: 120px;
  height: 120px;
  border-radius: 8px;
  object-fit: cover;
  flex-shrink: 0;
}

.poster-picker {
  flex: 1;
  min-width: 0;
}

.poster-picker .hint {
  margin-top: 0.4rem;
  font-size: 0.8rem;
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}

.preview-album {
  padding-bottom: 1rem;
  margin-bottom: 1rem;
  border-bottom: 1px solid var(--el-border-color-lighter);
}

.preview-head {
  display: flex;
  gap: 0.8rem;
  align-items: flex-start;
}

.preview-fields {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  min-width: 0;
}

.preview-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.5rem;
}

.preview-tracks {
  margin: 0.8rem 0 0 1.4rem;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.preview-tracks li > * {
  vertical-align: middle;
}

.preview-tracks .el-input {
  width: calc(100% - 4rem);
  margin-right: 0.4rem;
}

@media (max-width: 900px) {
  .upload-row,
  .preview-row {
    grid-template-columns: 1fr;
    gap: 0.2rem;
  }
}
</style>
