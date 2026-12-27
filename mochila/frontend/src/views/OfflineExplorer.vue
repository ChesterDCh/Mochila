<template>
  <div
    class="ftp"
    :style="{ '--ftp-icon': `${zoom}px` }"
    @dragover.prevent="dragOver = true"
    @dragleave.prevent="dragOver = false"
    @drop.prevent="onDrop"
  >
    <!-- Barra superior: título, buscador, vistas y subida -->
    <header class="ftp-top">
      <button type="button" class="ftp-back" aria-label="Volver" @click="goBack">
        <ChevronIcon direction="left" :size="17" />
      </button>

      <div class="ftp-brand">
        <img :src="logo" alt="" class="ftp-logo" />
        <span class="ftp-brand-text">
          <strong>Mochila Offline</strong>
          <small>
            <template v-if="auth.isAuthenticated">Cuenta Gestor de Mochila</template>
            <template v-else>Visitante · solo lectura</template>
          </small>
        </span>
      </div>

      <label class="ftp-search">
        <GlyphIcon name="search" :size="16" />
        <input v-model="query" type="search" placeholder="Buscar en este directorio…" aria-label="Buscar archivos" />
      </label>

      <div class="ftp-views" role="group" aria-label="Vista del directorio">
        <button
          type="button"
          :class="{ on: view === 'list' }"
          title="Vista de lista"
          aria-label="Vista de lista"
          @click="view = 'list'"
        >
          <GlyphIcon name="list" :size="17" />
        </button>
        <button
          type="button"
          :class="{ on: view === 'grid' }"
          title="Iconos pequeños"
          aria-label="Iconos pequeños"
          @click="view = 'grid'"
        >
          <GlyphIcon name="grid-dense" :size="17" />
        </button>
        <button
          type="button"
          :class="{ on: view === 'tiles' }"
          title="Iconos grandes"
          aria-label="Iconos grandes"
          @click="view = 'tiles'"
        >
          <GlyphIcon name="grid" :size="17" />
        </button>
      </div>

      <label class="ftp-zoom" title="Tamaño de los iconos">
        <span>Zoom</span>
        <input v-model.number="zoom" type="range" min="24" max="72" step="2" aria-label="Tamaño de los iconos" />
      </label>

      <button
        type="button"
        class="ftp-tool"
        :class="{ on: showTree }"
        :aria-pressed="showTree"
        title="Árbol de carpetas"
        @click="showTree = !showTree"
      >
        <GlyphIcon name="tree" :size="17" />
      </button>

      <button v-if="auth.isAuthenticated" type="button" class="btn btn-primary btn-sm ftp-upload" @click="pickFiles">
        <GlyphIcon name="upload" :size="15" />
        Subir
      </button>
      <router-link v-else class="btn btn-primary btn-sm ftp-upload" :to="{ name: 'Login', query: { redirect: '/offline' } }">
        Entrar para subir
      </router-link>
      <input ref="uploadInput" type="file" multiple hidden @change="onPick" />
    </header>

    <div class="ftp-body">
      <!-- Árbol de carpetas (como el botón "Árbol" del explorador) -->
      <aside v-if="showTree" class="ftp-tree" aria-label="Árbol de carpetas">
        <p class="ftp-tree-title">Árbol</p>
        <button
          type="button"
          class="ftp-tree-row"
          :class="{ active: currentId === 'root' }"
          :style="{ paddingLeft: '0.7rem' }"
          @click="goRoot"
        >
          <GlyphIcon name="folder" :size="15" />
          mochila
        </button>
        <button
          v-for="node in treeRows"
          :key="node.id"
          type="button"
          class="ftp-tree-row"
          :class="{ active: currentId === node.id }"
          :style="{ paddingLeft: `${0.7 + node.depth * 1.1}rem` }"
          @click="enter(node.id)"
        >
          <span class="ftp-tree-caret" :class="{ open: node.open }" @click.stop="toggleExpand(node.id)">
            <ChevronIcon :size="11" />
          </span>
          <GlyphIcon name="folder" :size="15" />
          <span class="ftp-tree-name">{{ node.name }}</span>
        </button>
      </aside>

      <main class="ftp-main" :class="{ 'is-drag': dragOver }">
        <!-- Migas de pan + acciones de la carpeta -->
        <nav class="ftp-crumbs" aria-label="Ruta del directorio">
          <button type="button" class="ftp-crumb" @click="goRoot">mochila</button>
          <template v-for="seg in crumbs" :key="seg.id">
            <span class="ftp-crumb-sep">/</span>
            <button type="button" class="ftp-crumb" :class="{ current: seg.id === currentId }" @click="enter(seg.id)">
              {{ seg.name }}
            </button>
          </template>
          <span class="ftp-crumbs-spacer" />
          <button v-if="auth.isAuthenticated && selectedIds.length" type="button" class="ftp-mini is-danger" @click="removeSelected">
            <GlyphIcon name="trash" :size="15" />
            Eliminar{{ selectedIds.length > 1 ? ` (${selectedIds.length})` : '' }}
          </button>
          <button v-if="auth.isAuthenticated" type="button" class="ftp-mini" @click="newFolder">
            <GlyphIcon name="folder-plus" :size="15" />
            Nueva carpeta
          </button>
          <button v-if="auth.isAuthenticated" type="button" class="ftp-mini" @click="pickFiles">
            <GlyphIcon name="upload" :size="15" />
            Subir aquí
          </button>
        </nav>

        <!-- Cabeceras de columnas (vista de lista) -->
        <div v-if="view === 'list'" class="ftp-head">
          <button type="button" class="ftp-head-cell name" @click="sortBy('name')">
            <span class="ftp-head-check" aria-hidden="true"></span>
            Nombre
            <GlyphIcon v-if="sortKey === 'name'" name="chevron-down" :size="12" />
          </button>
          <button type="button" class="ftp-head-cell is-size" @click="sortBy('size')">
            Tamaño
            <GlyphIcon v-if="sortKey === 'size'" name="chevron-down" :size="12" />
          </button>
          <button type="button" class="ftp-head-cell is-date" @click="sortBy('date')">
            Modificado
            <GlyphIcon v-if="sortKey === 'date'" name="chevron-down" :size="12" />
          </button>
        </div>

        <!-- Contenido -->
        <div v-if="rows.length" class="ftp-content" :class="`is-${view}`">
          <!-- Vista de lista: Nombre · Tamaño · Modificado -->
          <template v-if="view === 'list'">
            <div
              v-for="row in rows"
              :key="row.id"
              class="ftp-row"
              :class="{ sel: isSelected(row.id), dir: row.type === 'folder' }"
              tabindex="0"
              @click="onRowClick(row, $event)"
              @dblclick="open(row)"
              @keydown.enter="open(row)"
              @contextmenu.prevent="openMenu($event, row)"
            >
              <span class="ftp-row-name">
                <input
                  v-if="auth.isAuthenticated"
                  class="ftp-check"
                  type="checkbox"
                  :checked="isSelected(row.id)"
                  aria-label="Seleccionar"
                  @click.stop
                  @change="toggleSelect(row.id)"
                />
                <span class="ftp-row-icon" :style="{ color: colorOf(row) }">
                  <GlyphIcon :name="iconOf(row)" :size="Math.min(zoom * 0.62, 30)" />
                </span>
                <span class="ftp-row-label">{{ row.name }}</span>
              </span>
              <span class="ftp-row-size is-size">
                <template v-if="row.type === 'folder'">{{ countOf(row) }} elementos</template>
                <template v-else>{{ formatFileSize(row.size) }}</template>
              </span>
              <span class="ftp-row-date is-date">{{ row.date || '—' }}</span>
            </div>
          </template>

          <!-- Iconos pequeños / grandes -->
          <template v-else>
            <button
              v-for="row in rows"
              :key="row.id"
              type="button"
              class="ftp-cell"
              :class="{ sel: isSelected(row.id) }"
              @click="onRowClick(row, $event)"
              @dblclick="open(row)"
              @contextmenu.prevent="openMenu($event, row)"
            >
              <span class="ftp-cell-icon" :style="{ color: colorOf(row) }">
                <GlyphIcon :name="iconOf(row)" :size="zoom" />
              </span>
              <span class="ftp-cell-name">{{ row.name }}</span>
              <span v-if="view === 'tiles'" class="ftp-cell-size">
                <template v-if="row.type === 'folder'">{{ countOf(row) }} elementos</template>
                <template v-else>{{ formatFileSize(row.size) }}</template>
              </span>
            </button>
          </template>
        </div>

        <div v-else class="ftp-empty">
          <GlyphIcon name="folder" :size="44" />
          <p>
            <template v-if="query">Sin resultados para «{{ query }}»</template>
            <template v-else>Carpeta vacía</template>
          </p>
          <small v-if="!query && auth.isAuthenticated">Arrastra archivos hasta aquí o pulsa «Subir» para añadir contenido.</small>
          <small v-else-if="!query">Los archivos de esta carpeta aparecen en la sección de la plataforma que corresponde a su formato.</small>
        </div>

        <!-- Barra de estado con la leyenda de formatos -->
        <footer class="ftp-status">
          <span>{{ counts.folders }} carpeta(s) · {{ counts.files }} archivo(s) · {{ formatFileSize(counts.size) }}</span>
          <span class="ftp-legend">
            <i style="color: #fbbf24">PDF/EPUB</i> → Estanquillo ·
            <i style="color: #22d3ee">MP3</i> → Música ·
            <i style="color: #f472b6">MP4</i> → Películas, Series y Colecciones ·
            <i style="color: #a78bfa">APK</i> → Documentos ·
            <i style="color: #fb923c">ZIP</i> → Archivos
          </span>
        </footer>
      </main>
    </div>

    <!-- Menú contextual (click derecho) -->
    <div
      v-if="menu.open"
      class="ftp-menu"
      :style="{ top: `${menu.y}px`, left: `${menu.x}px` }"
      @click.stop
      @contextmenu.prevent
    >
      <button type="button" class="ftp-menu-item" @click="menuOpen"><GlyphIcon name="eye" :size="15" /> Abrir</button>
      <button type="button" class="ftp-menu-item" :disabled="!canManage(menu.row)" @click="menuRename">
        <GlyphIcon name="pencil" :size="15" /> Renombrar
      </button>
      <button type="button" class="ftp-menu-item" :disabled="!canManage(menu.row)" @click="menuMove">
        <GlyphIcon name="folder" :size="15" /> Mover a carpeta
      </button>
      <div class="ftp-menu-sep"></div>
      <button type="button" class="ftp-menu-item is-danger" :disabled="!canManage(menu.row)" @click="menuDelete">
        <GlyphIcon name="trash" :size="15" /> Eliminar
      </button>
    </div>

    <!-- Detalle del archivo seleccionado (doble clic) -->
    <AppModal v-if="detail" :label="detail.name" @close="detail = null">
      <div class="ftp-detail">
        <span class="ftp-detail-icon" :style="{ color: colorOf(detail) }">
          <GlyphIcon :name="iconOf(detail)" :size="46" />
        </span>
        <h2>{{ detail.name }}</h2>
        <dl class="ftp-detail-grid">
          <div>
            <dt>Tipo</dt>
            <dd>{{ detail.type === 'folder' ? 'Carpeta' : `${(extOf(detail.name) || 'sin extensión').toUpperCase()} · ${kindLabel(detail)}` }}</dd>
          </div>
          <div>
            <dt>Tamaño</dt>
            <dd>{{ detail.type === 'folder' ? `${countOf(detail)} elementos` : formatFileSize(detail.size) }}</dd>
          </div>
          <div>
            <dt>Modificado</dt>
            <dd>{{ detail.date || '—' }}</dd>
          </div>
          <div>
            <dt>Ruta</dt>
            <dd class="ftp-detail-path">{{ detailPath }}</dd>
          </div>
        </dl>

        <div v-if="detail.type === 'file'" class="ftp-detail-dest">
          <p>
            <GlyphIcon name="sparkles" :size="15" />
            <strong>Se muestra en:</strong> {{ sectionOf(detail.name).label }}
          </p>
          <small>La plataforma decide la sección por la extensión del archivo.</small>
        </div>
      </div>

      <template #footer>
        <button v-if="auth.isAuthenticated && detail.type === 'file'" type="button" class="btn btn-ghost" @click="removeDetail">
          <GlyphIcon name="trash" :size="15" />
          Eliminar
        </button>
        <button
          v-if="detail.type === 'file' && sectionOf(detail.name).route"
          type="button"
          class="btn btn-primary"
          @click="goToSection"
        >
          Ir a la sección
          <GlyphIcon name="arrow-up-right" :size="15" />
        </button>
        <button v-else type="button" class="btn btn-primary" @click="detail = null">Cerrar</button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import ChevronIcon from '@/components/ui/icons/ChevronIcon.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { useAuthStore } from '@/stores/auth'
