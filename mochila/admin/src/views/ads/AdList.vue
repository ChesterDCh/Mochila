<template>
  <div>
    <div class="header">
      <h1 class="title">Anuncios</h1>
      <el-button type="primary" :icon="Plus" @click="openCreate">Nuevo anuncio</el-button>
    </div>

    <!-- Configuración global -->
    <el-card shadow="never" class="settings-card" v-loading="loadingSettings">
      <div class="settings">
        <div class="control-row">
          <span>Anuncios</span>
          <el-switch
            :model-value="settings.enabled"
            :loading="savingSettings"
            active-text="Habilitados en todo el sitio"
            inactive-text="Deshabilitados"
            @change="(v) => saveSettings({ enabled: v })"
          />
        </div>
        <div class="control-row">
          <span>Saltar tras</span>
          <el-input-number
            :model-value="settings.default_skip_seconds"
            :min="0"
            :max="300"
            :disabled="savingSettings"
            @change="(v) => saveSettings({ default_skip_seconds: v ?? 0 })"
          />
          <span class="hint">segundos por defecto (0 = no se puede saltar)</span>
        </div>
        <div class="control-row">
          <span>Duración máxima</span>
          <el-input-number
            :model-value="settings.max_video_seconds"
            :min="5"
            :max="600"
            :disabled="savingSettings"
            @change="(v) => saveSettings({ max_video_seconds: v ?? 180 })"
          />
          <span class="hint">segundos por anuncio de video ({{ formatDuration(settings.max_video_seconds) }})</span>
        </div>
      </div>
      <p class="hint">
        Los anuncios se muestran antes de películas y episodios de series. Cada video puede desactivarlos o fijar un
        anuncio concreto desde su formulario; si no, rotan al azar entre los anuncios activos y vigentes.
      </p>
    </el-card>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="ads" stripe>
        <el-table-column label="Vista" width="110">
          <template #default="{ row }">
            <video v-if="row.media_type === 'video'" :src="row.media_url" class="thumb" muted preload="metadata" />
            <img v-else :src="row.media_url" class="thumb" alt="" />
          </template>
        </el-table-column>
        <el-table-column prop="title" label="Título" min-width="180" show-overflow-tooltip />
        <el-table-column label="Tipo" width="90">
          <template #default="{ row }">
            <el-tag size="small" :type="row.media_type === 'video' ? 'primary' : 'warning'">
              {{ row.media_type === 'video' ? 'Video' : 'Imagen' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="Duración" width="100" align="right">
          <template #default="{ row }">{{ row.duration_seconds ? formatClock(row.duration_seconds) : '—' }}</template>
        </el-table-column>
        <el-table-column label="Saltar" width="90">
          <template #default="{ row }">{{ skipLabel(row) }}</template>
        </el-table-column>
        <el-table-column label="Vigencia" width="200">
          <template #default="{ row }">{{ periodLabel(row) }}</template>
        </el-table-column>
        <el-table-column label="Impresiones" width="110" align="right">
          <template #default="{ row }">{{ row.impressions_count.toLocaleString() }}</template>
        </el-table-column>
        <el-table-column label="Clics" width="80" align="right">
          <template #default="{ row }">{{ row.clicks_count.toLocaleString() }}</template>
        </el-table-column>
        <el-table-column label="CTR" width="80" align="right">
          <template #default="{ row }">{{ ctr(row) }}</template>
        </el-table-column>
        <el-table-column label="Activo" width="90">
          <template #default="{ row }">
            <el-switch :model-value="row.is_active" @change="(v) => toggleActive(row, v)" />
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

    <el-empty v-if="!loading && !ads.length" description="Todavía no hay anuncios" />

    <el-pagination
      v-if="total > perPage"
      class="pagination"
      layout="prev, pager, next"
      :total="total"
      :page-size="perPage"
      :current-page="page"
      @current-change="onPageChange"
    />

    <!-- Crear / editar anuncio -->
    <el-dialog v-model="dialogOpen" :title="editing ? 'Editar anuncio' : 'Nuevo anuncio'" width="900px">
      <el-form :model="form" label-position="top">
        <el-form-item label="Título" required>
          <el-input v-model="form.title" maxlength="255" />
        </el-form-item>
        <el-form-item label="Detalles">
          <el-input v-model="form.description" type="textarea" :rows="3" maxlength="150" show-word-limit />
        </el-form-item>
        <el-form-item label="Video o imagen" required>
          <div class="media-field">
            <video v-if="previewType === 'video' && mediaPreview" :src="mediaPreview" class="media-preview" controls muted />
            <img v-else-if="mediaPreview" :src="mediaPreview" class="media-preview" alt="" />
            <FilePicker ref="mediaInput" accept="video/mp4,video/webm,image/jpeg,image/png,image/webp" @change="onMediaChange" />
            <span class="hint">Videos de hasta {{ formatDuration(settings.max_video_seconds) }}.</span>
          </div>
        </el-form-item>
        <el-form-item label="Enlace externo">
          <el-input v-model="form.target_url" placeholder="https://..." />
        </el-form-item>
        <el-form-item label="Texto del botón">
          <el-input v-model="form.cta_label" maxlength="60" placeholder="Visitar sitio" />
        </el-form-item>
        <div class="row">
          <el-form-item label="Saltar tras (s)">
            <el-input-number
              v-model="form.skip_after_seconds"
              :min="0"
              :max="300"
              :value-on-clear="null"
              :placeholder="`Global (${settings.default_skip_seconds}s)`"
              style="width: 100%"
            />
          </el-form-item>
          <el-form-item v-if="previewType === 'image'" label="Duración en pantalla (s)">
            <el-input-number v-model="form.display_seconds" :min="1" :max="300" style="width: 100%" />
          </el-form-item>
        </div>
        <p class="hint">Vacío usa el valor global; 0 hace que el anuncio no se pueda saltar.</p>
        <el-form-item label="Vigencia">
          <el-date-picker
            v-model="form.period"
            type="datetimerange"
            start-placeholder="Desde (siempre)"
            end-placeholder="Hasta (sin fin)"
            format="DD/MM/YYYY HH:mm"
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item label="Activo">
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
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Edit, Plus } from '@element-plus/icons-vue'
import { adService } from '@/services/adService'
import FilePicker from '@/components/FilePicker.vue'

const ads = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = ref(15)

const settings = reactive({ enabled: false, default_skip_seconds: 5, max_video_seconds: 180 })
const loadingSettings = ref(false)
const savingSettings = ref(false)

const dialogOpen = ref(false)
const saving = ref(false)
const saveProgress = ref(0)
const editing = ref(null)
const error = ref('')

const form = reactive({
  title: '',
  description: '',
  target_url: '',
  cta_label: '',
  skip_after_seconds: null,
  display_seconds: 8,
  period: null,
  is_active: true,
})

const mediaFile = ref(null)
const mediaPreview = ref('')
const previewType = ref('image')
const mediaInput = ref(null)

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'short', timeStyle: 'short' })

