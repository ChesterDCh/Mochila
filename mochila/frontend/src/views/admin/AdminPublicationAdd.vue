<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Adicionar publicación</h1>
        <p>Sube el contenido y su portada desde el almacenamiento o la cámara del dispositivo.</p>
      </div>
      <div class="adm-actions">
        <button type="button" class="adm-btn adm-btn-ghost" @click="goSearch">
          <GlyphIcon name="search" :size="16" />
          Buscar
        </button>
        <button type="button" class="adm-btn adm-btn-ghost" @click="$refs.importFile.click()">
          <GlyphIcon name="upload" :size="16" />
          Importar
        </button>
        <button type="button" class="adm-btn adm-btn-ghost" @click="exportCatalog">
          <GlyphIcon name="download" :size="16" />
          Exportar
        </button>
        <input ref="importFile" type="file" accept="application/json,.json" hidden @change="importCatalog" />
      </div>
    </div>

    <form class="add-grid" novalidate @submit.prevent="save">
      <!-- Columna principal -->
      <div class="add-main">
        <!-- Información básica -->
        <section class="adm-card">
          <div class="adm-card-head">
            <h2><GlyphIcon name="info" :size="16" /> Información Básica</h2>
          </div>
          <div class="adm-card-body">
            <div class="add-fields">
              <label class="adm-field">
                <span>Tipología <em>(requerido)</em></span>
                <select v-model="form.type" class="adm-select" required>
                  <option value="movie">Película</option>
                  <option value="serie">Serie</option>
                  <option value="music">Música</option>
                  <option value="document">Documento</option>
                  <option value="archive">Archivo</option>
                </select>
              </label>
              <label class="adm-field">
                <span>Título <em>(requerido)</em></span>
                <input v-model.trim="form.title" class="adm-input" type="text" maxlength="90" placeholder="Nombre de la publicación" required />
                <small class="add-hint">Máx. 90 caracteres</small>
              </label>
              <label class="adm-field">
                <span>Canal <em>(requerido)</em></span>
                <input v-model.trim="form.channel" class="adm-input" type="text" list="add-channels" placeholder="Buscar canal…" required />
                <datalist id="add-channels">
                  <option v-for="c in channels" :key="c" :value="c" />
                </datalist>
              </label>
              <label class="adm-field">
                <span>Género</span>
                <select v-model.number="form.genre_id" class="adm-select">
                  <option v-for="g in genres" :key="g.id" :value="g.id">{{ g.name }}</option>
                </select>
              </label>

              <div class="adm-field add-span">
                <span>Palabras Claves <em>(requerido)</em></span>
                <div class="add-keywords">
                  <span v-for="(kw, i) in form.keywords" :key="kw" class="add-kw">
                    {{ kw }}
                    <button type="button" :aria-label="`Quitar ${kw}`" @click="form.keywords.splice(i, 1)">
                      <GlyphIcon name="close" :size="12" />
                    </button>
                  </span>
                  <input
                    v-model.trim="kwDraft"
                    class="add-kw-input"
                    type="text"
                    placeholder="Escriba una palabra clave y pulse Intro…"
                    @keydown.enter.prevent="addKeyword"
                    @keydown.,.prevent="addKeyword"
                  />
                </div>
                <small class="add-hint">{{ form.keywords.length }} palabra{{ form.keywords.length === 1 ? '' : 's' }} clave</small>
              </div>

              <label class="adm-field add-span">
                <span>Descripción <em>(requerido)</em></span>
                <textarea
                  v-model.trim="form.description"
                  class="adm-textarea"
                  maxlength="3000"
                  placeholder="Descripción de la publicación"
                  required
                />
                <small class="add-hint">{{ form.description.length }}/3000 caracteres</small>
              </label>
            </div>
          </div>
        </section>

        <!-- Contenido multimedia -->
        <section class="adm-card">
          <div class="adm-card-head">
            <h2><GlyphIcon name="film" :size="16" /> Contenido Multimedia</h2>
          </div>
          <div class="adm-card-body">
            <div class="add-media">
              <!-- Video principal -->
              <div class="add-media-block">
                <p class="add-media-title"><GlyphIcon name="video" :size="15" /> Video Principal <em>(requerido)</em></p>
                <div class="add-drop is-dark" :class="{ 'has-file': videoFile }" @click="$refs.videoFile.click()">
                  <template v-if="videoFile">
                    <GlyphIcon name="check" :size="26" />
                    <strong>{{ videoFile.name }}</strong>
                    <small>{{ formatSize(videoFile.size) }} · listo para publicar</small>
                    <span class="add-drop-actions" @click.stop>
                      <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" @click="clearVideo">Quitar</button>
                    </span>
                  </template>
                  <template v-else>
                    <GlyphIcon name="upload" :size="26" />
                    <strong>Subir video</strong>
                    <small>Click para seleccionar archivo</small>
                    <span class="add-formats">MP4, MOV, AVI, WEBM</span>
                  </template>
                </div>
                <div class="add-source-btns">
                  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" @click="$refs.videoFile.click()">
                    <GlyphIcon name="folder" :size="15" />
                    Almacenamiento
                  </button>
                  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" @click="$refs.videoCam.click()">
                    <GlyphIcon name="camera" :size="15" />
                    Cámara
                  </button>
                </div>
                <input
                  ref="videoFile"
                  type="file"
                  accept="video/mp4,video/quicktime,video/x-msvideo,video/webm,.mkv"
                  hidden
                  @change="onVideo"
                />
                <input ref="videoCam" type="file" accept="video/*" capture="environment" hidden @change="onVideo" />
              </div>

              <!-- Imagen de portada -->
              <div class="add-media-block">
                <p class="add-media-title"><GlyphIcon name="image" :size="15" /> Imagen de Portada <em>(requerido)</em></p>
                <div class="add-drop" :class="{ 'has-file': posterPreview }" @click="$refs.posterFile.click()">
                  <img v-if="posterPreview" :src="posterPreview" alt="Portada seleccionada" class="add-poster-preview" />
                  <template v-else>
                    <GlyphIcon name="image" :size="26" />
                    <strong>Seleccionar imagen</strong>
                    <small>Click para subir</small>
                    <span class="add-formats">JPG, PNG, WEBP</span>
                  </template>
                </div>
                <div class="add-source-btns">
                  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" @click="$refs.posterFile.click()">
                    <GlyphIcon name="folder" :size="15" />
                    Almacenamiento
                  </button>
                  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" @click="$refs.posterCam.click()">
                    <GlyphIcon name="camera" :size="15" />
                    Cámara
                  </button>
                  <button v-if="posterPreview" type="button" class="adm-btn adm-btn-ghost adm-btn-sm" @click="clearPoster">
                    <GlyphIcon name="trash" :size="15" />
                    Quitar
                  </button>
                </div>
                <!-- Almacenamiento del dispositivo -->
                <input
                  ref="posterFile"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  hidden
                  @change="(e) => onPoster(e, false)"
                />
                <!-- Cámara del dispositivo (móvil) -->
                <input
                  ref="posterCam"
                  type="file"
                  accept="image/*"
                  capture="environment"
                  hidden
                  @change="(e) => onPoster(e, true)"
                />
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- Columna lateral -->
      <aside class="add-side">
        <!-- Configuración -->
        <section class="adm-card">
          <div class="adm-card-head">
            <h2><GlyphIcon name="settings" :size="16" /> Configuración</h2>
          </div>
          <div class="adm-card-body">
            <div class="add-checks">
              <label class="add-check"><input v-model="form.flags.comments" type="checkbox" /> Comentarios</label>
              <label class="add-check"><input v-model="form.flags.published" type="checkbox" /> Publicado</label>
              <label class="add-check"><input v-model="form.flags.download" type="checkbox" /> Descarga</label>
              <label class="add-check"><input v-model="form.flags.international" type="checkbox" /> Internacional</label>
            </div>
            <label class="adm-field" style="margin-top: 1rem">
              <span>Clasificación <em>(requerido)</em></span>
              <select v-model="form.classification" class="adm-select" required>
                <option value="" disabled>Seleccionar</option>
                <option>Todos los públicos</option>
                <option>+7 años</option>
                <option>+12 años</option>
                <option>+16 años</option>
                <option>+18 años</option>
              </select>
            </label>
          </div>
        </section>

        <!-- Precios -->
        <section class="adm-card">
          <div class="adm-card-head">
            <h2><GlyphIcon name="dollar" :size="16" /> Precios</h2>
            <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" @click="addPrice">
              <GlyphIcon name="plus" :size="14" />
              Añadir
            </button>
          </div>
          <div class="adm-card-body">
            <p v-if="!form.prices.length" class="add-empty">Sin precios configurados</p>
            <div v-for="(price, i) in form.prices" :key="i" class="add-price-row">
              <input v-model.trim="price.concept" class="adm-input" type="text" placeholder="Concepto" />
              <input v-model.number="price.amount" class="adm-input" type="number" min="0" step="0.01" placeholder="0.00" />
              <button type="button" class="adm-op is-del" title="Quitar precio" @click="form.prices.splice(i, 1)">
                <GlyphIcon name="trash" :size="15" />
              </button>
            </div>
          </div>
        </section>

        <!-- Características adicionales -->
        <section class="adm-card">
          <div class="adm-card-head">
            <h2><GlyphIcon name="sparkles" :size="16" /> Características Adicionales</h2>
          </div>
          <div class="adm-card-body">
            <button type="button" class="adm-btn adm-btn-ghost" style="width: 100%" @click="$refs.subtitleFile.click()">
              <GlyphIcon name="subtitles" :size="16" />
              {{ form.subtitle_name || 'Cargar Subtítulo' }}
            </button>
            <small class="add-hint">Formatos SRT y VTT</small>
            <input
              ref="subtitleFile"
              type="file"
              accept=".srt,.vtt,application/x-subrip,text/vtt"
              hidden
              @change="onSubtitle"
            />

            <label class="add-playlist">
              <span><GlyphIcon name="list" :size="15" /> Lista de Reproducción</span>
              <span class="add-check">
                <input v-model="form.linkPlaylist" type="checkbox" />
                Vincular lista
              </span>
            </label>
            <select v-if="form.linkPlaylist" v-model="form.linked_playlist" class="adm-select" style="margin-top: 0.7rem">
              <option value="" disabled>Seleccionar lista…</option>
              <option v-for="p in playlists" :key="p.id" :value="p.title">{{ p.title }}</option>
            </select>
          </div>
        </section>

        <!-- Guardar -->
        <div class="add-submit">
          <button type="button" class="adm-btn adm-btn-ghost" @click="goBack">Cancelar</button>
          <button type="submit" class="adm-btn adm-btn-accent">
            <GlyphIcon name="check" :size="16" />
            Publicar
          </button>
        </div>
      </aside>
    </form>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { genres, mockPlaylists } from '@/mocks/data'