import { useOfflineStore, extOf, kindOf, sectionOf } from '@/stores/offline'
import { formatFileSize } from '@/utils/content'
import logo from '@/assets/icons/mochila-logo.png'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const offline = useOfflineStore()

const dialogTheme = {
  background: 'var(--bg-elevated)',
  color: 'var(--text)',
  confirmButtonColor: 'var(--accent)',
}

// ---- Preferencias de vista (lista / iconos / zoom / árbol) ----------
function loadPrefs() {
  try {
    return JSON.parse(localStorage.getItem('mochila_ftp_prefs') || '{}') || {}
  } catch {
    return {}
  }
}
const prefs = loadPrefs()
const view = ref(['list', 'grid', 'tiles'].includes(prefs.view) ? prefs.view : 'list')
const zoom = ref(Number(prefs.zoom) || 40)
const showTree = ref(typeof prefs.tree === 'boolean' ? prefs.tree : window.innerWidth > 1024)

watch([view, zoom, showTree], () => {
  try {
    localStorage.setItem('mochila_ftp_prefs', JSON.stringify({ view: view.value, zoom: zoom.value, tree: showTree.value }))
  } catch {
    /* almacenamiento no disponible */
  }
})

// ---- Navegación por carpetas ---------------------------------------
const ROOT_IMMUTABLE = new Set(['root', 'aplicaciones', 'terruno', 'educacion', 'estanquillo', 'lodox', 'cuba', 'mundo', 'utilisimo'])
const currentId = ref('root')
const query = ref('')
const selectedIds = ref([])
const detail = ref(null)
const dragOver = ref(false)
const sortKey = ref('name')
const sortDir = ref('asc')
const uploadInput = ref(null)
const menu = ref({ open: false, x: 0, y: 0, row: null })

