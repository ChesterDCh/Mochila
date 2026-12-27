import { defineStore } from 'pinia'
import { authService, persistSession } from '@/services/authService'
import { clearToken, getToken } from '@/services/api'

const STAFF_ROLES = ['administrador', 'moderador']

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    ready: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.user,
    roleNames: (state) => (state.user?.roles || []).map((r) => r.name),
    isAdmin: (state) => state.user?.roles?.some((r) => r.name === 'administrador'),
    isModerator: (state) => state.user?.roles?.some((r) => r.name === 'moderador'),
    isStaff: (state) => state.user?.roles?.some((r) => STAFF_ROLES.includes(r.name)),
  },

  actions: {
    async login(payload) {
      const { user, token } = await authService.login(payload)
      const isStaff = (user.roles || []).some((r) => STAFF_ROLES.includes(r.name))

      if (!isStaff) {
        const error = new Error('Tu cuenta no tiene acceso a este panel.')
        error.code = 'NOT_STAFF'
        throw error
      }

      persistSession(token)
      this.user = user
      return user
    },

    async logout() {
      try {
        await authService.logout()
      } finally {
        clearToken()
        this.user = null
      }
    },

    async fetchCurrentUser() {
      if (!getToken()) {
        this.ready = true
        return
      }
      try {
        const { user } = await authService.me()
        if (!(user.roles || []).some((r) => STAFF_ROLES.includes(r.name))) {
          clearToken()
          this.user = null
        } else {
          this.user = user
        }
      } catch {
        clearToken()
        this.user = null
      } finally {
        this.ready = true
      }
    },
  },
})