import { channels } from '@/mocks/adminData'
import { useAdminStore } from '@/stores/admin'

const router = useRouter()
const admin = useAdminStore()

const dialogTheme = {
  background: 'var(--bg-elevated)',
  color: 'var(--text)',
  confirmButtonColor: 'var(--accent)',
}

const kwDraft = ref('')
const videoFile = ref(null)
const posterPreview = ref('') // data URL (compactada) de la portada
const posterFromCamera = ref(false)

const form = reactive({
  type: 'movie',
  title: '',
  channel: '',
  genre_id: genres[0].id,
  keywords: [],
  description: '',
  classification: '',
  flags: { comments: true, published: true, download: true, international: false },
  prices: [],
  subtitle_name: '',
  linkPlaylist: false,
  linked_playlist: '',
})

const playlists = mockPlaylists

// ---- Palabras clave ----
function addKeyword() {
  const value = kwDraft.value.replace(/[,;]+$/, '').trim()
  if (!value) return
  if (!form.keywords.includes(value)) form.keywords.push(value)
  kwDraft.value = ''
}

// ---- Archivos ----
function onVideo(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  if (!file.type.startsWith('video/')) {
    Swal.fire({ icon: 'error', title: 'Archivo no válido', text: 'Seleccione un video (MP4, MOV, AVI o WEBM).', ...dialogTheme })
    return
  }
  videoFile.value = file
}