function isSelected(id) {
  return selectedIds.value.includes(id)
}
function toggleSelect(id) {
  selectedIds.value = isSelected(id) ? selectedIds.value.filter((x) => x !== id) : [...selectedIds.value, id]
}
function onRowClick(row, event) {
  if (event?.ctrlKey || event?.metaKey) {
    toggleSelect(row.id)
  } else {
    selectedIds.value = [row.id]
  }
}
function clearSelection() {
  selectedIds.value = []
}
function canManage(row) {
  if (!row) return false
  return auth.isAuthenticated && !ROOT_IMMUTABLE.has(row.id)
}
function closeMenu() {
  menu.value = { open: false, x: 0, y: 0, row: null }
}
function openMenu(event, row) {
  selectedIds.value = [row.id]
  const pad = 8
  const w = 210
  const h = 190
  const x = Math.min(event.clientX, window.innerWidth - w - pad)
  const y = Math.min(event.clientY, window.innerHeight - h - pad)
  menu.value = { open: true, x, y, row }
}

const current = computed(() => offline.find(currentId.value) || offline.root)
const crumbs = computed(() => offline.pathOf(currentId.value).slice(1)) // sin "mochila"

const rows = computed(() => {
  const dir = sortDir.value === 'asc' ? 1 : -1
  const q = query.value.trim().toLowerCase()
  let list = [...(current.value?.children || [])]
  if (q) list = list.filter((n) => n.name.toLowerCase().includes(q))
  list.sort((a, b) => {
    if (a.type !== b.type) return a.type === 'folder' ? -1 : 1
    if (sortKey.value === 'size') return ((a.size || 0) - (b.size || 0)) * dir
    if (sortKey.value === 'date') return String(a.date || '').localeCompare(String(b.date || '')) * dir
    return a.name.localeCompare(b.name, 'es') * dir
  })
  return list
})

