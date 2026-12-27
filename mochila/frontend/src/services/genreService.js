import api from './api'
import { USE_MOCKS } from './config'
import { delay, envelope, paginateArray, ApiError } from './mockClient'
import { genres, contents } from '@/mocks/data'

function findGenre(slug) {
  const genre = genres.find((g) => g.slug === slug)
  if (!genre) throw new ApiError('Género no encontrado', 404)
  return genre
}

export const genreService = {
  // GET /genres
  async list() {
    if (USE_MOCKS) {
      await delay(200)
      const withCounts = genres.map((g) => ({
        ...g,
        contents_count: contents.filter((c) => c.genre_id === g.id).length,
      }))
      return envelope('Géneros obtenidos exitosamente', withCounts)
    }
    const { data } = await api.get('/genres')
    return data
  },

  // GET /genres/{genre}
  async get(slug) {
    if (USE_MOCKS) {
      await delay(150)
      return envelope('Género obtenido exitosamente', findGenre(slug))
    }
    const { data } = await api.get(`/genres/${slug}`)
    return data
  },

  // GET /genres/{genre}/content
  async getContent(slug, { page = 1, perPage = 18 } = {}) {
    if (USE_MOCKS) {
      await delay()
      const genre = findGenre(slug)
      const list = contents.filter((c) => c.genre_id === genre.id)
      return envelope('Contenido del género obtenido exitosamente', paginateArray(list, { page, perPage }), {
        genre: { id: genre.id, name: genre.name, description: genre.description },
      })
    }
    const { data } = await api.get(`/genres/${slug}/content`, { params: { page, per_page: perPage } })
    return data
  },
}