function formatClock(seconds) {
  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`
}

function formatDuration(seconds) {
  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')} min`
}

// Lee la duración en el navegador para avisar antes de subir; el backend la vuelve a validar
function readVideoDuration(file) {
  return new Promise((resolve) => {
    const el = document.createElement('video')
    const url = URL.createObjectURL(file)
    const done = (value) => {
      URL.revokeObjectURL(url)
      resolve(value)
    }
    el.preload = 'metadata'
    el.onloadedmetadata = () => done(Number.isFinite(el.duration) ? el.duration : null)
    el.onerror = () => done(null)
    el.src = url
  })
}

function skipLabel(row) {
  const seconds = row.skip_after_seconds ?? settings.default_skip_seconds
  const suffix = row.skip_after_seconds === null ? ' (global)' : ''
  return seconds === 0 ? 'No' : `${seconds}s${suffix}`
}

function periodLabel(row) {
  if (!row.starts_at && !row.ends_at) return 'Siempre'
  const from = row.starts_at ? dateFormatter.format(new Date(row.starts_at)) : '…'
  const to = row.ends_at ? dateFormatter.format(new Date(row.ends_at)) : '…'
  return `${from} – ${to}`
}

function ctr(row) {
  if (!row.impressions_count) return '—'
  return `${((row.clicks_count / row.impressions_count) * 100).toFixed(1)}%`
}

async function load() {
  loading.value = true
  try {
    const result = await adService.listPaginated({ page: page.value, perPage: perPage.value })
    ads.value = result.data
    total.value = result.total
    perPage.value = result.per_page
  } finally {
    loading.value = false
  }
}

async function loadSettings() {
  loadingSettings.value = true
  try {
    Object.assign(settings, await adService.getSettings())
  } finally {
    loadingSettings.value = false
  }
}

async function saveSettings(payload) {
  savingSettings.value = true
  try {
    Object.assign(settings, await adService.updateSettings(payload))
    ElMessage.success('Configuración de anuncios actualizada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo guardar la configuración.')
  } finally {
    savingSettings.value = false
  }
}

