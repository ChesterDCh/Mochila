import { defineStore } from 'pinia'

const READ_KEY = 'mochila_notifications_read'

function readStoredIds() {
  try {
    const raw = localStorage.getItem(READ_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

function storeIds(ids) {
  try {
    localStorage.setItem(READ_KEY, JSON.stringify(ids))
  } catch {
    /* almacenamiento no disponible (modo privado, WebView…) */
  }
}

// Icono y color de cada tipo de aviso (se usan en la campanita y en /notificaciones)
export const NOTIFICATION_KINDS = {
  movie: { glyph: 'film', color: '#f472b6' },
  serie: { glyph: 'tv', color: '#fbbf24' },
  music: { glyph: 'music', color: '#22d3ee' },
  collection: { glyph: 'layers', color: '#60a5fa' },
  radio: { glyph: 'radio', color: '#fb7185' },
  document: { glyph: 'book', color: '#34d399' },
}

// Avisos de ejemplo: el backend todavía no expone un endpoint de notificaciones,
// así que la campanita usa estos datos locales. Las rutas llevan al contenido real.
const seed = [
  {
    id: 1,
    kind: 'movie',
    title: 'Mochila Studios subió «El Último Horizonte»',
    time: 'hace 2 horas',
    image: 'https://picsum.photos/seed/el-ultimo-horizonte/400/600',
    to: { name: 'ContentDetail', params: { slug: 'el-ultimo-horizonte' } },
  },
  {
    id: 2,
    kind: 'serie',
    title: 'Nueva temporada de «Distrito Salvaje» ya disponible',
    time: 'hace 1 día',
    image: 'https://picsum.photos/seed/distrito-salvaje/400/600',
    to: { name: 'SeriesDetail', params: { slug: 'distrito-salvaje' } },
  },
  {
    id: 3,
    kind: 'collection',
    title: 'Colección destacada: «Somos el mundo»',
    time: 'hace 2 días',
    image: 'https://picsum.photos/seed/col-somos-el-mundo-bd/1600/900',
    to: { name: 'CollectionDetail', params: { slug: 'somos-el-mundo' } },
  },
  {
    id: 4,
    kind: 'music',
    title: 'Mar Abierto estrenó el álbum «Constelaciones»',
    time: 'hace 4 días',
    image: 'https://picsum.photos/seed/constelaciones/400/600',
    to: { name: 'ContentDetail', params: { slug: 'constelaciones' } },
  },
  {
    id: 5,
    kind: 'radio',
    title: 'Emisora en vivo: programación renovada cada semana',
    time: 'hace 6 días',
    image: null,
    to: { name: 'Radio' },
  },
  {
    id: 6,
    kind: 'movie',
    title: '«Hijos del Eclipse» lidera las tendencias de la semana',
    time: 'hace 1 semana',
    image: 'https://picsum.photos/seed/hijos-del-eclipse/400/600',
    to: { name: 'ContentDetail', params: { slug: 'hijos-del-eclipse' } },
  },
]

export const useNotificationsStore = defineStore('notifications', {
  state: () => ({
    items: seed,
    // Ids leídos, persistidos para que el contador no vuelva a aparecer al recargar
    readIds: readStoredIds(),
  }),

  getters: {
    unreadCount: (state) => state.items.filter((item) => !state.readIds.includes(item.id)).length,
  },

  actions: {
    isRead(id) {
      return this.readIds.includes(id)
    },

    markRead(id) {
      if (this.readIds.includes(id)) return
      this.readIds.push(id)
      storeIds(this.readIds)
    },

    markAllRead() {
      this.readIds = this.items.map((item) => item.id)
      storeIds(this.readIds)
    },
  },
})