const counts = computed(() => {
  const children = current.value?.children || []
  return {
    folders: children.filter((n) => n.type === 'folder').length,
    files: children.filter((n) => n.type === 'file').length,
    size: children.filter((n) => n.type === 'file').reduce((sum, n) => sum + (n.size || 0), 0),
  }
})

const detailPath = computed(() => (detail.value ? offline.pathOf(detail.value.id).map((s) => s.name).join(' / ') : ''))

// ---- Árbol lateral --------------------------------------------------
const expanded = ref(['root'])
const treeRows = computed(() => {
  const out = []
  const walk = (nodes, depth) => {
    for (const n of nodes) {
      if (n.type !== 'folder' || n.id === 'root') continue
      const open = expanded.value.includes(n.id)
      out.push({ id: n.id, name: n.name, depth, open })
      if (open && n.children) walk(n.children, depth + 1)
    }
  }
  walk(offline.tree, 0)
  return out
})

function toggleExpand(id) {
  expanded.value = expanded.value.includes(id) ? expanded.value.filter((x) => x !== id) : [...expanded.value, id]
}

function expandPath(id) {
  const path = offline.pathOf(id)
  expanded.value = path.map((s) => s.id)
}

function enter(id) {
  const node = offline.find(id)
  if (!node || node.type !== 'folder') return
  currentId.value = id
  query.value = ''
  clearSelection()
  detail.value = null
  closeMenu()
  expandPath(id)
}

function goRoot() {
  enter('root')
}

function sortBy(key) {
  if (sortKey.value === key) sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  else {
    sortKey.value = key
    sortDir.value = 'asc'
  }
}

function open(row) {
  selectedIds.value = [row.id]
  closeMenu()
  if (row.type === 'folder') enter(row.id)
  else detail.value = row
}

function goBack() {
  if (currentId.value !== 'root') goRoot()
  else router.back()
}

// ---- Iconos y colores por formato -----------------------------------
const KIND_ICON = {
  app: 'grid',
  doc: 'file',
  archive: 'layers',
  video: 'video',
  audio: 'music',
  audiobook: 'book',
  book: 'book',
  subtitle: 'subtitles',
  image: 'image',
  other: 'file',
}
const KIND_COLOR = {
  app: '#a78bfa',
  doc: '#34d399',
  archive: '#fb923c',
  video: '#f472b6',
  audio: '#22d3ee',
  audiobook: '#fbbf24',
  book: '#fbbf24',
  subtitle: '#94a3b8',
  image: '#60a5fa',
  other: '#94a3b8',
}
const KIND_LABEL = {
  app: 'Aplicación Android',
  doc: 'Documento',
  archive: 'Archivo comprimido',
  video: 'Video',
  audio: 'Audio',
  audiobook: 'Audiolibro',
  book: 'Libro',
  subtitle: 'Subtítulo',
  image: 'Imagen',
  other: 'Archivo',
}

