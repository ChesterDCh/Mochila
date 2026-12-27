import { defineStore } from 'pinia'
import { contents, genres, users } from '@/mocks/data'
import { useOfflineStore } from './offline'

// ------------------------------------------------------------------
// Panel de Control de Mochila (modo demostración, sin backend):
// guarda en localStorage el contenido que se publica/borra/edita desde
// /panel y la configuración de la página principal (portada). La Home y
// contentService leen de aquí, así que lo que se suba en el panel se
// visualiza de inmediato en el frontend. Además suma el contenido
// derivado del explorador Mochila Offline (stores/offline.js): cada
// archivo subido por el FTP aparece en la sección que le corresponde
// según su extensión.
// ------------------------------------------------------------------
const STORAGE_KEY = 'mochila_admin'

const DEFAULT_SECTIONS = {
  categorias: true, // franja de chips (De mi terruño, Estanquillo…)
  continueWatching: true,
  recientes: true,
  tendencias: true,
  colecciones: true,
  generos: true,
}

function freshState() {
  return {
    heroSlug: 'hijos-del-eclipse', // contenido destacado del banner
    hiddenIds: [], // ocultos en la portada (siguen en el catálogo)
    deletedIds: [], // dados de baja desde el panel
    custom: [], // publicaciones creadas en el panel
    overrides: {}, // { [id]: campos editados de una publicación }
    sections: { ...DEFAULT_SECTIONS },
    hiddenChips: [], // chips de categoría desactivados en la portada
    books: [], // libros publicados desde /panel → Libros (van al Estanquillo)
  }
}

function loadState() {
  const base = freshState()
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) return base
    const saved = JSON.parse(raw)
    return {
      ...base,
      ...saved,
      sections: { ...DEFAULT_SECTIONS, ...(saved.sections || {}) },
      hiddenIds: Array.isArray(saved.hiddenIds) ? saved.hiddenIds : [],
      deletedIds: Array.isArray(saved.deletedIds) ? saved.deletedIds : [],
      custom: Array.isArray(saved.custom) ? saved.custom : [],
      overrides: saved.overrides && typeof saved.overrides === 'object' ? saved.overrides : {},
      hiddenChips: Array.isArray(saved.hiddenChips) ? saved.hiddenChips : [],
      books: Array.isArray(saved.books) ? saved.books : [],
    }
  } catch {
    return base
  }
}

function slugify(title) {
  return (
    title
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/(^-|-$)/g, '') || `publicacion-${Date.now()}`
  )
}

