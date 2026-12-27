import api from './api'

function buildSeriesFormData(payload) {
  const form = new FormData()
  form.append('title', payload.title || '')
  form.append('type', 'serie')
  if (payload.description) form.append('description', payload.description)
  ;(payload.genre_ids || []).forEach((id) => form.append('genre_ids[]', id))
  if (payload.collection_id) form.append('collection_id', payload.collection_id)
  if (payload.release_year) form.append('release_year', payload.release_year)
  form.append('is_active', payload.is_active ? '1' : '0')
  // Anuncios: vacío = hereda el ajuste global / rota entre los anuncios activos
  form.append('ads_enabled', payload.ads_enabled === false ? '0' : '')
  form.append('ad_id', payload.ad_id || '')
  if (payload.posterFile) form.append('poster', payload.posterFile)
  if (payload.backdropFile) form.append('backdrop', payload.backdropFile)
  return form
}

function progressHandler(onProgress) {
  return (evt) => {
    if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100))
  }
}

export const seriesService = {
  async list(params = {}) {
    const { data } = await api.get('/content', { params: { type: 'serie', per_page: 15, ...params } })
    return data.data
  },

  async create(payload, { onProgress } = {}) {
    const form = buildSeriesFormData(payload)
    const { data } = await api.post('/content', form, { onUploadProgress: progressHandler(onProgress) })
    return data.data
  },

  async update(id, payload, { onProgress } = {}) {
    const form = buildSeriesFormData(payload)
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

  // Serie completa con temporadas y episodios anidados
  async detail(id) {
    const { data } = await api.get(`/series/${id}`)
    return data.data
  },

  async addSeason(contentId, payload) {
    const { data } = await api.post(`/series/${contentId}/seasons`, payload)
    return data.data
  },

  async updateSeason(seasonId, payload) {
    const { data } = await api.put(`/seasons/${seasonId}`, payload)
    return data.data
  },

  async removeSeason(seasonId) {
    const { data } = await api.delete(`/seasons/${seasonId}`)
    return data
  },

  // Con subtitleFile (.srt/.vtt) se envía como multipart y el backend crea el
  // episodio y su subtítulo en la misma petición
  async addEpisode(seasonId, payload, { subtitleFile, subtitleLanguage } = {}) {
    let body = payload
    if (subtitleFile) {
      body = new FormData()
      Object.entries(payload).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') body.append(key, value)
      })
      body.append('subtitle', subtitleFile)
      body.append('subtitle_language', subtitleLanguage)
    }
    const { data } = await api.post(`/seasons/${seasonId}/episodes`, body)
    return data.data
  },

  async updateEpisode(episodeId, payload) {
    const { data } = await api.put(`/episodes/${episodeId}`, payload)
    return data.data
  },

  async removeEpisode(episodeId) {
    const { data } = await api.delete(`/episodes/${episodeId}`)
    return data
  },

  async episodeMediaFiles(episodeId) {
    const { data } = await api.get(`/episodes/${episodeId}/media-files`)
    return data.data
  },

  async uploadEpisodeVideo(episodeId, file, { quality, onProgress } = {}) {
    const form = new FormData()
    form.append('video', file)
    if (quality) form.append('quality', quality)

    const { data } = await api.post(`/episodes/${episodeId}/media-files`, form, {
      onUploadProgress: progressHandler(onProgress),
    })
    return data.data
  },

  // Vuelve a encolar la conversión a HLS (tras un fallo, o de un video subido antes de HLS)
  async retryTranscode(mediaFileId) {
    const { data } = await api.post(`/media-files/${mediaFileId}/transcode`)
    return data.data
  },

  async removeEpisodeVideo(mediaFileId) {
    const { data } = await api.delete(`/media-files/${mediaFileId}`)
    return data
  },

  async episodeSubtitles(episodeId) {
    const { data } = await api.get(`/episodes/${episodeId}/subtitles`)
    return data.data
  },

  async uploadEpisodeSubtitle(episodeId, file, { language, isDefault, onProgress } = {}) {
    const form = new FormData()
    form.append('subtitle', file)
    form.append('language', language)
    if (isDefault) form.append('is_default', '1')

    const { data } = await api.post(`/episodes/${episodeId}/subtitles`, form, {
      onUploadProgress: progressHandler(onProgress),
    })
    return data.data
  },

  async setDefaultEpisodeSubtitle(subtitleId) {
    const { data } = await api.patch(`/subtitles/${subtitleId}/set-default`)
    return data.data
  },

  async removeEpisodeSubtitle(subtitleId) {
    const { data } = await api.delete(`/subtitles/${subtitleId}`)
    return data
  },
}
