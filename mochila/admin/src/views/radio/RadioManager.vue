<template>
  <div>
    <div class="header">
      <h1 class="title">Radio</h1>
      <div class="header-actions">
        <el-button :icon="Upload" type="primary" :loading="uploading" @click="fileInput?.click()">
          Subir pistas
        </el-button>
        <input
          ref="fileInput"
          type="file"
          multiple
          :accept="ACCEPT"
          class="file-input"
          @change="onFilesSelected"
        />
      </div>
    </div>

    <el-card shadow="never" class="status-card">
      <div class="status-grid">
        <div class="now">
          <el-tag :type="status.live ? 'danger' : 'info'" effect="dark" size="small">
            {{ status.live ? '● EN VIVO' : 'FUERA DEL AIRE' }}
          </el-tag>
          <template v-if="status.live">
            <p class="now-title">{{ status.title || 'Sin título' }}</p>
            <p class="now-artist">{{ status.artist || '—' }}</p>
          </template>
          <p v-else class="now-hint">{{ offAirReason }}</p>
        </div>

        <div class="stats">
          <el-statistic title="Oyentes" :value="status.listeners || 0" />
          <el-statistic title="Pico" :value="status.listener_peak || 0" />
          <el-statistic title="Pistas activas" :value="status.tracks_active || 0" />
        </div>

        <div class="controls">
          <div class="control-row">
            <span>Emisora</span>
            <el-switch
              :model-value="status.on_air"
              :loading="savingSettings"
              active-text="Encendida"
              inactive-text="Apagada"
              @change="(v) => saveSettings({ on_air: v })"
            />
          </div>
          <div class="control-row">
            <span>Orden</span>
            <el-switch
              :model-value="status.shuffle"
              :loading="savingSettings"
              active-text="Aleatorio"
              inactive-text="Secuencial"
              @change="(v) => saveSettings({ shuffle: v })"
            />
          </div>
          <el-button :icon="DArrowRight" :disabled="!status.live" :loading="skipping" @click="skip">
            Siguiente pista
          </el-button>
        </div>
      </div>

      <audio v-if="status.live" :src="streamSrc" controls preload="none" class="preview" />
    </el-card>

    <el-card v-if="uploadQueue.length" shadow="never" class="upload-card">
      <p class="upload-title">Subiendo y convirtiendo a Ogg Vorbis…</p>
      <div v-for="item in uploadQueue" :key="item.id" class="upload-row">
        <span class="upload-name">{{ item.name }}</span>
        <el-progress
          :percentage="item.progress"
          :status="item.state === 'error' ? 'exception' : item.state === 'done' ? 'success' : ''"
          :indeterminate="item.state === 'converting'"
          :format="() => uploadLabel(item)"
          class="upload-progress"
        />
      </div>
    </el-card>

    <div class="table-scroll">
      <el-table
        v-loading="loading"
        :data="tracks"
        :row-class-name="({ row }) => (row.id === status.current_track_id ? 'is-playing' : '')"
        empty-text="Aún no hay pistas. Usa «Subir pistas» para agregar música."
      >
        <el-table-column label="#" width="60">
          <template #default="{ $index }">{{ $index + 1 }}</template>
        </el-table-column>
        <el-table-column label="Título" min-width="220">
          <template #default="{ row }">
            <span v-if="row.id === status.current_track_id" class="playing-dot" title="Sonando ahora">▶</span>
            {{ row.title }}
          </template>
        </el-table-column>
        <el-table-column prop="artist" label="Artista" min-width="150" show-overflow-tooltip />
        <el-table-column label="Duración" width="100">
          <template #default="{ row }">{{ formatDuration(row.duration) }}</template>
        </el-table-column>
        <el-table-column label="Activa" width="90">
          <template #default="{ row }">
            <el-switch :model-value="row.is_active" size="small" @change="(v) => toggleActive(row, v)" />
          </template>
        </el-table-column>
        <el-table-column label="Acciones" width="240">
          <template #default="{ row, $index }">
            <el-tooltip content="Subir" placement="top">
              <el-button size="small" :icon="ArrowUp" :disabled="$index === 0 || reordering" @click="move($index, -1)" />
            </el-tooltip>
            <el-tooltip content="Bajar" placement="top">
              <el-button
                size="small"
                :icon="ArrowDown"
                :disabled="$index === tracks.length - 1 || reordering"
                @click="move($index, 1)"
              />
            </el-tooltip>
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

    <el-dialog v-model="dialogOpen" title="Editar pista">
      <el-form :model="form" label-position="top">
        <el-form-item label="Título">
          <el-input v-model="form.title" />
        </el-form-item>
        <el-form-item label="Artista">
          <el-input v-model="form.artist" />
        </el-form-item>
      </el-form>
      <p class="hint">Archivo original: {{ editing?.original_name || '—' }}</p>
      <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button @click="dialogOpen = false">Cancelar</el-button>
        <el-button type="primary" :loading="saving" @click="save">Guardar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { ArrowDown, ArrowUp, DArrowRight, Delete, Edit, Upload } from '@element-plus/icons-vue'
import { radioService } from '@/services/radioService'

const ACCEPT = '.mp3,.ogg,.oga,.wav,.flac,.m4a,.aac,.opus,audio/*'
const POLL_MS = 5000

const status = ref({})
const tracks = ref([])
const loading = ref(false)
const savingSettings = ref(false)
const skipping = ref(false)
const reordering = ref(false)
const uploading = ref(false)
const uploadQueue = ref([])
const fileInput = ref(null)
const dialogOpen = ref(false)
const saving = ref(false)
const editing = ref(null)
const error = ref('')
const form = reactive({ title: '', artist: '' })
// Se fija al montar para no reconectar el reproductor en cada sondeo.
const streamSrc = ref('')
let timer = null

