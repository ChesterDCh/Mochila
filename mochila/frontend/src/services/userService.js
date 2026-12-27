import api, { getToken } from './api'
import { USE_MOCKS } from './config'
import { delay, envelope } from './mockClient'
import { currentMockUser, mockFavoriteSlugs, contentsBySlug } from '@/mocks/data'

// Favoritos en memoria para el modo mock
const favorites = new Set(mockFavoriteSlugs)

export const userService = {
  // PUT /users/profile/update
  async updateProfile({ avatarFile, ...payload }) {
    if (USE_MOCKS) {
      await delay()
      Object.assign(currentMockUser, payload)
      if (avatarFile) currentMockUser.avatar_url = URL.createObjectURL(avatarFile)
      return envelope('Perfil actualizado exitosamente', currentMockUser)
    }
    if (avatarFile) {
      const form = new FormData()
      Object.entries(payload).forEach(([key, value]) => form.append(key, value ?? ''))
      form.append('avatar', avatarFile)
      form.append('_method', 'PUT')
      const { data } = await api.post('/users/profile/update', form)
      return data
    }
    const { data } = await api.put('/users/profile/update', payload)
    return data
  },

  // PUT /users/profile/password
  async changePassword(payload) {
    if (USE_MOCKS) {
      await delay()
      return envelope('Contraseña actualizada exitosamente')
    }
    const { data } = await api.put('/users/profile/password', payload)
    return data
  },

  // GET /users/me/favorites — contenidos marcados como favoritos.
  // Las fichas lo llaman también para invitados: sin sesión no hay favoritos
  // (y así no se dispara el 401 que redirige al login).
  async listFavorites() {
    if (USE_MOCKS) {
      await delay(100)
      return [...favorites].map((slug) => contentsBySlug[slug]).filter(Boolean)
    }
    if (!getToken()) return []
    const { data } = await api.get('/users/me/favorites')
    return data.data.map((f) => f.content)
  },

  async listFavoriteSlugs() {
    return (await this.listFavorites()).map((c) => c.slug)
  },

  // POST /content/{content}/favorite — marca o desmarca (acepta slug o id).
  async toggleFavorite(slug) {
    if (USE_MOCKS) {
      await delay(150)
      if (favorites.has(slug)) favorites.delete(slug)
      else favorites.add(slug)
      return { isFavorite: favorites.has(slug) }
    }
    const { data } = await api.post(`/content/${slug}/favorite`)
    return { isFavorite: data.data.is_favorite }
  },
}