export const useAdminStore = defineStore('admin', {
  state: () => loadState(),

  getters: {
    // Catálogo completo (mocks + altas del panel − bajas + ediciones +
    // contenido subido por Mochila Offline), con la MISMA forma que
    // expone contentService en modo mocks.
    catalog(state) {
      const alive = contents
        .filter((c) => !state.deletedIds.includes(c.id))
        .map((c) => {
          const patch = state.overrides[c.id]
          if (!patch) return c
          const merged = { ...c, ...patch }
          if ('genre_id' in patch) merged.genre = genres.find((g) => g.id === merged.genre_id) || merged.genre
          return merged
        })
      const offline = useOfflineStore()
      const derived = offline.derivedContents
        .filter((c) => !state.deletedIds.includes(c.id))
        .map((c) => {
          const patch = state.overrides[c.id]
          if (!patch) return c
          const merged = { ...c, ...patch }
          if ('genre_id' in patch) merged.genre = genres.find((g) => g.id === merged.genre_id) || merged.genre
          return merged
        })
      return [...state.custom, ...alive, ...derived]
    },

    // Solo las visibles en la portada
    homeVisible(state) {
      return this.catalog.filter((c) => !state.hiddenIds.includes(c.id))
    },

    hero(state) {
      return this.catalog.find((c) => c.slug === state.heroSlug) || this.catalog[0] || null
    },

    hiddenItems(state) {
      return this.catalog.filter((c) => state.hiddenIds.includes(c.id))
    },

    // Libros publicados desde /panel (el feed del Estanquillo y los
    // libros del FTP los suma la vista /estanquillo)
    panelBooks(state) {
      return state.books
    },
  },

  actions: {
    persist() {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(this.$state))
      } catch {
        /* almacenamiento no disponible */
      }
    },

    // ---- Publicaciones ----
    // payload admite los campos del formulario completo tipo Picta:
    // tipología, título, canal, palabras clave, descripción, portada (data URL
    // desde archivo o cámara), video, clasificación, banderas, precios…
    addPublication(payload) {
      const id = Date.now() // suficientemente único para el modo demo
      const genre = genres.find((g) => g.id === payload.genre_id) || genres[0]
      const slug = slugify(payload.title)
      const publication = {
        id,
        title: payload.title,
        slug,
        type: payload.type,
        description: payload.description || '',
        poster_url: payload.poster_url || `https://picsum.photos/seed/${slug}/400/600`,
        backdrop_url: payload.backdrop_url || payload.poster_url || `https://picsum.photos/seed/${slug}-bd/1600/900`,
        genre_id: genre.id,
        genre,
        release_year: Number(payload.release_year) || new Date().getFullYear(),
        duration: null,
        rating: 0,
        views_count: 0,
        downloads_count: 0,
        user_id: users[0].id,
        creator: users[0],
        is_active: payload.status !== 'draft',
        created_at: new Date().toISOString(),
        // --- extras del formulario de alta (solo demo, no los consume la Home) ---
        channel: payload.channel || 'Mochila Studios',
        keywords: Array.isArray(payload.keywords) ? payload.keywords : [],
        video_name: payload.video_name || '',
        classification: payload.classification || '',
        flags: {
          comments: payload.flags?.comments ?? true,
          published: payload.flags?.published ?? true,
          download: payload.flags?.download ?? true,
          international: payload.flags?.international ?? false,
        },
        prices: Array.isArray(payload.prices) ? payload.prices : [],
        subtitle_name: payload.subtitle_name || '',
        linked_playlist: payload.linked_playlist || '',
      }
      this.custom.unshift(publication)
      if (payload.featured) this.heroSlug = publication.slug
      this.persist()
      return publication
    },

    updatePublication(id, patch) {
      if (this.custom.some((c) => c.id === id)) {
        const idx = this.custom.findIndex((c) => c.id === id)
        const merged = { ...this.custom[idx], ...patch }
        if (patch.genre_id) merged.genre = genres.find((g) => g.id === patch.genre_id) || merged.genre
        if (patch.title && !patch.slug) merged.slug = slugify(patch.title)
        this.custom[idx] = merged
      } else {
        this.overrides = { ...this.overrides, [id]: { ...(this.overrides[id] || {}), ...patch } }
      }
      this.persist()
    },

    removePublication(id) {
      const customIdx = this.custom.findIndex((c) => c.id === id)
      if (customIdx >= 0) this.custom.splice(customIdx, 1)
      else if (!this.deletedIds.includes(id)) this.deletedIds.push(id)
      this.hiddenIds = this.hiddenIds.filter((x) => x !== id)
      if (this.heroSlug && !this.catalog.some((c) => c.slug === this.heroSlug)) {
        this.heroSlug = this.catalog[0]?.slug || ''
      }
      this.persist()
    },

    // ---- Libros (sección Libros del panel → sección Estanquillo) ----
    // El botón "Publicar" admite subir PDF, EPUB y otros formatos:
    // el archivo se registra aquí con su portada y su sinopsis.
    addBook(payload) {
      const book = {
        id: Date.now(),
        title: payload.title,
        author: payload.author || 'Desconocido',
        format: String(payload.format || 'PDF').toUpperCase(),
        size: Number(payload.size) || 0,
        pages: Number(payload.pages) || null,
        cover: payload.cover || '',
        synopsis: payload.synopsis || '',
        status: payload.status || 'published',
        source: 'panel',
        added_at: new Date().toISOString().slice(0, 10),
      }
      this.books.unshift(book)
      this.persist()
      return book
    },

    removeBook(id) {
      this.books = this.books.filter((b) => b.id !== id)
      this.persist()
    },

    // ---- Portada ----
    setHero(slug) {
      this.heroSlug = slug
      this.persist()
    },

    toggleHidden(id) {
      if (this.hiddenIds.includes(id)) this.hiddenIds = this.hiddenIds.filter((x) => x !== id)
      else this.hiddenIds.push(id)
      this.persist()
    },

    restoreAllHidden() {
      this.hiddenIds = []
      this.persist()
    },

    setSection(key, value) {
      this.sections[key] = value
      this.persist()
    },

    toggleChip(label) {
      if (this.hiddenChips.includes(label)) this.hiddenChips = this.hiddenChips.filter((x) => x !== label)
      else this.hiddenChips.push(label)
      this.persist()
    },

    // Vuelve a la portada de fábrica (borra altas, ediciones y ajustes;
    // los libros del panel se conservan)
    resetHome() {
      const books = this.books
      const clean = freshState()
      clean.books = books
      this.$patch(clean)
      this.persist()
    },
  },
})
