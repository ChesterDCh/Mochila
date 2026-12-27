<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Libros</h1>
        <p>
          Libros publicados desde el panel. El botón «Publicar» admite subir PDF, EPUB y otros formatos: aparecen en la
          sección Estanquillo.
        </p>
      </div>
      <div class="adm-actions">
        <button type="button" class="adm-btn adm-btn-ghost" @click="refresh">
          <GlyphIcon name="refresh" :size="16" />
          Actualizar
        </button>
        <button type="button" class="adm-btn adm-btn-primary" @click="openPublish">
          <GlyphIcon name="plus" :size="16" />
          Publicar
        </button>
      </div>
    </div>

    <!-- Resumen de orígenes -->
    <section class="adm-kpis" style="margin-bottom: 1.3rem">
      <article class="adm-kpi">
        <span class="adm-kpi-ico" style="--tone: var(--accent)">
          <GlyphIcon name="upload" :size="24" />
        </span>
        <span class="adm-kpi-info">
          <span>Publicados en el panel</span>
          <strong>{{ admin.panelBooks.length }}</strong>
        </span>
      </article>
      <article class="adm-kpi">
        <span class="adm-kpi-ico" style="--tone: #fbbf24">
          <GlyphIcon name="book" :size="24" />
        </span>
        <span class="adm-kpi-info">
          <span>Del feed Estanquillo</span>
          <strong>{{ feedCount }}</strong>
        </span>
      </article>
      <article class="adm-kpi">
        <span class="adm-kpi-ico" style="--tone: #22d3ee">
          <GlyphIcon name="folder" :size="24" />
        </span>
        <span class="adm-kpi-info">
          <span>Subidos por Mochila Offline</span>
          <strong>{{ offlineCount }}</strong>
        </span>
      </article>
    </section>

    <!-- Tabla de libros (los tres orígenes) -->
    <div class="adm-card">
      <div class="adm-card-head">
        <h2>Estanquillo</h2>
        <span class="adm-pill is-gray">{{ rows.length }} libros</span>
      </div>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th style="width: 64px">Portada</th>
              <th>Título</th>
              <th>Autor</th>
              <th style="width: 90px">Formato</th>
              <th style="width: 110px">Tamaño</th>
              <th style="width: 150px">Origen</th>
              <th style="width: 120px">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="book in rows" :key="`${book.source}-${book.id}`">
              <td>
                <span class="bk-cover" :class="{ 'has-img': book.cover }">
                  <img v-if="book.cover" :src="book.cover" :alt="book.title" />
                  <GlyphIcon v-else name="book" :size="17" />
                </span>
              </td>
              <td>
                <div class="adm-cell-media" style="gap: 0">
                  <span class="adm-cell-text">
                    <strong>{{ book.title }}</strong>
                    <small>{{ book.pages ? `${book.pages} páginas` : 'Sin nº de páginas' }}</small>
                  </span>
                </div>
              </td>
              <td>{{ book.author }}</td>
              <td><span class="adm-pill is-amber">{{ book.format }}</span></td>
              <td>{{ formatFileSize(book.size) }}</td>
              <td>
                <span class="adm-pill" :class="sourceClass(book.source)">{{ sourceLabel(book.source) }}</span>
              </td>
              <td>
                <div class="adm-ops">
                  <button
                    type="button"
                    class="adm-op is-edit"
                    :title="book.source === 'panel' ? 'Editar' : 'Ver en Estanquillo'"
                    @click="book.source === 'panel' ? openEdit(book) : goEstanquillo()"
                  >
                    <GlyphIcon :name="book.source === 'panel' ? 'pencil' : 'eye'" :size="16" />
                  </button>
                  <button
                    v-if="book.source === 'panel'"
                    type="button"
                    class="adm-op is-del"
                    title="Eliminar"
                    @click="remove(book)"
                  >
                    <GlyphIcon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!rows.length">
              <td colspan="7" class="adm-empty">Aún no hay libros. Pulsa «Publicar» para subir el primero.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Formulario: publicar / editar libro -->
    <AppModal v-if="modalOpen" :label="editingId ? 'Editar libro' : 'Publicar libro'" @close="closeModal">
      <form class="adm-form" @submit.prevent="save">
        <label class="adm-field adm-span-2">
          <span>Archivo del libro (PDF, EPUB, MOBI, FB2, DJVU…)</span>
          <input ref="fileInput" class="adm-input" type="file" accept=".pdf,.epub,.mobi,.fb2,.djvu,.azw3,.txt" @change="onFile" />
          <small v-if="form.file_name" class="adm-hint">
            {{ form.file_name }} · {{ formatFileSize(form.size) }}
          </small>
          <small v-else class="adm-hint">Se leen el formato y el tamaño automáticamente; el título se rellena si lo dejas vacío.</small>
        </label>

        <label class="adm-field">
          <span>Título</span>
          <input v-model.trim="form.title" class="adm-input" type="text" maxlength="120" placeholder="Título del libro" />
        </label>

        <label class="adm-field">
          <span>Autor</span>
          <input v-model.trim="form.author" class="adm-input" type="text" maxlength="90" placeholder="Nombre del autor" />
        </label>

        <label class="adm-field">
          <span>Formato</span>
          <select v-model="form.format" class="adm-select">
            <option v-for="fmt in FORMATS" :key="fmt" :value="fmt">{{ fmt }}</option>
          </select>
        </label>

        <label class="adm-field">
          <span>Páginas</span>
          <input v-model.number="form.pages" class="adm-input" type="number" min="1" max="9999" placeholder="Opcional" />
        </label>

        <label class="adm-field adm-span-2">
          <span>Sinopsis</span>
          <textarea v-model.trim="form.synopsis" class="adm-textarea" maxlength="2000" placeholder="Resumen del libro" />
        </label>

        <label class="adm-field adm-span-2">
          <span>Portada (imagen, opcional)</span>
          <input class="adm-input" type="file" accept="image/*" @change="onCover" />
          <small v-if="form.cover" class="adm-hint">Portada cargada.</small>
        </label>

        <label class="adm-field adm-span-2">
          <span>Estado</span>
          <select v-model="form.status" class="adm-select">
            <option value="published">Publicado (se muestra en Estanquillo)</option>
            <option value="draft">Borrador (oculto)</option>
          </select>
        </label>

        <div class="adm-form-actions adm-span-2">
          <button type="button" class="adm-btn adm-btn-ghost" @click="closeModal">Cancelar</button>
          <button type="submit" class="adm-btn adm-btn-accent">
            <GlyphIcon name="check" :size="16" />
            {{ editingId ? 'Guardar cambios' : 'Publicar' }}
          </button>
        </div>
      </form>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { estanquilloFeed } from '@/mocks/estanquilloFeed'