function clearVideo() {
  videoFile.value = null
}

// Lee la imagen y la compacta en un data URL para que quepa en localStorage
function onPoster(event, fromCamera) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  if (!file.type.startsWith('image/')) {
    Swal.fire({ icon: 'error', title: 'Archivo no válido', text: 'Seleccione una imagen JPG, PNG o WEBP.', ...dialogTheme })
    return
  }
  const reader = new FileReader()
  reader.onload = () => shrinkImage(reader.result, 900, 0.8).then((url) => {
    posterPreview.value = url
    posterFromCamera.value = fromCamera
  })
  reader.readAsDataURL(file)
}

function clearPoster() {
  posterPreview.value = ''
  posterFromCamera.value = false
}

// Reduce la imagen para no desbordar el almacenamiento del navegador
function shrinkImage(dataUrl, maxSide, quality) {
  return new Promise((resolve) => {
    const img = new Image()
    img.onload = () => {
      const scale = Math.min(1, maxSide / Math.max(img.width, img.height))
      if (scale === 1) return resolve(dataUrl)
      const canvas = document.createElement('canvas')
      canvas.width = Math.round(img.width * scale)
      canvas.height = Math.round(img.height * scale)
      canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height)
      resolve(canvas.toDataURL('image/jpeg', quality))
    }
    img.onerror = () => resolve(dataUrl)
    img.src = dataUrl
  })
}

