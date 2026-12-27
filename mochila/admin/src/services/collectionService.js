import api from './api'

function buildCollectionFormData(payload) {
  const form = new FormData()
  form.append('name', payload.name || '')
  // Varios tipos: content_types[]=movie&content_types[]=serie. Vacío = mixta
  // (se envía '' para poder limpiar la selección al editar).
  if (payload.content_types?.length) {
    payload.content_types.forEach((type) => form.append('content_types[]', type))
  } else {
    form.append('content_types', '')
  }
  if (payload.description) form.append('description', payload.description)
  if (payload.position) form.append('position', payload.position)
  form.append('is_active', payload.is_active ? '1' : '0')
  if (payload.imageFile) form.append('image', payload.imageFile)
  if (payload.bannerFile) form.append('banner', payload.bannerFile)
  return form
}

function progressHandler(onProgress) {
  return (evt) => {
    if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100))
  }
}

export const collectionService = {
  // GET /collection-stats — visitas a colecciones para el dashboard (Solo Admin)
  async stats(params = {}) {
    const { data } = await api.get('/collection-stats', { params })
    return data.data
  },

  // include_inactive: el panel ve también las colecciones desactivadas
  async list(params = {}) {
    const { data } = await api.get('/collections', { params: { per_page: 15, include_inactive: 1, ...params } })
    return data.data
  },

  async show(id) {
    const { data } = await api.get(`/collections/${id}`)
    return data.data
  },

  async create(payload, { onProgress } = {}) {
    const form = buildCollectionFormData(payload)
    const { data } = await api.post('/collections', form, { onUploadProgress: progressHandler(onProgress) })
    return data.data
  },

  async update(id, payload, { onProgress } = {}) {
    const form = buildCollectionFormData(payload)
    form.append('_method', 'PUT')
    const { data } = await api.post(`/collections/${id}`, form, { onUploadProgress: progressHandler(onProgress) })
    return data.data
  },

  // Activar/desactivar desde el listado: PUT parcial, sin tocar el resto de campos
  async setActive(id, isActive) {
    const { data } = await api.put(`/collections/${id}`, { is_active: isActive })
    return data.data
  },

  async remove(id) {
    const { data } = await api.delete(`/collections/${id}`)
    return data
  },

  async addContent(collectionId, contentId) {
    const { data } = await api.post(`/collections/${collectionId}/add-content`, { content_id: contentId })
    return data.data
  },

  async removeContent(collectionId, contentId) {
    const { data } = await api.delete(`/collections/${collectionId}/remove-content/${contentId}`)
    return data
  },

  async reorderContent(collectionId, items) {
    const { data } = await api.put(`/collections/${collectionId}/reorder-content`, { items })
    return data.data
  },
}
