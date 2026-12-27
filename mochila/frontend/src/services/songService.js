import api from './api'
import { USE_MOCKS } from './config'
import { getProtectedDownloadLink } from './downloadService'
import { delay, envelope, paginateArray, ApiError } from './mockClient'
import { contents, contentsBySlug } from '@/mocks/data'
import { useAdminStore } from '@/stores/admin'
import { isMusicType } from '@/utils/content'

export const songService = {
  // GET /songs
  async list({ page = 1, perPage = 20 } = {}) {
    if (USE_MOCKS) {
      await delay()
      const list = contents.filter((c) => isMusicType(c.type))
      return envelope('Contenido musical obtenido exitosamente', paginateArray(list, { page, perPage }))
    }
    const { data } = await api.get('/songs', { params: { page, per_page: perPage } })
    return data
  },

  // GET /songs/{content} — incluye songs.mediaFiles
  async getBySlug(slug) {
    if (USE_MOCKS) {
      await delay()
      // Catálogo vivo: mocks + Panel de Control + Mochila Offline
      const live = useAdminStore().catalog.find((c) => c.slug === slug)
      const content = live && isMusicType(live.type) ? live : contentsBySlug[slug]
      if (!content || !isMusicType(content.type)) throw new ApiError('Este contenido no es música o álbum', 400)
      return envelope('Contenido obtenido exitosamente', content)
    }
    const { data } = await api.get(`/songs/${slug}`)
    return data
  },

  // GET /albums/{content}/download-link — solo usuarios autenticados. Igual que
  // contentService.getDownloadLink(), pero la URL firmada sirve un ZIP con todas
  // las canciones del álbum.
  async getAlbumDownloadLink(contentId, options) {
    if (USE_MOCKS) {
      await delay(200)
      throw new ApiError('La descarga necesita el backend real (modo demostración)', 404)
    }
    return getProtectedDownloadLink(`/albums/${contentId}/download-link`, options)
  },

  // GET /tracks/{song}/download-link — descarga de una sola canción
  async getSongDownloadLink(songId, options) {
    if (USE_MOCKS) {
      await delay(200)
      throw new ApiError('La descarga necesita el backend real (modo demostración)', 404)
    }
    return getProtectedDownloadLink(`/tracks/${songId}/download-link`, options)
  },
}
