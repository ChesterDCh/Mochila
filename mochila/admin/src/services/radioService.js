import api from './api'

// Radio en vivo (Icecast2 + ices2) — ver backend RadioController.
export const radioService = {
  async status() {
    const { data } = await api.get('/radio/status')
    return data.data
  },

  async updateSettings(payload) {
    const { data } = await api.put('/radio/settings', payload)
    return data.data
  },

  async skip() {
    const { data } = await api.post('/radio/skip')
    return data
  },

  async tracks() {
    const { data } = await api.get('/radio/tracks')
    return data.data
  },

  // La conversión a Ogg ocurre en la misma petición: sin timeout del cliente.
  async upload(file, onProgress) {
    const form = new FormData()
    form.append('file', file)
    const { data } = await api.post('/radio/tracks', form, {
      timeout: 0,
      onUploadProgress: (e) => e.total && onProgress?.(Math.round((e.loaded / e.total) * 100)),
    })
    return data.data
  },

  async update(id, payload) {
    const { data } = await api.put(`/radio/tracks/${id}`, payload)
    return data.data
  },

  async reorder(ids) {
    const { data } = await api.put('/radio/tracks/reorder', { ids })
    return data.data
  },

  async remove(id) {
    const { data } = await api.delete(`/radio/tracks/${id}`)
    return data
  },
}
