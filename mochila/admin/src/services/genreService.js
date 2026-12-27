import api from './api'

export const genreService = {
  // Listado completo (sin paginar) — usado por selectores de género y el dashboard.
  async list() {
    const { data } = await api.get('/genres')
    return data.data
  },

  // Listado paginado — usado por la tabla de administración de géneros.
  async listPaginated({ page = 1, perPage = 15 } = {}) {
    const { data } = await api.get('/genres', { params: { page, per_page: perPage } })
    return data.data
  },

  async create(payload) {
    const { data } = await api.post('/genres', payload)
    return data.data
  },

  async update(id, payload) {
    const { data } = await api.put(`/genres/${id}`, payload)
    return data.data
  },

  async remove(id) {
    const { data } = await api.delete(`/genres/${id}`)
    return data
  },
}
