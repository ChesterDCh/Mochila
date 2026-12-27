import api, { setToken, clearToken } from './api'

export const authService = {
  async login(payload) {
    const { data } = await api.post('/auth/login', payload)
    return data
  },

  async me() {
    const { data } = await api.get('/auth/me')
    return data
  },

  async logout() {
    const { data } = await api.post('/auth/logout')
    clearToken()
    return data
  },
}

export function persistSession(token) {
  setToken(token)
}