const iconOf = (row) => (row.type === 'folder' ? 'folder' : KIND_ICON[kindOf(row.name)] || 'file')
const colorOf = (row) => (row.type === 'folder' ? '#facc15' : KIND_COLOR[kindOf(row.name)] || '#94a3b8')
const kindLabel = (row) => KIND_LABEL[kindOf(row.name)] || 'Archivo'
const countOf = (row) => (row.children || []).length

// ---- Subida de contenido (cuenta Gestor de Mochila) ------------------
function pickFiles() {
  if (!auth.isAuthenticated) return gateLogin()
  uploadInput.value?.click()
}

function onPick(event) {
  handleFiles(event.target.files)
  event.target.value = ''
}

function onDrop(event) {
  dragOver.value = false
  handleFiles(event.dataTransfer?.files)
}

function gateLogin() {
  Swal.fire({
    icon: 'info',
    title: 'Se necesita una cuenta Gestor',
    text: 'Inicia sesión para subir contenido a Mochila Offline.',
    confirmButtonText: 'Iniciar sesión',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    ...dialogTheme,
  }).then((res) => {
    if (res.isConfirmed) router.push({ name: 'Login', query: { redirect: '/offline' } })
  })
}

function handleFiles(fileList) {
  const files = [...(fileList || [])]
  if (!files.length) return
  if (!auth.isAuthenticated) return gateLogin()

  const added = offline.uploadFiles(currentId.value, files)
  if (!added.length) return

  // Resumen agrupado por la sección de la plataforma de destino
  const groups = new Map()
  for (const item of added) {
    const key = item.section.label
    if (!groups.has(key)) groups.set(key, [])
    groups.get(key).push(item.name)
  }
  const lines = [...groups.entries()].map(
    ([label, names]) =>
      `<div class="ftp-alert-row"><strong>${label}</strong><small>${names
        .map((n) => escapeHtml(n))
        .join(', ')}</small></div>`,
  )
  Swal.fire({
    icon: 'success',
    title: `${added.length} archivo(s) subido(s)`,
    html: `<div class="ftp-alert">${lines.join('')}</div><small class="ftp-alert-note">Ya aparecen en su sección de la plataforma.</small>`,
    confirmButtonText: 'Ver en el directorio',
    ...dialogTheme,
  })
}

async function newFolder() {
  if (!auth.isAuthenticated) return gateLogin()
  const { value } = await Swal.fire({
    title: 'Nueva carpeta',
    input: 'text',
    inputLabel: `Carpeta dentro de «${current.value?.name || 'mochila'}»`,
    inputValue: '',
    confirmButtonText: 'Crear',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    inputValidator: (v) => (!v.trim() || !/[a-z0-9]/i.test(v) ? 'Escribe un nombre válido' : undefined),
    ...dialogTheme,
  })
  if (!value) return
  const node = offline.createFolder(currentId.value, value)
  if (node) enter(node.id)
}

function removableIds(ids) {
  return ids.filter((id) => !ROOT_IMMUTABLE.has(id))
}

async function removeSelected() {
  const ids = removableIds(selectedIds.value)
  if (!ids.length) {
    Swal.fire({ icon: 'info', title: 'Nada que eliminar', text: 'Las carpetas predeterminadas de la raíz no se pueden eliminar.', ...dialogTheme })
    return
  }
  const res = await Swal.fire({
    icon: 'warning',
    title: `¿Eliminar ${ids.length} elemento(s)?`,
    text: 'Se quitan del directorio y de las secciones de la plataforma.',
    confirmButtonText: 'Eliminar',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    ...dialogTheme,
  })
  if (!res.isConfirmed) return
  ids.forEach((id) => offline.removeNode(id))
  clearSelection()
}

function removeDetail() {
  const node = detail.value
  if (!node) return
  if (ROOT_IMMUTABLE.has(node.id)) {
    Swal.fire({ icon: 'info', title: 'Carpeta protegida', text: 'Las carpetas predeterminadas de la raíz no se pueden eliminar.', ...dialogTheme })
    return
  }
  Swal.fire({
    icon: 'warning',
    title: `¿Eliminar «${node.name}»?`,
    text: 'Se quita del directorio y de las secciones de la plataforma.',
    confirmButtonText: 'Eliminar',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    ...dialogTheme,
  }).then((res) => {
    if (!res.isConfirmed) return
    offline.removeNode(node.id)
    detail.value = null
    clearSelection()
  })
}

