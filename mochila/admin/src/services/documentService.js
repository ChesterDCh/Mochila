import api from './api'

// Documentos (PDF, Word…) y compactados (ZIP/RAR/7z ya protegidos con contraseña):
// un Content de tipo "document" o "archive" con un único archivo en el disco
// privado — ver backend MediaFileController::storeForDocument.
function buildDocumentFormData(type, payload) {
  const form = new FormData()
  form.append('title', payload.title || '')
  form.append('type', type)
  form.append('description', payload.description || '')
  ;(payload.genre_ids || []).forEach((id) => form.append('genre_ids[]', id))
  if (payload.collection_id) form.append('collection_id', payload.collection_id)
  if (payload.release_year) form.append('release_year', payload.release_year)
  form.append('is_active', payload.is_active ? '1' : '0')
  // Vacío = el backend usa la contraseña por defecto
  if (type === 'archive') form.append('archive_password', payload.archive_password || '')
  if (payload.posterFile) form.append('poster', payload.posterFile)
  return form
}

function progressHandler(onProgress) {
  return (evt) => {
    if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100))
  }
}

export const documentService = {
  async list(type, params = {}) {
    const { data } = await api.get('/content', { params: { type, per_page: 15, ...params } })
    return data.data
  },

  async create(type, payload) {
    const { data } = await api.post('/content', buildDocumentFormData(type, payload))
    return data.data
  },

  async update(type, id, payload) {
    const form = buildDocumentFormData(type, payload)
    form.append('_method', 'PUT')
    const { data } = await api.post(`/content/${id}`, form)
    return data.data
  },

  // Activar/desactivar desde el listado: PUT parcial, sin tocar el resto de campos
  async setActive(id, isActive) {
    const { data } = await api.put(`/content/${id}`, { is_active: isActive })
    return data.data
  },

  async remove(id) {
    const { data } = await api.delete(`/content/${id}`)
    return data
  },

  // Sube (o reemplaza) el archivo del documento/compactado
  async uploadFile(contentId, file, { onProgress } = {}) {
    const form = new FormData()
    form.append('file', file)
    const { data } = await api.post(`/content/${contentId}/document-file`, form, {
      onUploadProgress: progressHandler(onProgress),
    })
    return data.data
  },

  // Contraseña que se propone por defecto al subir un compactado
  async config() {
    const { data } = await api.get('/downloads/config')
    return data.data
  },
}
