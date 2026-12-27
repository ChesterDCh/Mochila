import axios from 'axios'
import router from '../router'

// Cliente para el backend real (Laravel 12 + Sanctum). Los servicios de
// dominio (contentService, seriesService, ...) solo lo usan cuando
// USE_MOCKS = false (ver ./config.js) — mismas rutas que backend/routes/api.php.
const api = axios.create({
  baseURL: import.meta.env.VITE_URL_API,
})

const TOKEN_KEY = 'mochila_token'

export const getToken = () => localStorage.getItem(TOKEN_KEY)
export const setToken = (token) => localStorage.setItem(TOKEN_KEY, token)
export const clearToken = () => localStorage.removeItem(TOKEN_KEY)

api.interceptors.request.use((config) => {
  const token = getToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      clearToken()
      router.push({ name: 'Login', query: { redirect: router.currentRoute.value.fullPath } })
    }
    return Promise.reject(error)
  }
)

export default api