function menuOpen() {
  const row = menu.value.row
  closeMenu()
  if (row) open(row)
}

async function menuRename() {
  const row = menu.value.row
  closeMenu()
  if (!row || !canManage(row)) return
  const { value } = await Swal.fire({
    title: 'Renombrar',
    input: 'text',
    inputValue: row.name,
    confirmButtonText: 'Guardar',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    inputValidator: (v) => (!v.trim() ? 'Escribe un nombre' : undefined),
    ...dialogTheme,
  })
  if (!value) return
  offline.renameNode(row.id, value)
}

function flattenFolders(nodes, depth = 0, out = []) {
  for (const n of nodes) {
    if (n.type !== 'folder') continue
    out.push({ id: n.id, name: `${'— '.repeat(depth)}${n.name}` })
    if (n.children) flattenFolders(n.children, depth + 1, out)
  }
  return out
}

async function menuMove() {
  const row = menu.value.row
  closeMenu()
  if (!row || !canManage(row)) return
  const folders = flattenFolders(offline.tree).filter((f) => f.id !== row.id)
  const inputOptions = {}
  folders.forEach((f) => {
    inputOptions[f.id] = f.name
  })
  const { value } = await Swal.fire({
    title: `Mover «${row.name}»`,
    input: 'select',
    inputOptions,
    inputPlaceholder: 'Selecciona una carpeta destino',
    showCancelButton: true,
    confirmButtonText: 'Mover',
    cancelButtonText: 'Cancelar',
    inputValidator: (v) => (!v ? 'Selecciona una carpeta destino' : undefined),
    ...dialogTheme,
  })
  if (!value) return
  const ok = offline.moveNode(row.id, value)
  if (!ok) Swal.fire({ icon: 'error', title: 'No se pudo mover', text: 'Comprueba que la carpeta destino sea válida.', ...dialogTheme })
}

async function menuDelete() {
  const row = menu.value.row
  closeMenu()
  if (!row || !canManage(row)) return
  const res = await Swal.fire({
    icon: 'warning',
    title: `¿Eliminar «${row.name}»?`,
    text: 'Se quita del directorio y de las secciones de la plataforma.',
    confirmButtonText: 'Eliminar',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    ...dialogTheme,
  })
  if (!res.isConfirmed) return
  offline.removeNode(row.id)
  clearSelection()
}

function goToSection() {
  const target = sectionOf(detail.value?.name || '')
  if (!target.route) return
  detail.value = null
  router.push(target.route)
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
}

// ---- Apertura con ?folder= (chips de la portada) --------------------
const slugifyLocal = (text) =>
  String(text)
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9]+/g, '-')

function findBySlugName(slug) {
  let hit = null
  const walk = (nodes) => {
    for (const n of nodes) {
      if (n.type !== 'folder') continue
      if (slugifyLocal(n.name) === slug) {
        hit = n
        return
      }
      if (n.children) walk(n.children)
      if (hit) return
    }
  }
  walk(offline.tree)
  return hit
}

function onGlobalClick() {
  if (menu.value.open) closeMenu()
}

onMounted(() => {
  window.addEventListener('click', onGlobalClick)
  window.addEventListener('scroll', onGlobalClick, true)
  const want = route.query.folder ? String(route.query.folder) : ''
  if (!want) return
  const node = offline.find(want) || findBySlugName(want)
  if (node && node.type === 'folder') enter(node.id)
})

onBeforeUnmount(() => {
  window.removeEventListener('click', onGlobalClick)
  window.removeEventListener('scroll', onGlobalClick, true)
})

watch(
  () => route.query.folder,
  (want) => {
    if (!want) return
    const node = offline.find(String(want)) || findBySlugName(String(want))
    if (node && node.type === 'folder') enter(node.id)
  },
)
</script>

<style scoped>
.ftp {
  display: flex;
  flex-direction: column;
  min-height: calc(100dvh - var(--header-height, 64px));
  background: var(--bg);
  color: var(--text);
}

/* ---- Barra superior ---- */
.ftp-top {
  position: sticky;
  top: 0;
  z-index: 5;
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
  padding: 0.65rem 1rem;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  box-shadow: var(--shadow-soft);
}

.ftp-back {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text-dim);
  cursor: pointer;
}

.ftp-back:hover {
  color: var(--text);
  border-color: var(--accent);
}

.ftp-brand {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
}

.ftp-logo {
  width: 30px;
  height: 30px;
  object-fit: contain;
}

.ftp-brand-text {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.ftp-brand-text strong {
  font-size: 0.95rem;
}

.ftp-brand-text small {
  font-size: 0.7rem;
  color: var(--text-faint);
}

.ftp-search {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex: 1;
  min-width: 170px;
  max-width: 340px;
  margin-left: auto;
  padding: 0.4rem 0.7rem;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--bg);
  color: var(--text-faint);
}

