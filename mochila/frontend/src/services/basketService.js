import api from './api'
import { USE_MOCKS } from './config'
import { getProtectedDownloadLink } from './downloadService'
import { delay, envelope, ApiError } from './mockClient'

// Modo demostración: la cesta vive solo en memoria
let mockItems = []
let mockId = 1

export const basketService = {
  // GET /users/me/download-basket — cada elemento trae content (y song, season o episode)
  // más kind ('content' | 'album' | 'song' | 'season' | 'episode') y download_path.
  async list() {
    if (USE_MOCKS) {
      await delay(150)
      return envelope('Cesta de descargas obtenida exitosamente', [...mockItems])
    }
    const { data } = await api.get('/users/me/download-basket')
    return data
  },

  // POST /users/me/download-basket — uno solo de { content_id, song_id, season_id, episode_id }
  async add(target) {
    if (USE_MOCKS) {
      await delay(150)
      const item = { id: mockId++, content_id: target.content_id ?? null, song_id: target.song_id ?? null, season_id: target.season_id ?? null, episode_id: target.episode_id ?? null }
      mockItems.unshift(item)
      return envelope('Agregado a la cesta', item)
    }
    const { data } = await api.post('/users/me/download-basket', target)
    return data
  },

  // DELETE /users/me/download-basket/{item}
  async remove(id) {
    if (USE_MOCKS) {
      await delay(100)
      mockItems = mockItems.filter((i) => i.id !== id)
      return envelope('Eliminado de la cesta', null)
    }
    const { data } = await api.delete(`/users/me/download-basket/${id}`)
    return data
  },

  // GET /users/me/download-basket/download-link?items[]=… — los elementos
  // seleccionados en un solo ZIP. Devuelve además items_count y
  // archive_passwords (contraseñas de los compactados incluidos).
  async getSelectionDownloadLink(ids, options) {
    if (USE_MOCKS) {
      await delay(200)
      throw new ApiError('La descarga necesita el backend real (modo demostración)', 404)
    }
    const query = ids.map((id) => `items[]=${encodeURIComponent(id)}`).join('&')
    return getProtectedDownloadLink(`/users/me/download-basket/download-link?${query}`, options)
  },

  // Enlace firmado del elemento (misma verificación anti-robot que el botón Descargar)
  async getDownloadLink(item, options) {
    if (USE_MOCKS) {
      await delay(200)
      throw new ApiError('La descarga necesita el backend real (modo demostración)', 404)
    }
    return getProtectedDownloadLink(item.download_path, options)
  },
}
