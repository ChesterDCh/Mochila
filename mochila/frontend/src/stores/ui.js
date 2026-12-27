import { defineStore } from 'pinia'

const THEME_KEY = 'mochila_theme'
const SIDEBAR_KEY = 'mochila_sidebar_collapsed'

function readStorage(key) {
  try {
    return localStorage.getItem(key)
  } catch {
    return null
  }
}

function writeStorage(key, value) {
  try {
    localStorage.setItem(key, value)
  } catch {
    /* almacenamiento no disponible (modo privado, WebView…) */
  }
}

function preferredTheme() {
  const saved = readStorage(THEME_KEY)
  if (saved === 'light' || saved === 'dark') return saved
  if (typeof window !== 'undefined' && window.matchMedia?.('(prefers-color-scheme: light)').matches) return 'light'
  return 'dark'
}

// Temporizadores del efecto de carga (fuera del estado reactivo)
let loadingShownAt = 0
let loadingTimer = null

export const useUiStore = defineStore('ui', {
  state: () => ({
    mobileMenuOpen: false,
    searchOpen: false,
    // Menú lateral: retraído en escritorio, abierto como panel en móvil
    sidebarCollapsed: readStorage(SIDEBAR_KEY) === '1',
    mobileSidebarOpen: false,
    // Tema claro/oscuro
    theme: preferredTheme(),
    // Pantalla de carga con el icono de la mochila
    loading: true,
    loadingLabel: 'Preparando tu mochila…',
    // Panel del asistente de ayuda (se abre desde el menú de perfil)
    chatOpen: false,
  }),

  actions: {
    closeOverlays() {
      this.mobileMenuOpen = false
      this.searchOpen = false
      this.mobileSidebarOpen = false
      this.chatOpen = false
    },

    openChat() {
      this.chatOpen = true
    },

    closeChat() {
      this.chatOpen = false
    },

    toggleChat() {
      this.chatOpen = !this.chatOpen
    },

    closeMobileSidebar() {
      this.mobileSidebarOpen = false
    },

    toggleSidebar() {
      this.sidebarCollapsed = !this.sidebarCollapsed
      writeStorage(SIDEBAR_KEY, this.sidebarCollapsed ? '1' : '0')
    },

    // ---- Tema claro / oscuro ----
    initTheme() {
      this.applyTheme()
      if (typeof window !== 'undefined' && window.matchMedia) {
        const media = window.matchMedia('(prefers-color-scheme: light)')
        media.addEventListener?.('change', (event) => {
          // Solo sigue al sistema si el usuario no ha elegido un tema
          if (readStorage(THEME_KEY)) return
          this.theme = event.matches ? 'light' : 'dark'
          this.applyTheme()
        })
      }
    },

    applyTheme() {
      if (typeof document === 'undefined') return
      const root = document.documentElement
      root.dataset.theme = this.theme
      root.style.colorScheme = this.theme
      document.querySelector('meta[name="theme-color"]')?.setAttribute('content', this.theme === 'light' ? '#f2f4fb' : '#080b14')
    },

    setTheme(theme) {
      this.theme = theme === 'light' ? 'light' : 'dark'
      writeStorage(THEME_KEY, this.theme)
      this.applyTheme()
    },

    toggleTheme() {
      this.setTheme(this.theme === 'dark' ? 'light' : 'dark')
    },

    // ---- Efecto de carga (icono de mochila centrado) ----
    beginLoading(label = 'Cargando…') {
      if (loadingTimer) {
        clearTimeout(loadingTimer)
        loadingTimer = null
      }
      this.loadingLabel = label
      this.loading = true
      loadingShownAt = Date.now()
    },

    // Oculta el loader tras `minVisible` ms como mínimo para que no parpadee
    endLoading(minVisible = 450) {
      if (!this.loading) return
      const wait = Math.max(0, minVisible - (Date.now() - loadingShownAt))
      if (loadingTimer) clearTimeout(loadingTimer)
      loadingTimer = setTimeout(() => {
        this.loading = false
        loadingTimer = null
      }, wait)
    },

    // Carga inicial de la aplicación
    boot() {
      this.beginLoading('Preparando tu mochila…')
      const finish = () => this.endLoading(1300)
      if (typeof document !== 'undefined' && document.readyState === 'complete') finish()
      else window.addEventListener('load', finish, { once: true })
      // Respaldo por si el evento load nunca llega
      setTimeout(finish, 3000)
    },
  },
})
