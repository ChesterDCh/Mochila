import api from './api'

export const diskUsageService = {
  // Ocupación del disco del contenido frente al límite LIMIT_DISK
  async get() {
    const { data } = await api.get('/disk-usage')
    return data.data
  },
}
