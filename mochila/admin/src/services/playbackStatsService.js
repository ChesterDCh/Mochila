import api from './api'

export const playbackStatsService = {
  // GET /playback-stats — resumen, serie diaria, por tipo, top contenidos y usuarios
  async summary(params = {}) {
    const { data } = await api.get('/playback-stats', { params })
    return data.data
  },

  // GET /playback-stats/sessions — reproducciones individuales paginadas
  async sessions(params = {}) {
    const { data } = await api.get('/playback-stats/sessions', { params: { page: 1, per_page: 10, ...params } })
    return data.data
  },
}
