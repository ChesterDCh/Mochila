<template>
  <div class="est container">
    <header class="est-head">
      <img :src="iconEstanquillo" alt="" class="est-icon" />
      <div class="est-titles">
        <h1>Estanquillo</h1>
        <p>
          Libros y audiolibros del feed de <a href="https://estanquillo.cubava.cu/" target="_blank" rel="noopener">estanquillo.cubava.cu</a>,
          del Panel de Control y de Mochila Offline.
        </p>
      </div>
      <span class="est-chip"><GlyphIcon name="book" :size="14" /> {{ books.length }} libros</span>
      <span class="est-chip"><GlyphIcon name="play" :size="14" /> {{ audiobooks.length }} audiolibros</span>
      <label class="est-search">
        <GlyphIcon name="search" :size="15" />
        <input v-model="query" type="search" placeholder="Buscar por título o autor…" aria-label="Buscar libros" />
      </label>
    </header>

    <nav class="est-tabs" role="tablist">
      <button type="button" role="tab" :aria-selected="tab === 'books'" :class="{ on: tab === 'books' }" @click="tab = 'books'">
        <GlyphIcon name="book" :size="16" />
        Libros <span>{{ books.length }}</span>
      </button>
      <button type="button" role="tab" :aria-selected="tab === 'audio'" :class="{ on: tab === 'audio' }" @click="tab = 'audio'">
        <GlyphIcon name="music" :size="16" />
        Audiolibros <span>{{ audiobooks.length }}</span>
      </button>
    </nav>

    <!-- Libros: portadas del feed + subidos desde /panel y el FTP -->
    <div v-if="tab === 'books'" class="est-grid">
      <article v-for="book in filteredBooks" :key="book.id" class="est-book">
        <div class="est-cover" :class="{ 'has-img': book.cover }">
          <img v-if="book.cover" :src="book.cover" :alt="book.title" loading="lazy" />
          <template v-else>
            <span class="est-cover-title">{{ book.title }}</span>
            <span class="est-cover-author">{{ book.author }}</span>
            <span class="est-cover-fmt">{{ book.format }}</span>
          </template>
        </div>
        <h3>{{ book.title }}</h3>
        <p class="est-author">{{ book.author }}</p>
        <div class="est-meta">
          <span class="est-fmt">{{ book.format }}</span>
          <span v-if="book.pages">{{ book.pages }} pág.</span>
          <span>{{ formatFileSize(book.size) }}</span>
        </div>
        <span class="est-origin" :data-source="book.source">{{ originLabel(book.source) }}</span>
        <div class="est-actions">
          <button type="button" class="btn btn-primary btn-sm" @click="openBook = book">Abrir</button>
          <button type="button" class="btn btn-ghost btn-sm" title="Descargar" @click="download(book)">
            <GlyphIcon name="download" :size="15" />
          </button>
          <button
            v-if="book.source === 'panel'"
            type="button"
            class="btn btn-ghost btn-sm"
            title="Quitar del panel"
            @click="removePanelBook(book)"
          >
            <GlyphIcon name="trash" :size="15" />
          </button>
        </div>
      </article>

      <p v-if="!filteredBooks.length" class="est-empty">Sin libros para «{{ query }}».</p>
    </div>

    <!-- Audiolibros con su propio reproductor -->
    <div v-else class="est-audios">
      <AudiobookPlayer v-for="audio in filteredAudio" :key="audio.id" :book="audio" />
      <p v-if="!filteredAudio.length" class="est-empty">Sin audiolibros para «{{ query }}».</p>
    </div>

    <!-- Lector de libro -->
    <AppModal v-if="openBook" :label="openBook.title" @close="openBook = null">
      <div class="est-reader">
        <div class="est-cover est-reader-cover" :class="{ 'has-img': openBook.cover }">
          <img v-if="openBook.cover" :src="openBook.cover" :alt="openBook.title" />
          <template v-else>
            <span class="est-cover-title">{{ openBook.title }}</span>
            <span class="est-cover-author">{{ openBook.author }}</span>
            <span class="est-cover-fmt">{{ openBook.format }}</span>
          </template>
        </div>
        <div class="est-reader-body">
          <h2>{{ openBook.title }}</h2>
          <p class="est-author">{{ openBook.author }} · {{ openBook.year || '—' }} · {{ openBook.format }}</p>
          <p class="est-reader-syn">{{ openBook.synopsis }}</p>
          <div class="est-reader-text">
            <p v-for="(para, i) in excerptParagraphs" :key="i">{{ para }}</p>
          </div>
          <span class="est-origin" :data-source="openBook.source">{{ originLabel(openBook.source) }}</span>
        </div>
      </div>

      <template #footer>
        <button type="button" class="btn btn-primary" @click="download(openBook)">
          <GlyphIcon name="download" :size="15" />
          Descargar {{ openBook.format }}
        </button>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import AppModal from '@/components/ui/AppModal.vue'
