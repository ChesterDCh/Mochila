import api from './api'

// Música: álbumes (Content type "album") y sus pistas (mp3 o video musical) —
// ver backend SongController y MediaFileController::uploadTrack.
export const musicService = {
  async list(params = {}) {
    const { data } = await api.get('/content', { params: { type: 'album', per_page: 15, ...params } })
    return data.data
  },

  // Álbum con sus pistas ordenadas y los archivos de cada una
  async get(id) {
    const { data } = await api.get(`/songs/${id}`)
    return data.data
  },

  async createAlbum({ title, genre_id, collection_id, posterFile }) {
    const form = new FormData()
    form.append('title', title)
    form.append('type', 'album')
    form.append('collection_id', collection_id || '')
    if (genre_id) form.append('genre_id', genre_id)
    if (posterFile) form.append('poster', posterFile)
    const { data } = await api.post('/songs', form)
    return data.data
  },

  async updateAlbum(id, payload) {
    const { data } = await api.put(`/songs/${id}`, payload)
    return data.data
  },

  // Editar el álbum desde el formulario: multipart (con _method=PUT) por si trae portada nueva
  async saveAlbum(id, { title, genre_id, collection_id, is_active, posterFile }) {
    const form = new FormData()
    form.append('_method', 'PUT')
    form.append('title', title)
    form.append('genre_id', genre_id || '')
    if (collection_id) form.append('collection_id', collection_id)
    form.append('is_active', is_active ? '1' : '0')
    if (posterFile) form.append('poster', posterFile)
    const { data } = await api.post(`/songs/${id}`, form)
    return data.data
  },

  async removeAlbum(id) {
    const { data } = await api.delete(`/songs/${id}`)
    return data
  },

  // Sube un archivo y crea la canción en la misma petición: sin timeout del cliente.
  async uploadTrack(albumId, { file, title, artist, track_number }, onProgress) {
    const form = new FormData()
    form.append('file', file)
    if (title) form.append('title', title)
    if (artist) form.append('artist', artist)
    if (track_number) form.append('track_number', track_number)
    const { data } = await api.post(`/songs/${albumId}/tracks/upload`, form, {
      timeout: 0,
      onUploadProgress: (e) => e.total && onProgress?.(Math.round((e.loaded / e.total) * 100)),
    })
    return data.data
  },

  async updateTrack(id, payload) {
    const { data } = await api.put(`/tracks/${id}`, payload)
    return data.data
  },

  async removeTrack(id) {
    const { data } = await api.delete(`/tracks/${id}`)
    return data
  },
}