function onPageChange(newPage) {
  page.value = newPage
  load()
}

function revokePreview() {
  if (mediaPreview.value.startsWith('blob:')) URL.revokeObjectURL(mediaPreview.value)
}

function resetMedia(url = '', type = 'image') {
  mediaFile.value = null
  revokePreview()
  mediaPreview.value = url
  previewType.value = type
  mediaInput.value?.clear()
}

function openCreate() {
  editing.value = null
  Object.assign(form, {
    title: '',
    description: '',
    target_url: '',
    cta_label: '',
    skip_after_seconds: null,
    display_seconds: 8,
    period: null,
    is_active: true,
  })
  error.value = ''
  saveProgress.value = 0
  resetMedia()
  dialogOpen.value = true
}

function openEdit(row) {
  editing.value = row
  Object.assign(form, {
    title: row.title,
    description: row.description || '',
    target_url: row.target_url || '',
    cta_label: row.cta_label || '',
    skip_after_seconds: row.skip_after_seconds,
    display_seconds: row.display_seconds,
    period:
      row.starts_at || row.ends_at
        ? [row.starts_at ? new Date(row.starts_at) : null, row.ends_at ? new Date(row.ends_at) : null]
        : null,
    is_active: row.is_active,
  })
  error.value = ''
  saveProgress.value = 0
  resetMedia(row.media_url, row.media_type)
  dialogOpen.value = true
}

async function onMediaChange(file) {
  if (!file) return
  if (file.type.startsWith('video/')) {
    const duration = await readVideoDuration(file)
    if (duration !== null && Math.round(duration) > settings.max_video_seconds) {
      error.value = `El video dura ${formatDuration(Math.round(duration))} y el máximo permitido es ${formatDuration(settings.max_video_seconds)}.`
      mediaInput.value?.clear()
      return
    }
  }
  error.value = ''
  mediaFile.value = file
  revokePreview()
  mediaPreview.value = URL.createObjectURL(file)
  previewType.value = file.type.startsWith('video/') ? 'video' : 'image'
}

async function save() {
  if (!form.title.trim()) {
    error.value = 'El título es obligatorio.'
    return
  }
  // Al editar, la vista previa conserva el archivo ya guardado, así que basta con que exista
  if (!mediaPreview.value) {
    error.value = 'Selecciona un video o una imagen.'
    return
  }
  saving.value = true
  saveProgress.value = 0
  error.value = ''
  const [startsAt, endsAt] = form.period || []
  const payload = {
    ...form,
    starts_at: startsAt ? new Date(startsAt).toISOString() : null,
    ends_at: endsAt ? new Date(endsAt).toISOString() : null,
    mediaFile: mediaFile.value,
  }
  try {
    const onProgress = (pct) => (saveProgress.value = pct)
    if (editing.value) {
      await adService.update(editing.value.id, payload, { onProgress })
    } else {
      await adService.create(payload, { onProgress })
    }
    dialogOpen.value = false
    await load()
    ElMessage.success('Anuncio guardado')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar el anuncio.'
  } finally {
    saving.value = false
  }
}

async function toggleActive(row, isActive) {
  try {
    const updated = await adService.setActive(row.id, isActive)
    row.is_active = updated.is_active
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo cambiar el estado del anuncio.')
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar el anuncio "${row.title}"?`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await adService.remove(row.id)
    await load()
    ElMessage.success('Anuncio eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el anuncio.')
  }
}

onMounted(() => {
  load()
  loadSettings()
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

.settings-card {
  margin-bottom: 1.2rem;
}

.settings {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem 2.5rem;
}

.control-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
}

.control-row > span:first-child {
  color: var(--el-text-color-secondary);
  font-size: 0.85rem;
}

.hint {
  margin: 0.6rem 0 0;
  color: var(--el-text-color-secondary);
  font-size: 0.8rem;
}

.control-row .hint {
  margin: 0;
}

.thumb {
  width: 88px;
  height: 50px;
  object-fit: cover;
  border-radius: 4px;
  background: #000;
  display: block;
}

.media-field {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  width: 100%;
  min-width: 0;
}

.media-preview {
  width: 100%;
  max-height: 200px;
  object-fit: contain;
  border-radius: 4px;
  background: #000;
}

.row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0 1rem;
}

.progress {
  margin: 0.8rem 0;
}

.form-error {
  margin-top: 0.5rem;
}

.pagination {
  margin-top: 1rem;
  justify-content: center;
}
</style>
