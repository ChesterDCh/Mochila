import api from './api'

function buildAdFormData(payload) {
  const form = new FormData()
  form.append('title', payload.title || '')
  form.append('description', payload.description || '')
  form.append('target_url', payload.target_url || '')
  form.append('cta_label', payload.cta_label || '')
  // Vacío = usa el tiempo para saltar global
  form.append('skip_after_seconds', payload.skip_after_seconds ?? '')
  form.append('display_seconds', payload.display_seconds ?? '')
  form.append('starts_at', payload.starts_at || '')
  form.append('ends_at', payload.ends_at || '')
  form.append('is_active', payload.is_active ? '1' : '0')
  if (payload.mediaFile) form.append('media', payload.mediaFile)
  return form
}

function progressHandler(onProgress) {
  return (evt) => {
    if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100))
  }
}

export const adService = {
  // Listado completo (sin paginar) — usado por el selector de "anuncio fijo" del contenido.
  async list() {
    const { data } = await api.get('/ads')
    return data.data
  },

  async listPaginated({ page = 1, perPage = 15 } = {}) {
    const { data } = await api.get('/ads', { params: { page, per_page: perPage } })
    return data.data
  },

  async create(payload, { onProgress } = {}) {
    const { data } = await api.post('/ads', buildAdFormData(payload), {
      onUploadProgress: progressHandler(onProgress),
    })
    return data.data
  },

  async update(id, payload, { onProgress } = {}) {
    const form = buildAdFormData(payload)
    form.append('_method', 'PUT')

    const { data } = await api.post(`/ads/${id}`, form, { onUploadProgress: progressHandler(onProgress) })
    return data.data
  },

  async setActive(id, isActive) {
    const { data } = await api.put(`/ads/${id}`, { is_active: isActive })
    return data.data
  },

  async remove(id) {
    const { data } = await api.delete(`/ads/${id}`)
    return data
  },

  async getSettings() {
    const { data } = await api.get('/ads/settings')
    return data.data
  },

  async updateSettings(payload) {
    const { data } = await api.put('/ads/settings', payload)
    return data.data
  },
}
