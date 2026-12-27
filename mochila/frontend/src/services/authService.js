import api, { setToken, clearToken } from './api'
import { USE_MOCKS } from './config'
import { delay, envelope, ApiError } from './mockClient'
import { users, currentMockUser } from '@/mocks/data'

const mockToken = (user) => `mock-token.${user.id}.${Date.now()}`

// Cuentas demo disponibles en el modo mock (cualquier contraseña sirve).
export const DEMO_ACCOUNTS = users.map((u) => ({ email: u.email, name: u.name }))

async function mockLogin({ email }) {
  await delay()
  const user = users.find((u) => u.email.toLowerCase() === String(email).toLowerCase()) || currentMockUser
  const token = mockToken(user)
  return envelope('Login exitoso', null, { user, token })
}

async function mockRegister({ name, email }) {
  await delay()
  const user = { id: 900 + Math.floor(Math.random() * 100), name, email, avatar_url: null, roles: [{ name: 'client' }] }
  const token = mockToken(user)
  return envelope('Usuario registrado exitosamente', null, { user, token })
}

export const authService = {
  async login(payload) {
    if (USE_MOCKS) {
      const { user, token } = await mockLogin(payload)
      return { user, token }
    }
    const { data } = await api.post('/auth/login', payload)
    return data
  },

  async register(payload) {
    if (USE_MOCKS) {
      // El backend real solo acepta role: admin|moderator|client en el registro público.
      const { user, token } = await mockRegister({ ...payload, role: 'client' })
      return { user, token }
    }
    const { data } = await api.post('/auth/register', { ...payload, role: 'client' })
    return data
  },

  // Proveedores sociales (google, facebook) con credenciales en el backend.
  // En modo mock no hay OAuth real, así que no se ofrece ninguno.
  async socialProviders() {
    if (USE_MOCKS) return []
    const { data } = await api.get('/auth/social/providers')
    return data.providers || []
  },

  // URL de Google/Facebook a la que se envía al usuario. `state` lo verifica
  // AuthCallback.vue al volver (protección CSRF del flujo OAuth).
  async socialRedirectUrl(provider, state) {
    const { data } = await api.get(`/auth/${provider}/redirect`, { params: { state } })
    return data.url
  },

  // Canjea el ?code que devuelve el proveedor por usuario + token de la API
  async socialCallback(provider, code) {
    const { data } = await api.post(`/auth/${provider}/callback`, { code })
    return data
  },

  // Envía el enlace de «¿Olvidaste tu contraseña?» (misma respuesta exista o no el correo)
  async forgotPassword(email) {
    if (USE_MOCKS) {
      await delay()
      return envelope('Si el correo está registrado, te enviamos un enlace para restablecer la contraseña.', null, {})
    }
    const { data } = await api.post('/auth/forgot-password', { email })
    return data
  },

  // { token, email, password, password_confirmation } del enlace del correo
  async resetPassword(payload) {
    if (USE_MOCKS) {
      await delay()
      return envelope('Contraseña restablecida. Ya puedes iniciar sesión.', null, {})
    }
    const { data } = await api.post('/auth/reset-password', payload)
    return data
  },

  async me() {
    if (USE_MOCKS) {
      await delay(150)
      return { user: currentMockUser }
    }
    const { data } = await api.get('/auth/me')
    return data
  },

  async logout() {
    if (USE_MOCKS) {
      await delay(150)
      clearToken()
      return { message: 'Logout exitoso' }
    }
    const { data } = await api.post('/auth/logout')
    clearToken()
    return data
  },
}

// sessionStorage del login social: SocialLoginButtons las guarda antes de ir
// al proveedor y AuthCallback.vue las comprueba al volver
export const OAUTH_STATE_KEY = 'mochila_oauth_state'
export const OAUTH_REDIRECT_KEY = 'mochila_oauth_redirect'

export function persistSession(token) {
  setToken(token)
}

export { ApiError }
