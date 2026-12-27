import api from './api'
import { USE_MOCKS } from './config'
import { delay, envelope, paginateArray, ApiError } from './mockClient'
import { collections, collectionsBySlug } from '@/mocks/data'
import { useOfflineStore } from '@/stores/offline'

// Las colecciones (creación con imagen/banner desde el panel admin en :5174,
// listado y detalle) están completas de punta a punta contra el backend real,
// así que con backend se consultan siempre ahí para que lo que se crea en el
// admin aparezca de inmediato en la portada. GET /collections y /collections/{id}
// son públicos (no requieren login) — ver backend/routes/api.php.
// Solo en modo mocks (VITE_USE_MOCKS=true, sin backend) se responden desde
// src/mocks/data.js para que la portada y /colecciones también funcionen.
export const collectionService = {
  // GET /collections
  // contentType: 'movie' | 'serie' | 'music' — subcategorías de una sección
  // (p. ej. las que se muestran dentro de /peliculas). Sin valor, trae todas
  // las colecciones (incluidas las mixtas), como en /colecciones.
  async list({ page = 1, perPage = 15, contentType = null } = {}) {
    if (USE_MOCKS) {
      await delay()
      // Las colecciones subidas por Mochila Offline van primero en la portada
      let list = [...useOfflineStore().derivedCollections, ...collections]
      if (contentType) list = list.filter((c) => c.content_types?.includes(contentType))
      return envelope('Colecciones obtenidas exitosamente', paginateArray(list, { page, perPage }))
    }
    const { data } = await api.get('/collections', { params: { page, per_page: perPage, content_type: contentType || undefined } })
    return data
  },

  // GET /collections/{collection}
  async getBySlug(slug) {
    if (USE_MOCKS) {
      await delay()
      const collection = collectionsBySlug[slug] || useOfflineStore().derivedCollections.find((c) => c.slug === slug)
      if (!collection) throw new ApiError('Colección no encontrada', 404)
      return envelope('Colección obtenida exitosamente', collection)
    }
    const { data } = await api.get(`/collections/${slug}`)
    return data
  },

  // POST /collections/{collection}/visit — suma una visita a la colección.
  // El backend ignora recargas del mismo visitante en los últimos 30 minutos.
  async registerVisit(slug) {
    if (USE_MOCKS) return { message: 'Visita registrada' }
    const { data } = await api.post(`/collections/${slug}/visit`)
    return data
  },
}
