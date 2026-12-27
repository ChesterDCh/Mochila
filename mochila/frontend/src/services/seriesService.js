import api from './api'
import { USE_MOCKS } from './config'
import { getProtectedDownloadLink } from './downloadService'
import { delay, envelope, paginateArray, ApiError } from './mockClient'
import { contents, contentsBySlug } from '@/mocks/data'
import { useAdminStore } from '@/stores/admin'

export const seriesService = {
  // GET /series
  async list({ page = 1, perPage = 15 } = {}) {
    if (USE_MOCKS) {
      await delay()
      const list = contents.filter((c) => c.type === 'serie')
      return envelope('Series obtenidas exitosamente', paginateArray(list, { page, perPage }))
    }
    const { data } = await api.get('/series', { params: { page, per_page: perPage } })
    return data
  },

  // GET /series/{content} — incluye series.seasons.episodes
  async getBySlug(slug) {
    if (USE_MOCKS) {
      await delay()
      // Catálogo vivo: mocks + Panel de Control + Mochila Offline
      const live = useAdminStore().catalog.find((c) => c.slug === slug)
      const content = live?.type === 'serie' ? live : contentsBySlug[slug]
      if (!content || content.type !== 'serie') throw new ApiError('Este contenido no es una serie', 400)
      return envelope('Serie obtenida exitosamente', content)
    }
    const { data } = await api.get(`/series/${slug}`)
    return data
  },

  // GET /seasons/{season}/download-link — solo usuarios autenticados. Igual que
  // contentService.getDownloadLink(), pero la URL firmada sirve un ZIP con los
  // episodios de la temporada.
  async getSeasonDownloadLink(seasonId, options) {
    if (USE_MOCKS) {
      await delay(200)
      throw new ApiError('La descarga necesita el backend real (modo demostración)', 404)
    }
    return getProtectedDownloadLink(`/seasons/${seasonId}/download-link`, options)
  },

  // GET /episodes/{episode}/download-link — un solo episodio (mismas protecciones)
  async getEpisodeDownloadLink(episodeId, options) {
    if (USE_MOCKS) {
      await delay(200)
      throw new ApiError('La descarga necesita el backend real (modo demostración)', 404)
    }
    return getProtectedDownloadLink(`/episodes/${episodeId}/download-link`, options)
  },
}
