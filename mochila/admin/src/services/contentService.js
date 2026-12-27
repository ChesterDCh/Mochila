import api from './api'

function buildContentFormData(payload) {
  const form = new FormData()
  form.append('title', payload.title || '')
  if (payload.description) form.append('description', payload.description)
  ;(payload.genre_ids || []).forEach((id) => form.append('genre_ids[]', id))
  if (payload.collection_id) form.append('collection_id', payload.collection_id)
  if (payload.release_year) form.append('release_year', payload.release_year)
  if (payload.duration) form.append('duration', payload.duration)
  form.append('is_active', payload.is_active ? '1' : '0')
  // Anuncios: vacío = hereda el ajuste global / rota entre los anuncios activos
  form.append('ads_enabled', payload.ads_enabled === false ? '0' : '')
  form.append('ad_id', payload.ad_id || '')
  if (payload.backdropFile) form.append('backdrop', payload.backdropFile)
  return form
}

function progressHandler(onProgress) {
  return (evt) => {
    if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100))
  }
}

export const contentService = {
  async list(params = {}) {
    const { data } = await api.get('/content', { params: { type: 'movie', per_page: 15, ...params } })
    return data.data
  },

  async create(payload, { onProgress } = {}) {
    const form = buildContentFormData(payload)
    form.append('type', 'movie')

    const { data } = await api.post('/content', form, { onUploadProgress: progressHandler(onProgress) })
    return data.data
  },

  async update(id, payload, { onProgress } = {}) {
    const form = buildContentFormData(payload)
    form.append('_method', 'PUT')

    const { data } = await api.post(`/content/${id}`, form, { onUploadProgress: progressHandler(onProgress) })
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

  async mediaFiles(contentId) {
    const { data } = await api.get(`/content/${contentId}/media-files`)
    return data.data
  },

  async uploadVideo(contentId, file, { quality, onProgress } = {}) {
    const form = new FormData()
    form.append('video', file)
    if (quality) form.append('quality', quality)

    const { data } = await api.post(`/content/${contentId}/media-files`, form, {
      onUploadProgress: progressHandler(onProgress),
    })
    return data.data
  },

  async replaceVideo(mediaFileId, file, { onProgress } = {}) {
    const form = new FormData()
    form.append('video', file)
    form.append('_method', 'PUT')

    const { data } = await api.post(`/media-files/${mediaFileId}`, form, {
      onUploadProgress: progressHandler(onProgress),
    })
    return data.data
  },

  // Vuelve a encolar la conversión a HLS (tras un fallo, o de un video subido antes de HLS)
  async retryTranscode(mediaFileId) {
    const { data } = await api.post(`/media-files/${mediaFileId}/transcode`)
    return data.data
  },

  async removeVideo(mediaFileId) {
    const { data } = await api.delete(`/media-files/${mediaFileId}`)
    return data
  },

  async subtitles(contentId) {
    const { data } = await api.get(`/content/${contentId}/subtitles`)
    return data.data
  },

  async uploadSubtitle(contentId, file, { language, isDefault, onProgress } = {}) {
    const form = new FormData()
    form.append('subtitle', file)
    form.append('language', language)
    if (isDefault) form.append('is_default', '1')

    const { data } = await api.post(`/content/${contentId}/subtitles`, form, {
      onUploadProgress: progressHandler(onProgress),
    })
    return data.data
  },

  async setDefaultSubtitle(subtitleId) {
    const { data } = await api.patch(`/subtitles/${subtitleId}/set-default`)
    return data.data
  },

  async removeSubtitle(subtitleId) {
    const { data } = await api.delete(`/subtitles/${subtitleId}`)
    return data
  },
}