import { useAdminStore } from '@/stores/admin'
import { useOfflineStore } from '@/stores/offline'
import { formatFileSize } from '@/utils/content'

const router = useRouter()
const admin = useAdminStore()
const offline = useOfflineStore()

const dialogTheme = {
  background: 'var(--bg-elevated)',
  color: 'var(--text)',
  confirmButtonColor: 'var(--accent)',
}

const FORMATS = ['PDF', 'EPUB', 'MOBI', 'FB2', 'DJVU', 'AZW3', 'TXT']

// Tres orígenes en una sola tabla: panel (editable/borrable), feed y FTP
const rows = computed(() => [
  ...admin.panelBooks.map((b) => ({ ...b, source: 'panel' })),
  ...estanquilloFeed.map((b) => ({ ...b, source: 'feed' })),
  ...offline.books.map((b) => ({ ...b, source: 'offline' })),
])

const feedCount = computed(() => estanquilloFeed.length)
const offlineCount = computed(() => offline.books.length)

const sourceLabel = (source) => ({ panel: 'Panel', feed: 'Feed', offline: 'Offline' })[source] || source
const sourceClass = (source) => ({ panel: 'is-green', feed: 'is-gray', offline: 'is-pink' })[source] || 'is-gray'

// ---- Alta / edición ----
const modalOpen = ref(false)
const editingId = ref(null)
const fileInput = ref(null)

const blank = () => ({
  title: '',
  author: '',
  format: 'PDF',
  size: 0,
  pages: null,
  synopsis: '',
  cover: '',
  file_name: '',
  status: 'published',
})
const form = reactive(blank())

