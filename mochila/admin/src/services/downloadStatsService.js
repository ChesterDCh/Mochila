import api from './api'

export const downloadStatsService = {
  // GET /download-stats — resumen, serie temporal y desglose por contenido, género, colección y usuario
  async summary(params = {}) {
    const { data } = await api.get('/download-stats', { params })
    return data.data
  },

  // GET /download-stats/downloads — descargas individuales paginadas
  async downloads(params = {}) {
    const { data } = await api.get('/download-stats/downloads', { params: { page: 1, per_page: 10, ...params } })
    return data.data
  },
}