function onSubtitle(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  form.subtitle_name = file.name
}

// ---- Precios ----
function addPrice() {
  form.prices.push({ concept: '', amount: 0 })
}

// ---- Importar / Exportar ----
function exportCatalog() {
  const blob = new Blob([JSON.stringify(admin.catalog, null, 2)], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `mochila-publicaciones-${new Date().toISOString().slice(0, 10)}.json`
  a.click()
  URL.revokeObjectURL(url)
  Swal.fire({ icon: 'success', title: 'Catálogo exportado', text: 'Se descargó el JSON con las publicaciones.', ...dialogTheme })
}

function importCatalog(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  const reader = new FileReader()
  reader.onload = () => {
    try {
      const data = JSON.parse(reader.result)
      const items = Array.isArray(data) ? data : [data]
      let count = 0
      for (const item of items) {
        if (!item?.title) continue
        admin.addPublication({
          title: String(item.title).slice(0, 90),
          type: ['movie', 'serie', 'music', 'document', 'archive'].includes(item.type) ? item.type : 'movie',
          description: item.description || '',
          genre_id: item.genre_id,
          release_year: item.release_year,
          poster_url: typeof item.poster_url === 'string' && item.poster_url.startsWith('http') ? item.poster_url : '',
          status: item.is_active === false ? 'draft' : 'published',
          channel: item.channel,
          keywords: item.keywords,
          classification: item.classification,
          flags: item.flags,
        })
        count++
      }
      if (!count) throw new Error('sin publicaciones válidas')
      Swal.fire({ icon: 'success', title: 'Importación completada', text: `Se añadieron ${count} publicación(es) al catálogo.`, ...dialogTheme })
    } catch {
      Swal.fire({ icon: 'error', title: 'No se pudo importar', text: 'El archivo no tiene el formato de exportación de Mochila.', ...dialogTheme })
    }
  }
  reader.readAsText(file)
}

// ---- Guardar ----
function save() {
  if (!form.title || !form.description || !form.channel) {
    return warn('Faltan datos', 'Complete título, canal y descripción (campos requeridos).')
  }
  if (!form.keywords.length) {
    return warn('Faltan palabras clave', 'Escriba al menos una palabra clave y pulse Intro.')
  }
  if (!form.classification) {
    return warn('Falta la clasificación', 'Seleccione la clasificación por edades de la publicación.')
  }
  if (!posterPreview.value) {
    return warn('Falta la imagen de portada', 'Suba una imagen desde el almacenamiento o la cámara del dispositivo.')
  }
  if (!videoFile.value) {
    return warn('Falta el video principal', 'Seleccione el archivo de video que se publicará.')
  }

  const created = admin.addPublication({
    title: form.title,
    type: form.type,
    description: form.description,
    genre_id: form.genre_id,
    release_year: new Date().getFullYear(),
    poster_url: posterPreview.value,
    backdrop_url: posterPreview.value,
    status: form.flags.published ? 'published' : 'draft',
    channel: form.channel,
    keywords: [...form.keywords],
    video_name: videoFile.value.name,
    classification: form.classification,
    flags: { ...form.flags },
    prices: form.prices.filter((p) => p.concept),
    subtitle_name: form.subtitle_name,
    linked_playlist: form.linkPlaylist ? form.linked_playlist : '',
  })

  Swal.fire({
    icon: 'success',
    title: 'Publicación adicionar',
    html: `«<strong>${escapeHtml(created.title)}</strong>» ya está en el catálogo${videoFile.value ? `<br><small>Video: ${escapeHtml(videoFile.value.name)} (${formatSize(videoFile.value.size)})</small>` : ''}${posterFromCamera.value ? '<br><small>Portada tomada con la cámara</small>' : ''}`,
    confirmButtonText: 'Ver publicaciones',
    ...dialogTheme,
  }).then(() => router.push({ name: 'AdminPublications' }))
}

function warn(title, text) {
  Swal.fire({ icon: 'warning', title, text, confirmButtonText: 'Aceptar', ...dialogTheme })
}

function goSearch() {
  router.push({ name: 'AdminPublications' })
}

function goBack() {
  router.push({ name: 'AdminPublications' })
}

function formatSize(bytes) {
  if (!bytes) return '0 KB'
  const mb = bytes / (1024 * 1024)
  return mb >= 1 ? `${mb.toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
}
</script>

<style scoped>
.add-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  gap: 1.3rem;
  align-items: start;
}

.add-main,
.add-side {
  display: flex;
  flex-direction: column;
  gap: 1.3rem;
  min-width: 0;
}

.add-main .adm-card + .adm-card,
.add-side .adm-card + .adm-card {
  margin-top: 0;
}

.add-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.add-span {
  grid-column: span 2;
}

.add-hint {
  font-size: 0.74rem;
  color: var(--text-faint);
}

.adm-field em,
.add-media-title em {
  font-style: normal;
  font-weight: 500;
  color: var(--text-faint);
}

/* ---- Palabras clave ---- */
.add-keywords {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  padding: 0.5rem 0.6rem;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface);
}

.add-keywords:focus-within {
  border-color: color-mix(in srgb, var(--accent) 60%, var(--border));
}

.add-kw {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 0.78rem;
  font-weight: 700;
}

.add-kw button {
  display: grid;
  place-items: center;
  border: 0;
  background: none;
  color: inherit;
  cursor: pointer;
  padding: 0;
}

.add-kw-input {
  flex: 1;
  min-width: 160px;
  border: 0;
  background: none;
  outline: none;
  color: var(--text);
  font-size: 0.86rem;
  font-family: inherit;
  padding: 0.25rem;
}

/* ---- Multimedia ---- */
.add-media {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.2rem;
}

.add-media-title {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.84rem;
  font-weight: 800;
  color: var(--text);
  margin-bottom: 0.6rem;
}

.add-drop {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  min-height: 190px;
  padding: 1rem;
  border: 2px dashed var(--border);
  border-radius: 14px;
  background: var(--surface);
  color: var(--text-dim);
  text-align: center;
  cursor: pointer;
  transition: border-color 0.15s ease, background 0.15s ease;
  overflow: hidden;
}

.add-drop:hover {
  border-color: var(--accent);
  background: var(--accent-soft);
}

.add-drop.is-dark {
  background: #0d1226;
  border-color: rgba(255, 255, 255, 0.16);
  color: #cfd6ee;
}

.add-drop.is-dark:hover {
  border-color: var(--accent);
  background: #111736;
}

.add-drop.has-file {
  border-style: solid;
  border-color: var(--success);
}

.add-drop strong {
  font-size: 0.9rem;
  color: var(--text);
}

.add-drop.is-dark strong {
  color: #fff;
}

.add-drop small {
  font-size: 0.78rem;
}

.add-formats {
  margin-top: 0.4rem;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  color: var(--text-faint);
}

.add-drop-actions {
  margin-top: 0.4rem;
}

.add-poster-preview {
  width: 100%;
  max-height: 220px;
  object-fit: cover;
  border-radius: 10px;
}

.add-source-btns {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 0.6rem;
}

/* ---- Configuración ---- */
.add-checks {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.6rem;
}

.add-check {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.86rem;
  color: var(--text);
  cursor: pointer;
}

.add-check input {
  width: 17px;
  height: 17px;
  accent-color: var(--accent);
}

/* ---- Precios ---- */
.add-empty {
  padding: 1.4rem 0.6rem;
  text-align: center;
  border: 1px dashed var(--border);
  border-radius: 10px;
  color: var(--text-faint);
  font-size: 0.85rem;
}

.add-price-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 100px auto;
  gap: 0.5rem;
  align-items: center;
}

.add-price-row + .add-price-row {
  margin-top: 0.55rem;
}

/* ---- Listas ---- */
.add-playlist {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
  margin-top: 1rem;
  padding-top: 0.9rem;
  border-top: 1px solid var(--border);
  font-size: 0.86rem;
  font-weight: 700;
  color: var(--text);
}

.add-playlist > span:first-child {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

/* ---- Guardar ---- */
.add-submit {
  display: flex;
  gap: 0.7rem;
}

.add-submit .adm-btn {
  flex: 1;
}

@media (max-width: 1100px) {
  .add-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 700px) {
  .add-fields,
  .add-media {
    grid-template-columns: 1fr;
  }

  .add-span {
    grid-column: span 1;
  }
}
</style>