import AudiobookPlayer from '@/components/media/AudiobookPlayer.vue'
import { estanquilloFeed, estanquilloAudiobooks } from '@/mocks/estanquilloFeed'
import { useAdminStore } from '@/stores/admin'
import { useOfflineStore } from '@/stores/offline'
import { formatFileSize } from '@/utils/content'
import iconEstanquillo from '@/assets/icons/estanquillo.png'

const admin = useAdminStore()
const offline = useOfflineStore()

const dialogTheme = {
  background: 'var(--bg-elevated)',
  color: 'var(--text)',
  confirmButtonColor: 'var(--accent)',
}

const tab = ref('books')
const query = ref('')
const openBook = ref(null)

const norm = (text) =>
  String(text || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')

// Tres orígenes: Panel de Control, feed del Estanquillo y Mochila Offline.
// El FTP replica libros del feed, así que se deduplican por título + autor.
const books = computed(() => {
  const map = new Map()
  const key = (b) => `${norm(b.title)}|${norm(b.author)}`
  for (const b of admin.panelBooks) {
    if (b.status === 'draft') continue
    map.set(key(b), { ...b, source: 'panel' })
  }
  for (const b of estanquilloFeed) {
    if (!map.has(key(b))) map.set(key(b), b)
  }
  for (const b of offline.books) {
    if (map.has(key(b))) continue
    map.set(key(b), {
      ...b,
      year: Number(String(b.date || '').slice(0, 4)) || null,
      pages: null,
      cover: '',
      synopsis: b.synopsis || `Libro en ${b.format} subido desde Mochila Offline (${b.path}).`,
      excerpt: '',
    })
  }
  return [...map.values()]
})

const audiobooks = computed(() => {
  const map = new Map()
  const key = (a) => `${norm(a.title)}|${norm(a.author)}`
  for (const a of estanquilloAudiobooks) map.set(key(a), a)
  for (const a of offline.audiobooks) {
    if (map.has(key(a))) continue
    map.set(key(a), {
      ...a,
      cover: '',
      synopsis: `Audiolibro subido desde Mochila Offline (${a.path}).`,
    })
  }
  return [...map.values()]
})

const filteredBooks = computed(() => {
  const q = norm(query.value.trim())
  if (!q) return books.value
  return books.value.filter((b) => norm(b.title).includes(q) || norm(b.author).includes(q))
})

const filteredAudio = computed(() => {
  const q = norm(query.value.trim())
  if (!q) return audiobooks.value
  return audiobooks.value.filter((a) => norm(a.title).includes(q) || norm(a.author).includes(q))
})

const excerptParagraphs = computed(() => {
  if (!openBook.value) return []
  const text = openBook.value.excerpt || openBook.value.synopsis || 'Sin vista previa disponible.'
  return text.split(/\n{2,}/).filter(Boolean)
})

const originLabel = (source) =>
  ({ panel: 'Panel de Control', feed: 'Feed Estanquillo', offline: 'Mochila Offline' })[source] || 'Estanquillo'

function download(book) {
  Swal.fire({
    icon: 'info',
    title: `Descargar «${book.title}»`,
    text: 'En modo demostración la descarga necesita el backend real conectado.',
    confirmButtonText: 'Aceptar',
    ...dialogTheme,
  })
}

function removePanelBook(book) {
  Swal.fire({
    icon: 'warning',
    title: `¿Quitar «${book.title}»?`,
    text: 'El libro deja de mostrarse en Estanquillo.',
    confirmButtonText: 'Quitar',
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    ...dialogTheme,
  }).then((res) => {
    if (res.isConfirmed) admin.removeBook(book.id)
  })
}
</script>

<style scoped>
.est {
  padding-top: 1.6rem;
  padding-bottom: 3rem;
}

/* ---- Cabecera ---- */
.est-head {
  display: flex;
  align-items: center;
  gap: 0.9rem;
  flex-wrap: wrap;
  padding-bottom: 1.1rem;
  border-bottom: 1px solid var(--border);
}

.est-icon {
  width: 52px;
  height: 52px;
  object-fit: contain;
}

.est-titles {
  flex: 1;
  min-width: 220px;
}

.est-titles h1 {
  font-size: 1.5rem;
}

.est-titles p {
  font-size: 0.85rem;
  color: var(--text-dim);
}

.est-titles a {
  color: var(--accent);
}

.est-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--text-dim);
}

