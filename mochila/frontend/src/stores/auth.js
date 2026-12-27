import { defineStore } from 'pinia'
import { authService, persistSession } from '@/services/authService'
import { clearToken, getToken } from '@/services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    ready: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.user,
    roleNames: (state) => (state.user?.roles || []).map((r) => r.name),
    isAdmin: (state) => state.user?.roles?.some((r) => r.name === 'administrador' || r.name === 'admin'),
    // false en cuentas creadas con Google/Facebook: no tienen contraseña propia
    hasPassword: (state) => state.user?.has_password !== false,
    isModerator: (state) => state.user?.roles?.some((r) => r.name === 'moderador' || r.name === 'moderator'),
  },

  actions: {
    async login(payload) {
      const { user, token } = await authService.login(payload)
      persistSession(token)
      this.user = user
      return user
    },

    async register(payload) {
      const { user, token } = await authService.register(payload)
      persistSession(token)
      this.user = user
      return user
    },

    async socialLogin(provider, code) {
      const { user, token } = await authService.socialCallback(provider, code)
      persistSession(token)
      this.user = user
      return user
    },

    async logout() {
      await authService.logout()
      clearToken()
      this.user = null
    },

    async fetchCurrentUser() {
      if (!getToken()) {
        this.ready = true
        return
      }
      try {
        const { user } = await authService.me()
        this.user = user
      } catch {
        clearToken()
        this.user = null
      } finally {
        this.ready = true
      }
    },
  },
})
