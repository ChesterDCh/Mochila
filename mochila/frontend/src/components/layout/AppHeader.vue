<template>
  <header class="app-header" :class="{ solid: scrolled, 'search-expanded': ui.searchOpen }">
    <div class="container header-inner">
      <div class="header-left">
        <button class="icon-btn menu-btn" type="button" aria-label="Abrir menú lateral" @click="ui.mobileSidebarOpen = true">
          <GlyphIcon name="menu" :size="20" />
        </button>

        <router-link to="/" class="brand brand-plate" aria-label="Mochila …para la familia, ir al inicio" @click="ui.closeOverlays()">
          <img :src="logo" alt="mochila …para la familia" class="brand-logo" />
        </router-link>

        <nav class="top-links" aria-label="Enlaces destacados">
          <router-link v-for="link in topLinks" :key="link.label" :to="link.to" class="top-link">
            <GlyphIcon :name="link.glyph" :size="15" />
            <span>{{ link.label }}</span>
          </router-link>
        </nav>
      </div>

      <div class="header-right">
        <form class="search-box" :class="{ open: ui.searchOpen }" role="search" @submit.prevent="submitSearch">
          <button
            type="button"
            class="search-btn"
            aria-label="Buscar"
            :aria-expanded="ui.searchOpen"
            @click="onSearchClick"
          >
            <SearchIcon />
          </button>
          <input
            ref="searchInput"
            v-model="query"
            type="search"
            placeholder="Buscar títulos, artistas…"
            aria-label="Buscar títulos, artistas o géneros"
            @keydown.esc="ui.searchOpen = false"
          />
        </form>

        <AppNotifications />

        <button
          type="button"
          class="icon-btn theme-btn"
          :aria-label="ui.theme === 'dark' ? 'Activar modo claro' : 'Activar modo oscuro'"
          :title="ui.theme === 'dark' ? 'Modo claro' : 'Modo oscuro'"
          @click="ui.toggleTheme()"
        >
          <Transition name="theme-pop" mode="out-in">
            <GlyphIcon v-if="ui.theme === 'dark'" key="sun" name="sun" :size="19" />
            <GlyphIcon v-else key="moon" name="moon" :size="19" />
          </Transition>
        </button>

        <router-link v-if="!auth.isAuthenticated" to="/login" class="btn btn-primary btn-sm login-btn">Entrar</router-link>
        <div v-else class="user-menu">
          <router-link to="/mi-cesta" class="icon-btn basket-link" aria-label="Mi cesta de descargas" title="Mi cesta de descargas">
            <BasketIcon :size="20" />
            <span v-if="basket.count" class="basket-count">{{ basket.count }}</span>
          </router-link>
          <router-link to="/mi-cuenta" class="avatar-link" title="Mi cuenta">
            <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user.name" class="avatar" />
            <span v-else class="avatar avatar-fallback">{{ initials }}</span>
          </router-link>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCatalogStore } from '@/stores/catalog'
import { useUiStore } from '@/stores/ui'
import SearchIcon from '@/components/ui/icons/SearchIcon.vue'
import BasketIcon from '@/components/ui/icons/BasketIcon.vue'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import AppNotifications from '@/components/layout/AppNotifications.vue'
import { useBasketStore } from '@/stores/basket'
import logo from '@/assets/icons/mochila-logo.png'

const auth = useAuthStore()
const catalog = useCatalogStore()
const ui = useUiStore()
const basket = useBasketStore()

// Enlaces superiores, como en la portada de Mochila
const topLinks = [
  { label: 'Opiniones', to: { name: 'Collections' }, glyph: 'message' },
  { label: 'Mochila Offline', to: { name: 'OfflineFTP' }, glyph: 'offline' },
  { label: 'Emisora', to: { name: 'Radio' }, glyph: 'radio' },
  { label: 'TV', to: { name: 'Tv' }, glyph: 'tv' },
]

// El contador de la cesta se carga al iniciar sesión y se vacía al cerrarla
watch(
  () => auth.isAuthenticated,
  (loggedIn) => (loggedIn ? basket.load().catch(() => {}) : basket.clear()),
  { immediate: true },
)
const router = useRouter()

const query = ref('')
const searchInput = ref(null)
const scrolled = ref(false)

const initials = computed(() => (auth.user?.name || '?').trim().charAt(0).toUpperCase())

function onSearchClick() {
  const narrow = window.matchMedia('(max-width: 1100px)').matches
  // En pantallas estrechas el buscador se despliega al pulsar la lupa
  if (narrow && !ui.searchOpen) {
    ui.searchOpen = true
    nextTick(() => searchInput.value?.focus())
    return
  }
  if (query.value.trim()) submitSearch()
  else searchInput.value?.focus()
}

function submitSearch() {
  const text = query.value.trim()
  if (!text) return
  router.push({ name: 'Search', query: { q: text } })
  ui.searchOpen = false
}

function onScroll() {
  scrolled.value = window.scrollY > 8
}

onMounted(() => {
  catalog.ensureGenres().catch(() => {})
  window.addEventListener('scroll', onScroll, { passive: true })
})
onUnmounted(() => window.removeEventListener('scroll', onScroll))
</script>