.ftp-search input {
  flex: 1;
  min-width: 0;
  border: 0;
  background: none;
  outline: none;
  color: var(--text);
  font: inherit;
  font-size: 0.86rem;
}

.ftp-views {
  display: inline-flex;
  gap: 2px;
  padding: 3px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--bg);
}

.ftp-views button,
.ftp-tool {
  display: grid;
  place-items: center;
  width: 34px;
  height: 30px;
  border: 0;
  border-radius: 9px;
  background: transparent;
  color: var(--text-dim);
  cursor: pointer;
}

.ftp-views button.on,
.ftp-tool.on {
  background: var(--accent-soft);
  color: var(--accent);
}

.ftp-tool {
  width: 38px;
  height: 38px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--bg);
}

.ftp-zoom {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--text-faint);
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.ftp-zoom input {
  width: 96px;
  accent-color: var(--accent);
}

/* ---- Cuerpo ---- */
.ftp-body {
  display: flex;
  flex: 1;
  min-height: 0;
}

.ftp-tree {
  width: 240px;
  flex-shrink: 0;
  padding: 0.7rem 0.5rem;
  border-right: 1px solid var(--border);
  background: var(--surface);
  overflow-y: auto;
  max-height: calc(100dvh - var(--header-height, 64px) - 64px);
}

.ftp-tree-title {
  padding: 0.2rem 0.6rem 0.5rem;
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--text-faint);
}

.ftp-tree-row {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  width: 100%;
  padding: 0.42rem 0.6rem;
  border: 0;
  border-radius: 9px;
  background: none;
  color: var(--text-dim);
  font-size: 0.85rem;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
}

.ftp-tree-row:hover {
  background: var(--surface-hover);
  color: var(--text);
}

.ftp-tree-row.active {
  background: var(--accent-soft);
  color: var(--accent);
}

.ftp-tree-caret {
  display: grid;
  place-items: center;
  width: 14px;
  flex-shrink: 0;
  transform: rotate(-90deg);
  transition: transform 0.15s ease;
}

.ftp-tree-caret.open {
  transform: rotate(0deg);
}

.ftp-tree-name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ftp-main {
  position: relative;
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  padding: 0.8rem 1rem 0;
}

.ftp-main.is-drag::after {
  content: 'Suelta los archivos para subirlos';
  position: absolute;
  inset: 0.6rem;
  display: grid;
  place-items: center;
  border: 2px dashed var(--accent);
  border-radius: var(--radius-md);
  background: color-mix(in srgb, var(--accent) 12%, transparent);
  color: var(--accent);
  font-weight: 800;
  z-index: 4;
  pointer-events: none;
}

/* ---- Migas ---- */
.ftp-crumbs {
  display: flex;
  align-items: center;
  gap: 0.15rem;
  flex-wrap: wrap;
  padding-bottom: 0.6rem;
}

.ftp-crumb {
  border: 0;
  background: none;
  padding: 0.25rem 0.4rem;
  border-radius: 8px;
  color: var(--text-dim);
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
}

.ftp-crumb:hover {
  background: var(--surface-hover);
  color: var(--text);
}

.ftp-crumb.current {
  color: var(--accent);
}

.ftp-crumb-sep {
  color: var(--text-faint);
}

.ftp-crumbs-spacer {
  flex: 1;
}

.ftp-mini {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.7rem;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text-dim);
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
}

.ftp-mini:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.ftp-mini.is-danger {
  color: #ef4444;
  border-color: rgba(239, 68, 68, 0.35);
}

.ftp-mini.is-danger:hover {
  background: rgba(239, 68, 68, 0.08);
  border-color: #ef4444;
  color: #ef4444;
}

.ftp-menu {
  position: fixed;
  z-index: 60;
  min-width: 190px;
  padding: 0.35rem;
  border-radius: 12px;
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-card);
}

.ftp-menu-item {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  width: 100%;
  padding: 0.6rem 0.7rem;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text);
  font-size: 0.86rem;
  font-weight: 600;
  cursor: pointer;
  text-align: left;
}

.ftp-menu-item:hover:not(:disabled) {
  background: var(--surface-hover);
}

.ftp-menu-item:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.ftp-menu-item.is-danger { color: #ef4444; }
.ftp-menu-sep { height: 1px; background: var(--border); margin: 0.3rem 0.2rem; }

/* ---- Cabeceras de columna ---- */
.ftp-head {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 120px 130px;
  gap: 0.6rem;
  padding: 0.4rem 0.75rem;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  background: var(--surface);
}

.ftp-head-cell {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  border: 0;
  background: none;
  color: var(--text-faint);
  font-size: 0.74rem;
  font-weight: 800;
  letter-spacing: 0.07em;
  text-transform: uppercase;
  cursor: pointer;
}

.ftp-head-cell:hover {
  color: var(--text);
}

/* ---- Contenido ---- */
.ftp-content {
  flex: 1;
  min-height: 220px;
  padding: 0.4rem 0 1rem;
}

/* Lista */
.ftp-content.is-list {
  display: flex;
  flex-direction: column;
}

.ftp-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 120px 130px;
  gap: 0.6rem;
  align-items: center;
  padding: 0.45rem 0.75rem;
  border-radius: 10px;
  cursor: default;
}