function openPublish() {
  editingId.value = null
  Object.assign(form, blank())
  modalOpen.value = true
}

function openEdit(book) {
  editingId.value = book.id
  Object.assign(form, {
    title: book.title,
    author: book.author,
    format: book.format,
    size: book.size,
    pages: book.pages,
    synopsis: book.synopsis || '',
    cover: book.cover || '',
    file_name: '',
    status: book.status || 'published',
  })
  modalOpen.value = true
}

function closeModal() {
  modalOpen.value = false
}

const stripExt = (name) => String(name).replace(/\.[^.]+$/, '')

// El archivo subido aporta formato, tamaño y (si el título está vacío) el nombre
function onFile(event) {
  const file = event.target.files?.[0]
  if (!file) return
  const ext = (file.name.split('.').pop() || '').toUpperCase()
  form.file_name = file.name
  form.size = file.size
  if (FORMATS.includes(ext)) form.format = ext
  if (!form.title) form.title = stripExt(file.name)
}

function onCover(event) {
  const file = event.target.files?.[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = () => shrinkImage(reader.result, 700, 0.8).then((url) => (form.cover = url))
  reader.readAsDataURL(file)
}

function shrinkImage(dataUrl, maxSide, quality) {
  return new Promise((resolve) => {
    const img = new Image()
    img.onload = () => {
      const scale = Math.min(1, maxSide / Math.max(img.width, img.height))
      const canvas = document.createElement('canvas')
      canvas.width = Math.round(img.width * scale)
      canvas.height = Math.round(img.height * scale)
      canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height)
      resolve(canvas.toDataURL('image/jpeg', quality))
    }
    img.onerror = () => resolve('')
    img.src = dataUrl
  })
}

function save() {
  if (!form.title) form.title = form.file_name ? stripExt(form.file_name) : 'Libro sin título'
  if (!form.author) form.author = 'Desconocido'

  if (editingId.value) {
    admin.removeBook(editingId.value)
    admin.addBook({ ...form, id: editingId.value })
    Swal.fire({ icon: 'success', title: 'Libro actualizado', text: `${form.title} ya está al día en Estanquillo.`, ...dialogTheme })
  } else {
    if (!form.file_name) {
      Swal.fire({
        icon: 'info',
        title: 'Selecciona un archivo',
        text: 'Para publicar un libro sube su PDF, EPUB u otro formato admitido.',
        ...dialogTheme,
      })
      return
    }
    admin.addBook(form)
    Swal.fire({
      icon: 'success',
      title: 'Libro publicado',
      html: `<p><strong>${escapeHtml(form.title)}</strong> ya aparece en la sección Estanquillo.</p>`,
      confirmButtonText: 'Ver en Estanquillo',
      showCancelButton: true,
      cancelButtonText: 'Seguir aquí',
      ...dialogTheme,
    }).then((res) => {
      if (res.isConfirmed) goEstanquillo()
    })
  }
  closeModal()
}

function remove(book) {
  Swal.fire({
    icon: 'warning',
    title: `¿Eliminar «${book.title}»?`,
    text: 'El libro deja de mostrarse en Estanquillo.',
    confirmButtonText: 'Eliminar',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    ...dialogTheme,
  }).then((res) => {
    if (res.isConfirmed) admin.removeBook(book.id)
  })
}

function goEstanquillo() {
  router.push({ name: 'Estanquillo' })
}

function refresh() {
  offline.persist()
  admin.persist()
  Swal.fire({ icon: 'success', title: 'Lista actualizada', text: 'Se han recargado los libros de los tres orígenes.', timer: 1400, showConfirmButton: false, ...dialogTheme })
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
}
</script>

<style scoped>
.bk-cover {
  display: grid;
  place-items: center;
  width: 38px;
  height: 52px;
  border-radius: 6px;
  background: var(--surface-hover);
  color: var(--text-faint);
  overflow: hidden;
}

.bk-cover.has-img {
  background: none;
}

.bk-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.adm-hint {
  display: block;
  margin-top: 0.35rem;
  font-size: 0.76rem;
  color: var(--text-faint);
}
</style>