.est-search {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.45rem 0.8rem;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text-faint);
  min-width: 220px;
}

.est-search input {
  border: 0;
  background: none;
  outline: none;
  color: var(--text);
  font: inherit;
  font-size: 0.86rem;
}

/* ---- Pestañas ---- */
.est-tabs {
  display: flex;
  gap: 0.5rem;
  padding: 1rem 0;
}

.est-tabs button {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.5rem 1rem;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text-dim);
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
}

.est-tabs button span {
  padding: 0.05rem 0.5rem;
  border-radius: 999px;
  background: var(--bg);
  font-size: 0.74rem;
}

.est-tabs button.on {
  background: var(--accent-soft);
  border-color: color-mix(in srgb, var(--accent) 55%, var(--border));
  color: var(--accent);
}

/* ---- Rejilla de libros ---- */
.est-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
  gap: 1.3rem;
}

.est-book {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.est-cover {
  position: relative;
  aspect-ratio: 2 / 3;
  border-radius: 10px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 0.9rem;
  background: linear-gradient(155deg, #4c1d95 0%, #7c3aed 55%, #db2777 100%);
  color: #fff;
  box-shadow: var(--shadow-card);
  transition: transform 0.18s ease;
}

.est-book:hover .est-cover {
  transform: translateY(-4px);
}

.est-cover.has-img {
  padding: 0;
  background: var(--surface);
}

.est-cover.has-img img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.est-cover-title {
  font-size: 1rem;
  font-weight: 800;
  line-height: 1.25;
  text-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.est-cover-author {
  font-size: 0.78rem;
  font-weight: 600;
  opacity: 0.9;
}

.est-cover-fmt {
  position: absolute;
  top: 0.6rem;
  right: 0.6rem;
  padding: 0.12rem 0.5rem;
  border-radius: 6px;
  background: rgba(0, 0, 0, 0.45);
  font-size: 0.66rem;
  font-weight: 800;
  letter-spacing: 0.06em;
}

.est-book h3 {
  margin-top: 0.5rem;
  font-size: 0.95rem;
  line-height: 1.25;
}

.est-author {
  font-size: 0.8rem;
  color: var(--text-dim);
}

.est-meta {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  font-size: 0.72rem;
  color: var(--text-faint);
}

.est-fmt {
  font-weight: 800;
  color: var(--accent);
}

.est-origin {
  align-self: flex-start;
  padding: 0.12rem 0.5rem;
  border-radius: 6px;
  font-size: 0.66rem;
  font-weight: 800;
  background: var(--surface-hover);
  color: var(--text-dim);
}

.est-origin[data-source='feed'] {
  background: rgba(251, 191, 36, 0.16);
  color: #b45309;
}

.est-origin[data-source='panel'] {
  background: var(--accent-soft);
  color: var(--accent);
}

.est-origin[data-source='offline'] {
  background: rgba(34, 211, 238, 0.16);
  color: #0e7490;
}

.est-actions {
  display: flex;
  gap: 0.4rem;
  margin-top: 0.4rem;
}

.est-audios {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.est-empty {
  grid-column: 1 / -1;
  padding: 2.5rem 0;
  text-align: center;
  color: var(--text-faint);
}

/* ---- Lector ---- */
.est-reader {
  display: grid;
  grid-template-columns: 190px minmax(0, 1fr);
  gap: 1.4rem;
}

.est-reader-cover {
  width: 190px;
}

.est-reader-body h2 {
  font-size: 1.3rem;
}

.est-reader-syn {
  margin-top: 0.6rem;
  color: var(--text-dim);
  font-size: 0.92rem;
}

.est-reader-text {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--border);
  font-family: Georgia, 'Times New Roman', serif;
  font-size: 1rem;
  line-height: 1.7;
  color: var(--text);
  white-space: pre-line;
}

.est-reader-text p + p {
  margin-top: 0.9rem;
}

@media (max-width: 640px) {
  .est-reader {
    grid-template-columns: 1fr;
  }

  .est-reader-cover {
    width: 150px;
    margin: 0 auto;
  }
}
</style>
