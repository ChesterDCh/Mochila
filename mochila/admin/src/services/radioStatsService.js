import api from './api'

export const radioStatsService = {
  // GET /radio-stats — audiencia de la radio: resumen, serie temporal, oyentes por hora y pistas más escuchadas
  async summary(params = {}) {
    const { data } = await api.get('/radio-stats', { params })
    return data.data
  },
}
