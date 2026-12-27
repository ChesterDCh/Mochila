import api from './api'
import { USE_MOCKS } from './config'
import { getProtectedDownloadLink } from './downloadService'
import { delay, envelope, paginateArray, ApiError } from './mockClient'
import { useAdminStore } from '@/stores/admin'
import { useOfflineStore } from '@/stores/offline'
import { collectionsBySlug, commentsByContentId, mockWatchHistory, currentMockUser, mockSubtitles } from '@/mocks/data'

function findBySlug(slug) {
  // En modo demo el Panel de Control puede añadir/borrar contenido:
  // el catálogo vivo es el del store de administración.
  const content = useAdminStore().catalog.find((c) => c.slug === slug)
  if (!content) throw new ApiError('Contenido no encontrado', 404)
  return content
}

export const contentService = {
  // GET /content/{content} — detalle público.
  async getBySlug(slug) {
    if (USE_MOCKS) {
      await delay()
      const content = findBySlug(slug)
      return envelope('Contenido obtenido exitosamente', { ...content, subtitles: content.type !== 'music' ? mockSubtitles : [] })
    }
    const { data } = await api.get(`/content/${slug}`)
    return data
  },

  // GET /catalog — catálogo público (solo contenido activo), con filtros.
  // Además de la página devuelve `years`: los años con contenido en la sección.
  async browse({ type, genreSlug, year, collectionSlug, sort = 'recientes', page = 1, perPage = 18 } = {}) {
    if (USE_MOCKS) {
      await delay()
      // Catálogo vivo: mocks + publicaciones del Panel de Control − bajas + ediciones
      let list = [...useAdminStore().catalog]
      if (type) list = list.filter((c) => c.type === type)
      const years = [...new Set(list.map((c) => c.release_year).filter(Boolean))].sort((a, b) => b - a)
      if (year) list = list.filter((c) => c.release_year === Number(year))
      if (collectionSlug) {
        // Colecciones estáticas o subidas por Mochila Offline
        const col =
          collectionsBySlug[collectionSlug] || useOfflineStore().derivedCollections.find((c) => c.slug === collectionSlug)
        const ids = new Set((col?.contents || []).map((c) => c?.id))
        list = list.filter((c) => ids.has(c.id))
      }
      if (genreSlug) list = list.filter((c) => c.genre?.slug === genreSlug)

      if (sort === 'populares') list.sort((a, b) => b.views_count - a.views_count)
      else if (sort === 'mejor-valoradas') list.sort((a, b) => b.rating - a.rating)
      else list.sort((a, b) => b.release_year - a.release_year)

      return envelope('Contenido obtenido exitosamente', paginateArray(list, { page, perPage }), { years })
    }
    const { data } = await api.get('/catalog', {
      params: { type, genre: genreSlug, year: year || undefined, collection: collectionSlug || undefined, sort, page, per_page: perPage },
    })
    return data
  },

  async search(query) {
    if (USE_MOCKS) {
      await delay(250)
      const q = query.trim().toLowerCase()
      const list = useAdminStore().catalog
      const results = q
        ? list.filter((c) => c.title.toLowerCase().includes(q) || c.genre?.name.toLowerCase().includes(q))
        : []
      return envelope('Resultados obtenidos', results)
    }
    const { data } = await api.get('/catalog', { params: { search: query, per_page: 48 } })
    // Misma forma que el mock: la lista directa, sin paginar
    return envelope(data.message, data.data.data)
  },

  // GET /content/my-content (sombreada hoy por GET /content/{content} en el backend; sin uso en las vistas)
  async myContent() {
    if (USE_MOCKS) {
      await delay()
      return envelope('Tu contenido obtenido exitosamente', paginateArray(useAdminStore().catalog.slice(0, 4)))
    }
    const { data } = await api.get('/content/my-content')
    return data
  },

  // Solo devuelve comentarios aprobados (is_approved) — igual que el backend.
  async getComments(contentId, { page = 1, perPage = 10 } = {}) {
    if (USE_MOCKS) {
      await delay(200)
      const approved = (commentsByContentId[contentId] || []).filter((c) => c.is_approved)
      return envelope('Comentarios obtenidos', paginateArray(approved, { page, perPage }))
    }
    const { data } = await api.get(`/content/${contentId}/comments`, { params: { page, per_page: perPage } })
    return data
  },

  async addComment(contentId, text) {
    if (USE_MOCKS) {
      await delay(200)
      const comment = {
        id: Date.now(),
        content_id: contentId,
        user: currentMockUser,
        comment_text: text,
        is_approved: false,
        created_at: new Date().toISOString(),
        replies: [],
      }
      commentsByContentId[contentId] = [comment, ...(commentsByContentId[contentId] || [])]
      return envelope('Comentario enviado, queda pendiente de aprobación', comment)
    }
    const { data } = await api.post(`/content/${contentId}/comments`, { comment_text: text })
    return data
  },

  // GET /content/{content}/download — solo usuarios autenticados y tras la
  // verificación anti-robot (downloadService). Devuelve { url, expires_at,
  // file_size, archive_password }: una URL firmada y temporal a la que el
  // navegador navega para descargar (y la descarga queda en las estadísticas).
  async getDownloadLink(contentId, options) {
    if (USE_MOCKS) {
      await delay(200)
      throw new ApiError('La descarga necesita el backend real (modo demostración)', 404)
    }
    return getProtectedDownloadLink(`/content/${contentId}/download`, options)
  },

  // GET /users/me/watch-history — última reproducción de cada contenido
  async getWatchHistory() {
    if (USE_MOCKS) {
      await delay(200)
      return envelope('Historial obtenido', mockWatchHistory)
    }
    const { data } = await api.get('/users/me/watch-history')
    return data
  },
}