<style scoped>
.app-header {
  position: sticky;
  top: 0;
  z-index: 120;
  /* En la app móvil el WebView ocupa toda la pantalla (viewport-fit=cover):
     el inset deja la barra de estado libre. En la web vale 0. */
  min-height: calc(var(--header-height) + env(safe-area-inset-top));
  padding-top: env(safe-area-inset-top);
  display: flex;
  align-items: center;
  background: var(--header-bg);
  backdrop-filter: blur(16px) saturate(140%);
  -webkit-backdrop-filter: blur(16px) saturate(140%);
  border-bottom: 1px solid transparent;
  transition: background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.app-header.solid {
  border-bottom-color: var(--border);
  box-shadow: var(--shadow-soft);
}

.header-inner {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0;
}

.brand {
  flex-shrink: 0;
  padding: 0.4rem 0.85rem;
  border-radius: 14px;
}

.brand-logo {
  height: 26px;
  width: auto;
}

.top-links {
  display: flex;
  align-items: center;
  gap: 0.15rem;
  min-width: 0;
}

.top-link {
  display: inline-flex;
  align-items: center;
  gap: 0.36rem;
  padding: 0.42rem 0.55rem;
  border-radius: 999px;
  color: var(--text-dim);
  font-size: 0.82rem;
  font-weight: 600;
  white-space: nowrap;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.top-link svg {
  color: var(--accent);
}

.top-link:hover,
.top-link.router-link-active {
  color: var(--text);
  background: var(--accent-soft);
}

.header-right {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-shrink: 0;
}

.icon-btn {
  background: transparent;
  border: 1px solid transparent;
  color: var(--text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
}

.icon-btn:hover {
  background: var(--surface-hover);
  border-color: var(--border);
}

.menu-btn {
  display: none;
}

/* ---- Buscador ---- */
.search-box {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.22rem 0.35rem 0.22rem 0.3rem;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  box-shadow: var(--shadow-soft);
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.search-box:focus-within {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px var(--accent-soft);
}

.search-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--text-dim);
  transition: color 0.15s ease, background-color 0.15s ease;
}

.search-btn:hover {
  color: var(--accent);
  background: var(--accent-soft);
}

.search-box input {
  width: clamp(130px, 15vw, 240px);
  padding: 0.3rem 0.55rem 0.3rem 0.15rem;
  border: none;
  background: transparent;
  color: var(--text);
  font-size: 0.86rem;
  outline: none;
  transition: width 0.22s ease, opacity 0.2s ease, padding 0.2s ease;
}

.search-box input::placeholder {
  color: var(--text-faint);
}

.search-box input::-webkit-search-cancel-button {
  cursor: pointer;
}

/* ---- Toggle de tema ---- */
.theme-btn {
  position: relative;
  overflow: hidden;
}

.theme-btn:hover {
  color: var(--accent);
}

.theme-pop-enter-active,
.theme-pop-leave-active {
  transition: transform 0.18s ease, opacity 0.18s ease;
}

.theme-pop-enter-from {
  transform: rotate(-90deg) scale(0.4);
  opacity: 0;
}

.theme-pop-leave-to {
  transform: rotate(90deg) scale(0.4);
  opacity: 0;
}

.btn-sm {
  padding: 0.52rem 1.05rem;
  font-size: 0.85rem;
  border-radius: 999px;
}

.user-menu {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.basket-link {
  position: relative;
}

.basket-count {
  position: absolute;
  top: -3px;
  right: -5px;
  min-width: 18px;
  height: 18px;
  padding: 0 4px;
  border-radius: 9px;
  background: var(--gradient-accent);
  color: #fff;
  font-size: 0.68rem;
  font-weight: 800;
  line-height: 18px;
  text-align: center;
}

.avatar-link {
  display: block;
}

.avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid transparent;
  transition: border-color 0.15s ease;
}

.avatar-link:hover .avatar {
  border-color: var(--accent);
}

.avatar-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--gradient-accent);
  color: #fff;
  font-weight: 800;
}

/* En pantallas medianas se ocultan los enlaces superiores (siguen en el menú lateral) */
@media (max-width: 1220px) {
  .top-links {
    display: none;
  }

  .search-box input {
    width: clamp(150px, 15vw, 250px);
  }
}

/* Tabletas: aparece el botón de menú y el buscador se despliega con la lupa */
@media (max-width: 1100px) {
  .menu-btn {
    flex-shrink: 0;
  }

  /* Con el buscador desplegado ocupa el sitio de la placa de marca */
  .search-expanded .brand {
    display: none;
  }

  .search-box {
    border-color: transparent;
    background: transparent;
    box-shadow: none;
    padding: 0;
  }

  .search-box:focus-within {
    box-shadow: none;
  }

  .search-box input {
    width: 0;
    opacity: 0;
    padding: 0;
    pointer-events: none;
  }

  .search-box.open {
    border-color: var(--border);
    background: var(--surface);
    box-shadow: var(--shadow-soft);
    padding: 0.22rem 0.35rem 0.22rem 0.3rem;
  }

  .search-box.open input {
    width: min(44vw, 280px);
    opacity: 1;
    padding: 0.3rem 0.55rem 0.3rem 0.15rem;
    pointer-events: auto;
  }
}

@media (max-width: 1024px) {
  .menu-btn {
    display: inline-flex;
  }
}

@media (max-width: 560px) {
  .header-left {
    gap: 0.5rem;
  }

  .header-right {
    gap: 0.3rem;
  }

  .brand {
    padding: 0.32rem 0.65rem;
  }

  .brand-logo {
    height: 22px;
  }

  .search-box.open input {
    width: 30vw;
  }

  .login-btn {
    padding: 0.48rem 0.85rem;
  }
}
</style>