.ftp-row:hover {
  background: var(--surface-hover);
}

.ftp-row.sel {
  background: var(--accent-soft);
  outline: 1px solid color-mix(in srgb, var(--accent) 55%, transparent);
}

.ftp-row-icon {
  display: grid;
  place-items: center;
  width: calc(var(--ftp-icon) * 0.75);
  min-width: 26px;
}

.ftp-row-name {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
  font-size: 0.9rem;
  font-weight: 600;
}

.ftp-row-label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ftp-check {
  width: 16px;
  height: 16px;
  accent-color: var(--accent);
  flex-shrink: 0;
}

.ftp-row.dir .ftp-row-name {
  color: var(--text);
}

.ftp-row-size,
.ftp-row-date {
  font-size: 0.8rem;
  color: var(--text-faint);
}

/* Rejillas */
.ftp-content.is-grid,
.ftp-content.is-tiles {
  display: grid;
  gap: 0.6rem;
  align-content: start;
}

.ftp-content.is-grid {
  grid-template-columns: repeat(auto-fill, minmax(calc(var(--ftp-icon) + 66px), 1fr));
}

.ftp-content.is-tiles {
  grid-template-columns: repeat(auto-fill, minmax(calc(var(--ftp-icon) + 120px), 1fr));
}

.ftp-cell {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
  padding: 0.8rem 0.5rem;
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  background: var(--surface);
  color: var(--text);
  cursor: default;
  text-align: center;
}

.ftp-cell:hover {
  border-color: var(--border);
  background: var(--surface-hover);
}

.ftp-cell.sel {
  border-color: var(--accent);
  background: var(--accent-soft);
}

.ftp-cell-icon {
  display: grid;
  place-items: center;
  min-height: var(--ftp-icon);
}

.ftp-cell-name {
  font-size: 0.8rem;
  font-weight: 600;
  line-height: 1.25;
  overflow-wrap: anywhere;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.ftp-cell-size {
  font-size: 0.72rem;
  color: var(--text-faint);
}

.ftp-empty {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  min-height: 240px;
  color: var(--text-faint);
  text-align: center;
  border: 1px dashed var(--border);
  border-radius: var(--radius-md);
  margin-bottom: 1rem;
}

.ftp-empty p {
  font-weight: 700;
  color: var(--text-dim);
}

/* ---- Estado ---- */
.ftp-status {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  padding: 0.55rem 0.2rem 0.7rem;
  border-top: 1px solid var(--border);
  font-size: 0.76rem;
  color: var(--text-faint);
}

.ftp-legend i {
  font-style: normal;
  font-weight: 800;
}

/* ---- Detalle ---- */
.ftp-detail {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.7rem;
  text-align: center;
}

.ftp-detail h2 {
  font-size: 1.1rem;
  overflow-wrap: anywhere;
}

.ftp-detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
  width: 100%;
  margin-top: 0.4rem;
  text-align: left;
}

.ftp-detail-grid dt {
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--text-faint);
}

.ftp-detail-grid dd {
  font-size: 0.88rem;
  font-weight: 600;
}

.ftp-detail-path {
  overflow-wrap: anywhere;
}

.ftp-detail-dest {
  width: 100%;
  padding: 0.8rem 1rem;
  border: 1px solid color-mix(in srgb, var(--accent) 40%, var(--border));
  border-radius: var(--radius-md);
  background: var(--accent-soft);
  text-align: left;
}

.ftp-detail-dest p {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.9rem;
}

.ftp-detail-dest small {
  color: var(--text-dim);
}

/* ---- Responsive ---- */
@media (max-width: 900px) {
  .ftp-body {
    flex-direction: column;
  }

  .ftp-tree {
    width: 100%;
    max-height: 200px;
    border-right: 0;
    border-bottom: 1px solid var(--border);
  }

  .ftp-zoom {
    display: none;
  }
}

@media (max-width: 700px) {
  .ftp-head,
  .ftp-row {
    grid-template-columns: minmax(0, 1fr) 92px;
  }

  .ftp-head-cell.is-date,
  .ftp-row-date {
    display: none;
  }

  .ftp-brand-text small {
    display: none;
  }

  .ftp-search {
    order: 5;
    max-width: none;
    flex-basis: 100%;
    margin-left: 0;
  }
}
</style>
