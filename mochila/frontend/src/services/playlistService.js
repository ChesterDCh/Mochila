import api from './api'
import { USE_MOCKS } from './config'
import { delay, envelope, paginateArray, ApiError } from './mockClient'
import { mockPlaylists, contentsBySlug, songsByContentId, currentMockUser } from '@/mocks/data'

// Copia mutable en memoria para simular altas/bajas durante la sesión mock.
const state = mockPlaylists.map((p) => ({ kind: 'content', ...p, items: [...p.items], songs: [...(p.songs || [])] }))
let nextId = Math.max(...state.map((p) => p.id)) + 1

function findPlaylist(id) {
  const playlist = state.find((p) => p.id === Number(id))
  if (!playlist) throw new ApiError('Playlist no encontrada', 404)
  return playlist
}

function findMusicPlaylist(id) {
  const playlist = findPlaylist(id)
  if (playlist.kind !== 'music') throw new ApiError('Solo las playlists de música admiten canciones', 422)
  return playlist
}

const withCounts = (p) => ({ ...p, items_count: p.items.length, songs_count: p.songs.length })

export const playlistService = {
  // GET /playlists (públicas)
  async list({ page = 1, perPage = 15 } = {}) {
    if (USE_MOCKS) {
      await delay()
      const publicOnes = state.filter((p) => p.is_public)
      return envelope('Playlists públicas obtenidas exitosamente', paginateArray(publicOnes, { page, perPage }))
    }
    const { data } = await api.get('/playlists', { params: { page, per_page: perPage } })
    return data
  },

  // GET /playlists/my-playlists — kind: 'content' | 'music' (sin filtro: todas)
  async myPlaylists({ kind } = {}) {
    if (USE_MOCKS) {
      await delay()
      const mine = state.filter((p) => p.user_id === currentMockUser.id && (!kind || p.kind === kind))
      return envelope('Tus playlists obtenidas exitosamente', mine.map(withCounts))
    }
    const { data } = await api.get('/playlists/my-playlists', { params: kind ? { kind } : {} })
    return data
  },

  // GET /playlists/{playlist}
  async get(id) {
    if (USE_MOCKS) {
      await delay()
      return envelope('Playlist obtenida exitosamente', findPlaylist(id))
    }
    const { data } = await api.get(`/playlists/${id}`)
    return data
  },

  // POST /playlists
  async create({ title, description = '', is_public = false, kind = 'content' }) {
    if (USE_MOCKS) {
      await delay()
      const playlist = { id: nextId++, user_id: currentMockUser.id, kind, title, description, is_public, items: [], songs: [] }
      state.unshift(playlist)
      return envelope('Playlist creada exitosamente', playlist)
    }
    const { data } = await api.post('/playlists', { title, description, is_public, kind })
    return data
  },

  // DELETE /playlists/{playlist}
  async remove(id) {
    if (USE_MOCKS) {
      await delay()
      const idx = state.findIndex((p) => p.id === Number(id))
      if (idx !== -1) state.splice(idx, 1)
      return envelope('Playlist eliminada exitosamente', null)
    }
    const { data } = await api.delete(`/playlists/${id}`)
    return data
  },

  // POST /playlists/{playlist}/add-content
  async addContent(id, contentId) {
    if (USE_MOCKS) {
      await delay()
      const playlist = findPlaylist(id)
      const content = Object.values(contentsBySlug).find((c) => c.id === contentId)
      if (!content) throw new ApiError('Contenido no encontrado', 404)
      if (!playlist.items.some((i) => i.content.id === content.id)) {
        playlist.items.push({ id: Date.now(), position: playlist.items.length, content })
      }
      return envelope('Contenido agregado exitosamente', playlist)
    }
    const { data } = await api.post(`/playlists/${id}/add-content`, { content_id: contentId })
    return data
  },

  // DELETE /playlists/{playlist}/remove-content/{content}
  async removeContent(id, contentId) {
    if (USE_MOCKS) {
      await delay()
      const playlist = findPlaylist(id)
      playlist.items = playlist.items.filter((i) => i.content.id !== contentId)
      return envelope('Contenido eliminado exitosamente', playlist)
    }
    const { data } = await api.delete(`/playlists/${id}/remove-content/${contentId}`)
    return data
  },

  // POST /playlists/{playlist}/songs
  async addSong(id, songId) {
    if (USE_MOCKS) {
      await delay()
      const playlist = findMusicPlaylist(id)
      if (playlist.songs.some((s) => s.id === songId)) throw new ApiError('Esta canción ya está en la playlist', 422)
      const song = Object.values(songsByContentId).flat().find((s) => s.id === songId)
      if (!song) throw new ApiError('Canción no encontrada', 404)
      const album = Object.values(contentsBySlug).find((c) => c.id === song.content_id)
      playlist.songs.push({ ...song, content: album })
      return envelope('Canción agregada a la playlist exitosamente', song)
    }
    const { data } = await api.post(`/playlists/${id}/songs`, { song_id: songId })
    return data
  },

  // DELETE /playlists/{playlist}/songs/{song}
  async removeSong(id, songId) {
    if (USE_MOCKS) {
      await delay()
      const playlist = findMusicPlaylist(id)
      playlist.songs = playlist.songs.filter((s) => s.id !== songId)
      return envelope('Canción quitada de la playlist exitosamente', null)
    }
    const { data } = await api.delete(`/playlists/${id}/songs/${songId}`)
    return data
  },

  // PUT /playlists/{playlist}/songs/reorder — songIds en el orden nuevo
  async reorderSongs(id, songIds) {
    if (USE_MOCKS) {
      await delay()
      const playlist = findMusicPlaylist(id)
      playlist.songs = songIds.map((sid) => playlist.songs.find((s) => s.id === sid)).filter(Boolean)
      return envelope('Playlist reordenada exitosamente', null)
    }
    const { data } = await api.put(`/playlists/${id}/songs/reorder`, { song_ids: songIds })
    return data
  },
}