const offAirReason = computed(() => {
  if (!status.value.on_air) return 'La emisora está apagada.'
  if (!status.value.tracks_active) return 'No hay pistas activas en la playlist.'
  return 'Conectando con Icecast…'
})

async function loadStatus() {
  try {
    status.value = await radioService.status()
    if (!streamSrc.value && status.value.stream_url) streamSrc.value = status.value.stream_url
  } catch {
    // El siguiente sondeo lo reintenta.
  }
}

async function loadTracks() {
  loading.value = true
  try {
    tracks.value = await radioService.tracks()
  } finally {
    loading.value = false
  }
}

async function saveSettings(payload) {
  savingSettings.value = true
  try {
    await radioService.updateSettings(payload)
    Object.assign(status.value, payload)
    // ices2 tarda un par de segundos en arrancar/detenerse.
    setTimeout(loadStatus, 2500)
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo guardar la configuración.')
  } finally {
    savingSettings.value = false
  }
}

async function skip() {
  skipping.value = true
  try {
    await radioService.skip()
    ElMessage.success('Pasando a la siguiente pista')
    setTimeout(loadStatus, 2000)
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo saltar la pista.')
  } finally {
    skipping.value = false
  }
}

async function onFilesSelected(e) {
  const files = [...e.target.files]
  e.target.value = ''
  if (!files.length) return

  uploading.value = true
  uploadQueue.value = files.map((file, i) => ({ id: `${Date.now()}-${i}`, file, name: file.name, progress: 0, state: 'pending' }))

  // Una a una: cada subida incluye la conversión con ffmpeg en el servidor.
  for (const item of uploadQueue.value) {
    item.state = 'uploading'
    try {
      await radioService.upload(item.file, (p) => {
        item.progress = p
        if (p === 100) item.state = 'converting'
      })
      item.state = 'done'
      item.progress = 100
    } catch (err) {
      item.state = 'error'
      item.error = err.response?.data?.message || 'Error al subir'
    }
  }

  const failed = uploadQueue.value.filter((i) => i.state === 'error')
  if (failed.length) {
    ElMessage.error(`${failed.length} pista(s) no se pudieron agregar`)
  } else {
    ElMessage.success(`${files.length} pista(s) agregadas a la radio`)
    uploadQueue.value = []
  }
  uploading.value = false
  await Promise.all([loadTracks(), loadStatus()])
}

function uploadLabel(item) {
  if (item.state === 'converting') return 'Convirtiendo…'
  if (item.state === 'error') return item.error
  if (item.state === 'done') return 'Listo'
  return `${item.progress}%`
}

async function toggleActive(row, value) {
  try {
    await radioService.update(row.id, { is_active: value })
    row.is_active = value
    loadStatus()
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo actualizar la pista.')
  }
}

async function move(index, delta) {
  const reordered = [...tracks.value]
  const [item] = reordered.splice(index, 1)
  reordered.splice(index + delta, 0, item)

  reordering.value = true
  const previous = tracks.value
  tracks.value = reordered
  try {
    tracks.value = await radioService.reorder(reordered.map((t) => t.id))
  } catch (e) {
    tracks.value = previous
    ElMessage.error(e.response?.data?.message || 'No se pudo cambiar el orden.')
  } finally {
    reordering.value = false
  }
}

function openEdit(row) {
  editing.value = row
  form.title = row.title
  form.artist = row.artist || ''
  error.value = ''
  dialogOpen.value = true
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    await radioService.update(editing.value.id, { title: form.title, artist: form.artist || null })
    dialogOpen.value = false
    await loadTracks()
    ElMessage.success('Pista guardada')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar la pista.'
  } finally {
    saving.value = false
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar "${row.title}" de la radio? Se borrará el archivo.`, 'Confirmar', {
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await radioService.remove(row.id)
    await Promise.all([loadTracks(), loadStatus()])
    ElMessage.success('Pista eliminada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar la pista.')
  }
}

function formatDuration(seconds) {
  if (!seconds) return '—'
  const h = Math.floor(seconds / 3600)
  const m = Math.floor((seconds % 3600) / 60)
  const s = String(seconds % 60).padStart(2, '0')
  return h ? `${h}:${String(m).padStart(2, '0')}:${s}` : `${m}:${s}`
}

onMounted(() => {
  loadStatus()
  loadTracks()
  timer = setInterval(loadStatus, POLL_MS)
})

onUnmounted(() => clearInterval(timer))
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

.file-input {
  display: none;
}

.status-card,
.upload-card {
  margin-bottom: 1.2rem;
}

.status-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) auto;
  gap: 1.5rem;
  align-items: center;
}

.now-title {
  margin-top: 0.6rem;
  font-size: 1.1rem;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.now-artist,
.now-hint,
.hint {
  color: var(--el-text-color-secondary);
  font-size: 0.9rem;
}

.now-hint {
  margin-top: 0.6rem;
}

.stats {
  display: flex;
  gap: 1.5rem;
}

.controls {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  align-items: flex-start;
}

.control-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.control-row > span {
  width: 4.5rem;
  color: var(--el-text-color-secondary);
  font-size: 0.85rem;
}

.preview {
  width: 100%;
  margin-top: 1rem;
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

.playing-dot {
  color: var(--el-color-danger);
  margin-right: 0.3rem;
}

:deep(.is-playing) {
  --el-table-tr-bg-color: var(--el-color-danger-light-9);
}

.form-error {
  margin-top: 0.5rem;
}

@media (max-width: 900px) {
  .status-grid {
    grid-template-columns: 1fr;
  }

  .upload-row {
    grid-template-columns: 1fr;
    gap: 0.2rem;
  }
}
</style>
