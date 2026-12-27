<template>
  <div>
    <div class="header">
      <h1 class="title">Series</h1>
      <el-button type="primary" :icon="Plus" @click="openCreate">Nueva serie</el-button>
    </div>

    <div class="table-scroll">
      <el-table v-loading="loading" :data="series" stripe>
        <el-table-column prop="title" label="Título" show-overflow-tooltip />
        <el-table-column label="Géneros" width="200">
          <template #default="{ row }">{{ genreNames(row) }}</template>
        </el-table-column>
        <el-table-column label="Colección" width="170" show-overflow-tooltip>
          <template #default="{ row }">{{ row.collections?.[0]?.name || '—' }}</template>
        </el-table-column>
        <el-table-column prop="release_year" label="Año" width="80" />
        <el-table-column label="Temporadas" width="110">
          <template #default="{ row }">{{ row.series?.total_seasons ?? 0 }}</template>
        </el-table-column>
        <el-table-column label="Episodios" width="100">
          <template #default="{ row }">{{ row.series?.total_episodes ?? 0 }}</template>
        </el-table-column>
        <el-table-column label="Creado por" width="150">
          <template #default="{ row }">{{ row.created_by || row.creator?.name || '—' }}</template>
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
        <el-table-column label="Acciones" width="200">
          <template #default="{ row }">
            <el-tooltip content="Editar" placement="top">
              <el-button size="small" :icon="Edit" @click="openEdit(row)" />
            </el-tooltip>
            <el-tooltip content="Temporadas y episodios" placement="top">
              <el-button size="small" type="primary" :icon="FolderOpened" @click="openSeasons(row)" />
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

    <!-- Crear / editar serie -->
    <el-dialog v-model="dialogOpen" :title="editing ? 'Editar serie' : 'Nueva serie'" width="900px">
      <el-form :model="form" label-position="top">
        <el-form-item label="Título">
          <el-input v-model="form.title" />
        </el-form-item>
        <el-form-item label="Descripción">
          <el-input v-model="form.description" type="textarea" :rows="3" />
        </el-form-item>
        <!-- La colección es de la serie entera; temporadas y episodios no la llevan -->
        <el-form-item label="Colección" required>
          <CollectionSelect v-model="form.collection_id" content-type="serie" />
        </el-form-item>
        <el-form-item label="Géneros">
          <el-select v-model="form.genre_ids" multiple placeholder="Selecciona uno o varios géneros" style="width: 100%">
            <el-option v-for="g in genres" :key="g.id" :label="g.name" :value="g.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="Año de estreno">
          <el-input-number v-model="form.release_year" :min="1900" :max="2100" style="width: 100%" />
        </el-form-item>
        <div class="row">
          <el-form-item label="Póster" required>
            <div class="image-field">
              <img v-if="posterPreview" :src="posterPreview" class="preview" />
              <FilePicker ref="posterInput" accept="image/*" @change="(file) => onImageChange(file, 'poster')" />
            </div>
          </el-form-item>
          <el-form-item label="Banner" required>
            <div class="image-field">
              <img v-if="backdropPreview" :src="backdropPreview" class="preview preview-wide" />
              <FilePicker ref="backdropInput" accept="image/*" @change="(file) => onImageChange(file, 'backdrop')" />
            </div>
          </el-form-item>
        </div>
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

    <!-- Gestionar temporadas y episodios -->
    <el-dialog v-model="seasonsDialogOpen" :title="`Temporadas de ${activeSeries?.title || ''}`" width="720px">
      <div class="seasons-header">
        <el-button type="primary" size="small" :icon="Plus" @click="openSeasonForm()">Nueva temporada</el-button>
      </div>

      <el-empty v-if="!loadingSeasons && !seasons.length" description="Esta serie no tiene temporadas todavía" />

      <el-collapse v-loading="loadingSeasons" accordion>
        <el-collapse-item v-for="season in seasons" :key="season.id">
          <template #title>
            <div class="season-title-row">
              <span>T{{ season.season_number }} · {{ season.title }}</span>
              <span class="season-count">{{ season.episodes?.length || 0 }} episodio(s)</span>
            </div>
          </template>

          <div class="season-actions">
            <el-button size="small" :icon="Edit" @click.stop="openSeasonForm(season)">Editar temporada</el-button>
            <el-button size="small" type="danger" :icon="Delete" @click.stop="removeSeason(season)">Eliminar temporada</el-button>
            <el-button size="small" type="primary" :icon="Plus" @click.stop="openEpisodeForm(season)">Nuevo episodio</el-button>
            <el-button size="small" type="primary" plain :icon="FolderAdd" @click.stop="openFolderUpload(season)">Subir carpeta</el-button>
          </div>

          <el-table :data="season.episodes || []" size="small" class="media-table">
            <el-table-column label="#" width="50">
              <template #default="{ row }">{{ row.episode_number }}</template>
            </el-table-column>
            <el-table-column prop="title" label="Título" show-overflow-tooltip />
            <el-table-column label="Duración" width="90">
              <template #default="{ row }">{{ row.duration ? `${row.duration} min` : '—' }}</template>
            </el-table-column>
            <el-table-column label="Reacciones" width="130">
              <template #default="{ row }">
                <ReactionCounts :likes="row.likes_count" :dislikes="row.dislikes_count" />
              </template>
            </el-table-column>
            <el-table-column label="Video" width="100">
              <template #default="{ row }">
                <el-tag size="small" :type="row.media_files?.length ? 'success' : 'info'">
                  {{ row.media_files?.length ? 'Con video' : 'Sin video' }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="Acciones" width="150">
              <template #default="{ row }">
                <el-tooltip content="Editar" placement="top">
                  <el-button size="small" :icon="Edit" @click="openEpisodeForm(season, row)" />
                </el-tooltip>
                <el-tooltip content="Video y subtítulos" placement="top">
                  <el-button size="small" type="primary" :icon="VideoCamera" @click="openEpisodeVideo(row)" />
                </el-tooltip>
                <el-tooltip content="Eliminar" placement="top">
                  <el-button size="small" type="danger" :icon="Delete" @click="removeEpisode(season, row)" />
                </el-tooltip>
              </template>
            </el-table-column>
          </el-table>
        </el-collapse-item>
      </el-collapse>

      <template #footer>
        <el-button @click="seasonsDialogOpen = false">Cerrar</el-button>
      </template>
    </el-dialog>

    <!-- Crear / editar temporada -->
    <el-dialog v-model="seasonFormOpen" :title="editingSeason ? 'Editar temporada' : 'Nueva temporada'" width="480px">
      <el-form :model="seasonForm" label-position="top">
        <el-form-item label="Número de temporada">
          <el-input-number v-model="seasonForm.season_number" :min="1" style="width: 100%" />
        </el-form-item>
        <el-form-item label="Título">
          <el-input v-model="seasonForm.title" />
        </el-form-item>
        <el-form-item label="Descripción">
          <el-input v-model="seasonForm.description" type="textarea" :rows="3" />
        </el-form-item>
        <el-form-item label="URL del póster (opcional)">
          <el-input v-model="seasonForm.poster_url" placeholder="https://..." />
        </el-form-item>
      </el-form>
      <el-alert v-if="seasonError" :title="seasonError" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button @click="seasonFormOpen = false" :disabled="savingSeason">Cancelar</el-button>
        <el-button type="primary" :loading="savingSeason" @click="saveSeason">Guardar</el-button>
      </template>
    </el-dialog>

    <!-- Crear / editar episodio -->
    <el-dialog v-model="episodeFormOpen" :title="editingEpisode ? 'Editar episodio' : 'Nuevo episodio'" width="480px">
      <el-form :model="episodeForm" label-position="top">
        <el-form-item label="Número de episodio">
          <el-input-number v-model="episodeForm.episode_number" :min="1" style="width: 100%" />
        </el-form-item>
        <el-form-item label="Título">
          <el-input v-model="episodeForm.title" />
        </el-form-item>
        <el-form-item label="Descripción">
          <el-input v-model="episodeForm.description" type="textarea" :rows="3" />
        </el-form-item>
        <el-form-item label="URL de miniatura (opcional — se genera automáticamente al subir el video)">
          <el-input v-model="episodeForm.thumbnail_url" placeholder="https://..." />
        </el-form-item>
        <!-- Al editar, los subtítulos se gestionan desde "Video y subtítulos" -->
        <template v-if="!editingEpisode">
          <el-form-item label="Subtítulo (opcional, .srt o .vtt)">
            <FilePicker ref="episodeFormSubtitleInput" accept=".srt,.vtt" @change="onEpisodeFormSubtitleChange" />
          </el-form-item>
          <el-form-item v-if="episodeFormSubtitleFile" label="Idioma del subtítulo (ej. es, en)">
            <el-input v-model="episodeFormSubtitleLanguage" maxlength="10" placeholder="es" />
          </el-form-item>
        </template>
      </el-form>
      <el-alert v-if="episodeError" :title="episodeError" type="error" show-icon :closable="false" class="form-error" />
      <template #footer>
        <el-button @click="episodeFormOpen = false" :disabled="savingEpisode">Cancelar</el-button>
        <el-button type="primary" :loading="savingEpisode" @click="saveEpisode">Guardar</el-button>
      </template>
    </el-dialog>

    <!-- Subir una carpeta de videos como episodios de la temporada -->
    <el-dialog
      v-model="folderUploadOpen"
      :title="`Subir carpeta a T${folderSeason?.season_number ?? ''} · ${folderSeason?.title || ''}`"
      width="720px"
      :close-on-click-modal="!folderUploading"
      :close-on-press-escape="!folderUploading"
      :show-close="!folderUploading"
    >
      <p class="upload-hint folder-hint">
        Cada video de la carpeta se crea como un episodio cuyo título es el nombre del archivo. Si hay un subtítulo
        (.srt o .vtt) debe llamarse igual que su video (ej. <code>Capitulo 1.mp4</code> y <code>Capitulo 1.srt</code>);
        los subtítulos que no coincidan con ningún video se descartan y el resto se sube igual.
      </p>
      <FilePicker
        ref="folderInput"
        directory
        label="Seleccionar carpeta"
        placeholder="Ninguna carpeta seleccionada"
        :class="{ disabled: folderUploading }"
        @change="onFolderChange"
      />

      <el-alert
        v-if="folderErrors.length"
        type="error"
        show-icon
        :closable="false"
        class="form-error"
        title="No se subirá nada: corrige la carpeta y vuelve a seleccionarla."
      >
        <ul class="folder-errors">
          <li v-for="msg in folderErrors" :key="msg">{{ msg }}</li>
        </ul>
      </el-alert>

      <el-alert
        v-if="folderWarnings.length"
        type="warning"
        show-icon
        :closable="false"
        class="form-error"
        title="Estos subtítulos no se subirán porque no se llaman igual que ningún video:"
      >
        <ul class="folder-errors">
          <li v-for="msg in folderWarnings" :key="msg">{{ msg }}</li>
        </ul>
      </el-alert>

      <template v-if="folderItems.length">
        <div class="row folder-options">
          <el-form-item label="Calidad">
            <el-select v-model="folderQuality" style="width: 100%" :disabled="folderUploading">
              <el-option v-for="q in qualities" :key="q" :label="q" :value="q" />
            </el-select>
          </el-form-item>
          <el-form-item v-if="folderHasSubtitles" label="Idioma de los subtítulos (ej. es, en)">
            <el-input v-model="folderSubtitleLanguage" maxlength="10" placeholder="es" :disabled="folderUploading" />
          </el-form-item>
        </div>

        <div class="table-scroll">
          <el-table :data="folderItems" size="small" class="media-table">
            <el-table-column label="#" width="50">
              <template #default="{ row }">{{ row.episode_number }}</template>
            </el-table-column>
            <el-table-column prop="title" label="Título" show-overflow-tooltip />
            <el-table-column label="Subtítulo" width="110">
              <template #default="{ row }">
                <el-tag size="small" :type="row.subtitle ? 'success' : 'info'">
                  {{ row.subtitle ? row.subtitle.name.split('.').pop().toUpperCase() : 'Sin subtítulo' }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="Estado" width="170">
              <template #default="{ row }">
                <el-progress v-if="row.status === 'uploading'" :percentage="row.progress" :stroke-width="8" />
                <el-tooltip v-else-if="row.status === 'error'" :content="row.error" placement="top">
                  <el-tag size="small" type="danger">Error</el-tag>
                </el-tooltip>
                <el-tag v-else size="small" :type="row.status === 'done' ? 'success' : 'info'">
                  {{ row.status === 'done' ? 'Subido' : 'Pendiente' }}
                </el-tag>
              </template>
            </el-table-column>
          </el-table>
        </div>
      </template>

      <template #footer>
        <el-button @click="folderUploadOpen = false" :disabled="folderUploading">Cerrar</el-button>
        <el-button
          type="primary"
          :icon="Upload"
          :loading="folderUploading"
          :disabled="!folderCanUpload"
          @click="doFolderUpload"
        >
          Subir {{ folderPending.length }} episodio(s)
        </el-button>
      </template>
    </el-dialog>

    <!-- Gestionar video y subtítulos del episodio -->
    <el-dialog v-model="episodeVideoOpen" :title="`Video de ${activeEpisode?.title || ''}`" width="560px">
      <div class="table-scroll">
        <el-table :data="episodeMediaFiles" v-loading="loadingEpisodeMedia" size="small" class="media-table">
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
                <el-button size="small" type="warning" :icon="RefreshRight" @click="retryEpisodeHls(row)" />
              </el-tooltip>
              <el-tooltip content="Eliminar" placement="top">
                <el-button size="small" type="danger" :icon="Delete" @click="deleteEpisodeVideo(row)" />
              </el-tooltip>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <el-empty v-if="!loadingEpisodeMedia && !episodeMediaFiles.length" description="Este episodio no tiene video todavía" />

      <div class="upload-box">
        <el-form-item label="Calidad">
          <el-select v-model="episodeUploadQuality" style="width: 100%">
            <el-option v-for="q in qualities" :key="q" :label="q" :value="q" />
          </el-select>
        </el-form-item>
        <FilePicker ref="episodeFileInput" accept="video/*" @change="onEpisodeFileChange" />
        <p class="upload-hint">Resolución máxima: 480p. Se publica en 480p, 360p, 240p y 144p.</p>
        <el-progress v-if="episodeUploading" :percentage="episodeUploadProgress" class="progress" />
        <el-alert v-if="episodeUploadError" :title="episodeUploadError" type="error" show-icon :closable="false" class="form-error" />
        <el-button
          type="primary"
          :icon="Upload"
          :loading="episodeUploading"
          :disabled="!episodeSelectedFile"
          @click="doUploadEpisodeVideo"
          class="upload-btn"
        >
          Subir video
        </el-button>
      </div>

      <h3 class="section-title">Subtítulos</h3>
      <div class="table-scroll">
        <el-table :data="episodeSubtitles" v-loading="loadingEpisodeSubtitles" size="small" class="media-table">
          <el-table-column prop="language" label="Idioma" width="90" />
          <el-table-column prop="format" label="Formato" width="90" />
          <el-table-column label="Predeterminado" width="130">
            <template #default="{ row }">
              <el-tag v-if="row.is_default" size="small" type="success">Sí</el-tag>
              <el-button v-else size="small" :icon="Check" @click="makeDefaultEpisodeSubtitle(row)">Hacer predeterminado</el-button>
            </template>
          </el-table-column>
          <el-table-column label="Acciones">
            <template #default="{ row }">
              <el-link v-if="row.url" :href="row.url" target="_blank" class="link">Ver</el-link>
              <el-tooltip content="Eliminar" placement="top">
                <el-button size="small" type="danger" :icon="Delete" @click="deleteEpisodeSubtitle(row)" />
              </el-tooltip>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <el-empty v-if="!loadingEpisodeSubtitles && !episodeSubtitles.length" description="Este episodio no tiene subtítulos todavía" />

      <div class="upload-box">
        <div class="row">
          <el-form-item label="Idioma (ej. es, en)">
            <el-input v-model="episodeSubtitleLanguage" maxlength="10" placeholder="es" />
          </el-form-item>
          <el-form-item label="Predeterminado">
            <el-switch v-model="episodeSubtitleIsDefault" />
          </el-form-item>
        </div>
        <FilePicker ref="episodeSubtitleInput" accept=".srt,.vtt,.ass,.ssa,.txt" @change="onEpisodeSubtitleFileChange" />
        <el-progress v-if="episodeUploadingSubtitle" :percentage="episodeSubtitleProgress" class="progress" />
        <el-alert v-if="episodeSubtitleError" :title="episodeSubtitleError" type="error" show-icon :closable="false" class="form-error" />
        <el-button
          type="primary"
          :icon="Upload"
          :loading="episodeUploadingSubtitle"
          :disabled="!episodeSelectedSubtitleFile || !episodeSubtitleLanguage"
          @click="doUploadEpisodeSubtitle"
          class="upload-btn"
        >
          Subir subtítulo
        </el-button>
      </div>

      <template #footer>
        <el-button @click="episodeVideoOpen = false">Cerrar</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Check, Delete, Edit, FolderAdd, FolderOpened, Plus, RefreshRight, Upload, VideoCamera } from '@element-plus/icons-vue'
import { seriesService } from '@/services/seriesService'
import { genreService } from '@/services/genreService'
import FilePicker from '@/components/FilePicker.vue'
import CollectionSelect from '@/components/CollectionSelect.vue'
import AdContentFields from '@/components/AdContentFields.vue'
import ReactionCounts from '@/components/ReactionCounts.vue'

const qualities = ['480p', '360p', '240p', '144p']

const series = ref([])
const genres = ref([])
const loading = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = ref(15)

// --- Crear / editar serie ---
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

const posterFile = ref(null)
const backdropFile = ref(null)
const posterPreview = ref('')
const backdropPreview = ref('')
const posterInput = ref(null)
const backdropInput = ref(null)

function genreNames(row) {
  if (row.genres?.length) return row.genres.map((g) => g.name).join(', ')
  return row.genre?.name || '—'
}

const togglingId = ref(null)

async function toggleActive(row, value) {
  togglingId.value = row.id
  try {
    await seriesService.setActive(row.id, value)
    row.is_active = value
    ElMessage.success(value ? 'Serie activada' : 'Serie desactivada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo cambiar el estado de la serie.')
  } finally {
    togglingId.value = null
  }
}

async function load() {
  loading.value = true
  try {
    const result = await seriesService.list({ page: page.value, per_page: perPage.value })
    series.value = result.data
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
  if (posterPreview.value) URL.revokeObjectURL(posterPreview.value)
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
  posterFile.value = null
  backdropFile.value = null
  revokePreviews()
  posterPreview.value = ''
  backdropPreview.value = ''
  posterInput.value?.clear()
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
  posterFile.value = null
  backdropFile.value = null
  revokePreviews()
  posterPreview.value = row.poster_url || ''
  backdropPreview.value = row.backdrop_url || ''
  posterInput.value?.clear()
  backdropInput.value?.clear()
  dialogOpen.value = true
}

function onImageChange(file, kind) {
  if (!file) return
  if (kind === 'poster') {
    posterFile.value = file
    if (posterPreview.value) URL.revokeObjectURL(posterPreview.value)
    posterPreview.value = URL.createObjectURL(file)
  } else {
    backdropFile.value = file
    if (backdropPreview.value) URL.revokeObjectURL(backdropPreview.value)
    backdropPreview.value = URL.createObjectURL(file)
  }
}

async function save() {
  if (!form.collection_id) {
    error.value = 'Elige la colección a la que pertenece la serie.'
    return
  }
  // Al editar, la vista previa conserva la imagen ya guardada, así que basta con que exista
  if (!posterPreview.value || !backdropPreview.value) {
    error.value = !posterPreview.value ? 'El póster es obligatorio.' : 'El banner es obligatorio.'
    return
  }
  saving.value = true
  saveProgress.value = 0
  error.value = ''
  const payload = { ...form, posterFile: posterFile.value, backdropFile: backdropFile.value }
  try {
    const onProgress = (pct) => (saveProgress.value = pct)
    if (editing.value) {
      await seriesService.update(editing.value.id, payload, { onProgress })
    } else {
      await seriesService.create(payload, { onProgress })
    }
    dialogOpen.value = false
    await load()
    ElMessage.success('Serie guardada')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo guardar la serie.'
  } finally {
    saving.value = false
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm(`¿Eliminar la serie "${row.title}"? Se eliminarán también sus temporadas y episodios.`, 'Confirmar', {
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await seriesService.remove(row.id)
    await load()
    ElMessage.success('Serie eliminada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar la serie.')
  }
}

function formatSize(bytes) {
  if (!bytes) return '—'
  const gb = bytes / (1024 * 1024 * 1024)
  if (gb >= 1) return `${gb.toFixed(2)} GB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

// --- Temporadas y episodios ---
const seasonsDialogOpen = ref(false)
const activeSeries = ref(null)
const seasons = ref([])
const loadingSeasons = ref(false)

async function openSeasons(row) {
  activeSeries.value = row
  seasonsDialogOpen.value = true
  await loadSeasons()
}

async function loadSeasons() {
  loadingSeasons.value = true
  try {
    const detail = await seriesService.detail(activeSeries.value.id)
    seasons.value = (detail.series?.seasons || []).slice().sort((a, b) => a.season_number - b.season_number)
  } finally {
    loadingSeasons.value = false
  }
}

const seasonFormOpen = ref(false)
const editingSeason = ref(null)
const savingSeason = ref(false)
const seasonError = ref('')
const seasonForm = reactive({
  season_number: 1,
  title: '',
  description: '',
  poster_url: '',
})

function openSeasonForm(season = null) {
  editingSeason.value = season
  seasonError.value = ''
  if (season) {
    seasonForm.season_number = season.season_number
    seasonForm.title = season.title
    seasonForm.description = season.description
    seasonForm.poster_url = season.poster_url || ''
  } else {
    const nextNumber = seasons.value.length ? Math.max(...seasons.value.map((s) => s.season_number)) + 1 : 1
    seasonForm.season_number = nextNumber
    seasonForm.title = ''
    seasonForm.description = ''
    seasonForm.poster_url = ''
  }
  seasonFormOpen.value = true
}

async function saveSeason() {
  savingSeason.value = true
  seasonError.value = ''
  const payload = {
    season_number: seasonForm.season_number,
    title: seasonForm.title,
    description: seasonForm.description || null,
    poster_url: seasonForm.poster_url || null,
  }
  try {
    if (editingSeason.value) {
      await seriesService.updateSeason(editingSeason.value.id, payload)
    } else {
      await seriesService.addSeason(activeSeries.value.id, payload)
    }
    seasonFormOpen.value = false
    await loadSeasons()
    await load()
    ElMessage.success('Temporada guardada')
  } catch (e) {
    seasonError.value = e.response?.data?.message || 'No se pudo guardar la temporada.'
  } finally {
    savingSeason.value = false
  }
}

async function removeSeason(season) {
  try {
    await ElMessageBox.confirm(`¿Eliminar la temporada "${season.title}"? Se eliminarán también sus episodios.`, 'Confirmar', {
      type: 'warning',
    })
  } catch {
    return
  }
  try {
    await seriesService.removeSeason(season.id)
    await loadSeasons()
    await load()
    ElMessage.success('Temporada eliminada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar la temporada.')
  }
}

const episodeFormOpen = ref(false)
const editingEpisode = ref(null)
const activeSeason = ref(null)
const savingEpisode = ref(false)
const episodeError = ref('')
const episodeForm = reactive({
  episode_number: 1,
  title: '',
  description: '',
  thumbnail_url: '',
})
const episodeFormSubtitleInput = ref(null)
const episodeFormSubtitleFile = ref(null)
const episodeFormSubtitleLanguage = ref('es')

function onEpisodeFormSubtitleChange(file) {
  episodeFormSubtitleFile.value = file
  episodeError.value = ''
}

function openEpisodeForm(season, episode = null) {
  activeSeason.value = season
  editingEpisode.value = episode
  episodeError.value = ''
  episodeFormSubtitleFile.value = null
  episodeFormSubtitleLanguage.value = 'es'
  episodeFormSubtitleInput.value?.clear()
  if (episode) {
    episodeForm.episode_number = episode.episode_number
    episodeForm.title = episode.title
    episodeForm.description = episode.description
    episodeForm.thumbnail_url = episode.thumbnail_url || ''
  } else {
    const eps = season.episodes || []
    const nextNumber = eps.length ? Math.max(...eps.map((e) => e.episode_number)) + 1 : 1
    episodeForm.episode_number = nextNumber
    episodeForm.title = ''
    episodeForm.description = ''
    episodeForm.thumbnail_url = ''
  }
  episodeFormOpen.value = true
}

async function saveEpisode() {
  const subtitleFile = editingEpisode.value ? null : episodeFormSubtitleFile.value
  if (subtitleFile && !isSubtitleFile(subtitleFile.name)) {
    episodeError.value = 'El subtítulo debe estar en formato .srt o .vtt.'
    return
  }
  if (subtitleFile && !episodeFormSubtitleLanguage.value.trim()) {
    episodeError.value = 'Indica el idioma del subtítulo.'
    return
  }
  savingEpisode.value = true
  episodeError.value = ''
  const payload = {
    episode_number: episodeForm.episode_number,
    title: episodeForm.title,
    description: episodeForm.description || null,
    thumbnail_url: episodeForm.thumbnail_url || null,
  }
  try {
    if (editingEpisode.value) {
      await seriesService.updateEpisode(editingEpisode.value.id, payload)
    } else {
      await seriesService.addEpisode(activeSeason.value.id, payload, {
        subtitleFile,
        subtitleLanguage: episodeFormSubtitleLanguage.value.trim(),
      })
    }
    episodeFormOpen.value = false
    await loadSeasons()
    await load()
    ElMessage.success('Episodio guardado')
  } catch (e) {
    episodeError.value = e.response?.data?.message || 'No se pudo guardar el episodio.'
  } finally {
    savingEpisode.value = false
  }
}

async function removeEpisode(season, episode) {
  try {
    await ElMessageBox.confirm(`¿Eliminar el episodio "${episode.title}"?`, 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await seriesService.removeEpisode(episode.id)
    await loadSeasons()
    await load()
    ElMessage.success('Episodio eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el episodio.')
  }
}

// --- Subida de una carpeta de videos como episodios ---
// Mismos formatos que acepta MediaFileController::storeForEpisode
const VIDEO_EXTENSIONS = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'm4v']
const SUBTITLE_EXTENSIONS = ['srt', 'vtt']

function splitExtension(path) {
  const dot = path.lastIndexOf('.')
  const slash = path.lastIndexOf('/')
  if (dot <= slash + 1) return { stem: path, ext: '' }
  return { stem: path.slice(0, dot), ext: path.slice(dot + 1).toLowerCase() }
}
const isSubtitleFile = (name) => SUBTITLE_EXTENSIONS.includes(splitExtension(name).ext)

const folderUploadOpen = ref(false)
const folderSeason = ref(null)
const folderInput = ref(null)
const folderItems = ref([])
const folderErrors = ref([])
const folderWarnings = ref([])
const folderQuality = ref('480p')
const folderSubtitleLanguage = ref('es')
const folderUploading = ref(false)

const folderHasSubtitles = computed(() => folderItems.value.some((item) => item.subtitle))
const folderPending = computed(() => folderItems.value.filter((item) => item.status !== 'done'))
const folderCanUpload = computed(
  () =>
    !folderUploading.value &&
    !folderErrors.value.length &&
    folderPending.value.length > 0 &&
    (!folderHasSubtitles.value || folderSubtitleLanguage.value.trim() !== '')
)

function openFolderUpload(season) {
  folderSeason.value = season
  folderItems.value = []
  folderErrors.value = []
  folderWarnings.value = []
  folderQuality.value = '480p'
  folderSubtitleLanguage.value = 'es'
  folderInput.value?.clear()
  folderUploadOpen.value = true
}

// Empareja cada video con el subtítulo del mismo nombre (y misma subcarpeta).
// Los subtítulos sin su video, o sobrantes para un mismo video, se descartan con aviso.
function onFolderChange(files) {
  folderItems.value = []
  folderErrors.value = []
  folderWarnings.value = []
  if (!files?.length) return

  const videos = []
  const subtitles = new Map()
  for (const file of files) {
    const { stem, ext } = splitExtension(file.webkitRelativePath || file.name)
    if (VIDEO_EXTENSIONS.includes(ext)) {
      videos.push({ stem, file })
    } else if (SUBTITLE_EXTENSIONS.includes(ext)) {
      if (subtitles.has(stem)) {
        folderWarnings.value.push(`${file.name} (ya hay otro subtítulo para "${stem.split('/').pop()}")`)
      } else {
        subtitles.set(stem, file)
      }
    }
  }

  const videoStems = new Set(videos.map((v) => v.stem))
  for (const [stem, file] of subtitles) {
    if (!videoStems.has(stem)) folderWarnings.value.push(file.name)
  }
  if (!videos.length) {
    folderErrors.value.push('La carpeta no contiene videos (mp4, mov, avi, mkv, webm o m4v).')
  }
  if (folderErrors.value.length) return

  videos.sort((a, b) => a.stem.localeCompare(b.stem, undefined, { numeric: true, sensitivity: 'base' }))
  const eps = folderSeason.value.episodes || []
  const firstNumber = eps.length ? Math.max(...eps.map((e) => e.episode_number)) + 1 : 1
  folderItems.value = videos.map((v, i) => ({
    episode_number: firstNumber + i,
    title: v.stem.split('/').pop(),
    video: v.file,
    subtitle: subtitles.get(v.stem) || null,
    status: 'pending',
    progress: 0,
    error: '',
  }))
}

// Sube los episodios de uno en uno. Si el video de un episodio falla, se borra
// el episodio recién creado para no dejarlo vacío, y se sigue con el siguiente.
async function doFolderUpload() {
  if (!folderCanUpload.value) return
  folderUploading.value = true
  const subtitleLanguage = folderSubtitleLanguage.value.trim()
  try {
    for (const item of folderPending.value) {
      item.status = 'uploading'
      item.progress = 0
      item.error = ''
      let episode = null
      try {
        episode = await seriesService.addEpisode(
          folderSeason.value.id,
          { episode_number: item.episode_number, title: item.title },
          { subtitleFile: item.subtitle, subtitleLanguage }
        )
        await seriesService.uploadEpisodeVideo(episode.id, item.video, {
          quality: folderQuality.value,
          onProgress: (pct) => (item.progress = pct),
        })
        item.status = 'done'
      } catch (e) {
        if (episode) await seriesService.removeEpisode(episode.id).catch(() => {})
        item.status = 'error'
        item.error = e.response?.data?.message || 'No se pudo subir el episodio.'
      }
    }
  } finally {
    folderUploading.value = false
  }

  await loadSeasons()
  await load()
  // Refresca la temporada para que una nueva selección numere tras los episodios recién creados
  folderSeason.value = seasons.value.find((season) => season.id === folderSeason.value.id) || folderSeason.value
  const failed = folderItems.value.filter((item) => item.status === 'error').length
  if (failed) {
    ElMessage.warning(`${failed} episodio(s) no se pudieron subir. Pasa el cursor sobre "Error" para ver el motivo.`)
  } else {
    ElMessage.success('Carpeta subida exitosamente')
  }
}

// --- Video y subtítulos del episodio ---
const episodeVideoOpen = ref(false)
const activeEpisode = ref(null)
const episodeMediaFiles = ref([])
const loadingEpisodeMedia = ref(false)
const episodeFileInput = ref(null)
const episodeSelectedFile = ref(null)
const episodeUploadQuality = ref('480p')
const episodeUploading = ref(false)
const episodeUploadProgress = ref(0)
const episodeUploadError = ref('')

const episodeSubtitles = ref([])
const loadingEpisodeSubtitles = ref(false)
const episodeSubtitleInput = ref(null)
const episodeSelectedSubtitleFile = ref(null)
const episodeSubtitleLanguage = ref('')
const episodeSubtitleIsDefault = ref(false)
const episodeUploadingSubtitle = ref(false)
const episodeSubtitleProgress = ref(0)
const episodeSubtitleError = ref('')

async function openEpisodeVideo(episode) {
  activeEpisode.value = episode
  episodeSelectedFile.value = null
  episodeUploadQuality.value = '480p'
  episodeUploadError.value = ''
  episodeUploadProgress.value = 0
  episodeSelectedSubtitleFile.value = null
  episodeSubtitleLanguage.value = ''
  episodeSubtitleIsDefault.value = false
  episodeSubtitleError.value = ''
  episodeSubtitleProgress.value = 0
  episodeFileInput.value?.clear()
  episodeSubtitleInput.value?.clear()
  episodeVideoOpen.value = true
  await Promise.all([loadEpisodeMediaFiles(), loadEpisodeSubtitles()])
}

const HLS_LABELS = { pending: 'En cola', processing: 'Convirtiendo', completed: 'Listo', failed: 'Falló' }
const hlsLabel = (status) => HLS_LABELS[status] ?? 'Sin HLS'
const hlsTagType = (status) =>
  ({ completed: 'success', processing: 'warning', pending: 'warning', failed: 'danger' })[status] ?? 'info'
// Fallida o sin HLS (subida anterior): sin conversión, un AVI o MKV no se ve en el navegador
const canRetryHls = (row) => !['pending', 'processing', 'completed'].includes(row.hls_status)

async function retryEpisodeHls(row) {
  try {
    await seriesService.retryTranscode(row.id)
    await loadEpisodeMediaFiles()
    ElMessage.success('Conversión encolada')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo reintentar la conversión.')
  }
}

// Refresca el estado HLS mientras el diálogo está abierto y alguna conversión no terminó
const episodeConverting = computed(() =>
  episodeMediaFiles.value.some((f) => f.hls_status === 'pending' || f.hls_status === 'processing')
)
let hlsPoll = null
function stopHlsPoll() {
  clearInterval(hlsPoll)
  hlsPoll = null
}
watch([episodeVideoOpen, episodeConverting], ([open, converting]) => {
  if (open && converting && !hlsPoll) {
    hlsPoll = setInterval(async () => {
      episodeMediaFiles.value = await seriesService
        .episodeMediaFiles(activeEpisode.value.id)
        .catch(() => episodeMediaFiles.value)
    }, 5000)
  } else if (!(open && converting)) {
    stopHlsPoll()
  }
})

async function loadEpisodeMediaFiles() {
  loadingEpisodeMedia.value = true
  try {
    episodeMediaFiles.value = await seriesService.episodeMediaFiles(activeEpisode.value.id)
  } finally {
    loadingEpisodeMedia.value = false
  }
}

function onEpisodeFileChange(file) {
  episodeSelectedFile.value = file
  episodeUploadError.value = ''
}

async function doUploadEpisodeVideo() {
  if (!episodeSelectedFile.value) return
  episodeUploading.value = true
  episodeUploadProgress.value = 0
  episodeUploadError.value = ''
  try {
    await seriesService.uploadEpisodeVideo(activeEpisode.value.id, episodeSelectedFile.value, {
      quality: episodeUploadQuality.value,
      onProgress: (pct) => (episodeUploadProgress.value = pct),
    })
    episodeSelectedFile.value = null
    episodeFileInput.value?.clear()
    await loadEpisodeMediaFiles()
    await loadSeasons()
    ElMessage.success('Video subido exitosamente')
  } catch (e) {
    episodeUploadError.value = e.response?.data?.message || 'No se pudo subir el video.'
  } finally {
    episodeUploading.value = false
  }
}

async function deleteEpisodeVideo(row) {
  try {
    await ElMessageBox.confirm('¿Eliminar este video?', 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await seriesService.removeEpisodeVideo(row.id)
    await loadEpisodeMediaFiles()
    await loadSeasons()
    ElMessage.success('Video eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el video.')
  }
}

async function loadEpisodeSubtitles() {
  loadingEpisodeSubtitles.value = true
  try {
    episodeSubtitles.value = await seriesService.episodeSubtitles(activeEpisode.value.id)
  } finally {
    loadingEpisodeSubtitles.value = false
  }
}

function onEpisodeSubtitleFileChange(file) {
  episodeSelectedSubtitleFile.value = file
  episodeSubtitleError.value = ''
}

async function doUploadEpisodeSubtitle() {
  if (!episodeSelectedSubtitleFile.value || !episodeSubtitleLanguage.value) return
  episodeUploadingSubtitle.value = true
  episodeSubtitleProgress.value = 0
  episodeSubtitleError.value = ''
  try {
    await seriesService.uploadEpisodeSubtitle(activeEpisode.value.id, episodeSelectedSubtitleFile.value, {
      language: episodeSubtitleLanguage.value,
      isDefault: episodeSubtitleIsDefault.value,
      onProgress: (pct) => (episodeSubtitleProgress.value = pct),
    })
    episodeSelectedSubtitleFile.value = null
    episodeSubtitleLanguage.value = ''
    episodeSubtitleIsDefault.value = false
    episodeSubtitleInput.value?.clear()
    await loadEpisodeSubtitles()
    ElMessage.success('Subtítulo subido exitosamente')
  } catch (e) {
    episodeSubtitleError.value = e.response?.data?.message || 'No se pudo subir el subtítulo.'
  } finally {
    episodeUploadingSubtitle.value = false
  }
}

async function makeDefaultEpisodeSubtitle(row) {
  try {
    await seriesService.setDefaultEpisodeSubtitle(row.id)
    await loadEpisodeSubtitles()
    ElMessage.success('Subtítulo predeterminado actualizado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo actualizar el subtítulo.')
  }
}

async function deleteEpisodeSubtitle(row) {
  try {
    await ElMessageBox.confirm('¿Eliminar este subtítulo?', 'Confirmar', { type: 'warning' })
  } catch {
    return
  }
  try {
    await seriesService.removeEpisodeSubtitle(row.id)
    await loadEpisodeSubtitles()
    ElMessage.success('Subtítulo eliminado')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || 'No se pudo eliminar el subtítulo.')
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

.seasons-header {
  margin-bottom: 1rem;
}

.season-title-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  padding-right: 1rem;
}

.season-count {
  color: var(--el-text-color-secondary);
  font-size: 0.85rem;
}

.season-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 0.8rem;
}

@media (max-width: 640px) {
  .row {
    flex-direction: column;
    gap: 0;
  }
}

.upload-hint.folder-hint {
  margin: 0 0 0.8rem;
}

.folder-options {
  margin-top: 1rem;
}

.folder-errors {
  margin: 0.3rem 0 0;
  padding-left: 1.1rem;
}

.file-picker.disabled {
  pointer-events: none;
  opacity: 0.6;
}

.upload-hint {
  margin: 6px 0 0;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
</style>
