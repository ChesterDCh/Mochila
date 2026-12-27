<template>
  <!-- Fondo oscuro del panel en móvil -->
  <div class="sidebar-scrim" :class="{ show: ui.mobileSidebarOpen }" aria-hidden="true" @click="ui.closeMobileSidebar()" />

  <aside class="app-sidebar" :class="{ collapsed, open: ui.mobileSidebarOpen }" aria-label="Menú lateral">
    <div class="sidebar-head">
      <router-link to="/" class="sidebar-brand" aria-label="Mochila, ir al inicio" @click="onNavigate">
        <span class="brand-mark">
          <img :src="mascot" alt="" width="34" height="34" />
        </span>
        <span class="brand-text">
          <span class="brand-title">mochila</span>
          <span class="brand-sub">…para la familia</span>
        </span>
      </router-link>

      <button
        type="button"
        class="collapse-btn"
        :aria-label="ui.sidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral'"
        :aria-expanded="!ui.sidebarCollapsed"
        :title="ui.sidebarCollapsed ? 'Expandir menú' : 'Contraer menú'"
        @click="ui.toggleSidebar()"
      >
        <ChevronIcon :direction="ui.sidebarCollapsed ? 'right' : 'left'" :size="15" />
      </button>

      <button type="button" class="mobile-close" aria-label="Cerrar menú" @click="ui.closeMobileSidebar()">
        <GlyphIcon name="close" :size="18" />
      </button>
    </div>

    <nav class="sidebar-nav" aria-label="Secciones">
      <p class="nav-heading">Explorar</p>
      <ul class="nav-list">
        <li v-for="item in mainLinks" :key="item.label">
          <router-link :to="item.to" class="nav-item" :title="collapsed ? item.label : undefined" @click="onNavigate">
            <span class="nav-icon" :style="{ '--tile': item.color, '--tile-soft': item.soft }">
              <img v-if="item.icon" :src="item.icon" alt="" width="22" height="22" />
              <GlyphIcon v-else :name="item.glyph" :size="19" />
            </span>
            <span class="nav-text">{{ item.label }}</span>
            <span v-if="item.live" class="live-dot" aria-hidden="true" />
          </router-link>
        </li>
      </ul>

      <p class="nav-heading">Géneros</p>
      <button
        type="button"
        class="nav-item nav-toggle"
        :class="{ 'is-open': showGenres, 'is-current': route.name === 'Genre' }"
        :title="collapsed ? 'Géneros' : undefined"
        :aria-expanded="showGenres"
        @click="toggleGenres"
      >
        <span class="nav-icon" style="--tile: #c084fc; --tile-soft: rgba(192, 132, 252, 0.16)">
          <GlyphIcon name="tag" :size="19" />
        </span>
        <span class="nav-text">Géneros</span>
        <span class="nav-caret" :class="{ open: genresOpen }">
          <ChevronIcon :size="14" />
        </span>
      </button>
      <ul v-show="showGenres" class="genre-list">
        <li v-for="genre in catalog.genres" :key="genre.id">
          <router-link :to="{ name: 'Genre', params: { slug: genre.slug } }" class="genre-link" @click="onNavigate">
            {{ genre.name }}
          </router-link>
        </li>
      </ul>

      <p class="nav-heading">Cuenta</p>
      <ul class="nav-list">
        <template v-if="auth.isAuthenticated">
          <li>
            <router-link to="/mi-cuenta" class="nav-item" :title="collapsed ? 'Mi cuenta' : undefined" @click="onNavigate">
              <span class="nav-icon" style="--tile: #60a5fa; --tile-soft: rgba(96, 165, 250, 0.16)">
                <GlyphIcon name="user" :size="19" />
              </span>
              <span class="nav-text">Mi cuenta</span>
            </router-link>
          </li>
          <li>
            <router-link to="/mis-playlists" class="nav-item" :title="collapsed ? 'Mis listas' : undefined" @click="onNavigate">
              <span class="nav-icon" style="--tile: #f472b6; --tile-soft: rgba(244, 114, 182, 0.16)">
                <GlyphIcon name="list" :size="19" />
              </span>
              <span class="nav-text">Mis listas</span>
            </router-link>
          </li>
          <li>
            <router-link to="/mi-cesta" class="nav-item" :title="collapsed ? 'Mi cesta' : undefined" @click="onNavigate">
              <span class="nav-icon" style="--tile: #fbbf24; --tile-soft: rgba(251, 191, 36, 0.16)">
                <GlyphIcon name="offline" :size="19" />
              </span>
              <span class="nav-text">Mi cesta</span>
              <span v-if="basket.count" class="nav-badge">{{ basket.count }}</span>
            </router-link>
          </li>
          <li>
            <button type="button" class="nav-item nav-logout" :title="collapsed ? 'Cerrar sesión' : undefined" @click="logout">
              <span class="nav-icon" style="--tile: #fb7185; --tile-soft: rgba(251, 113, 133, 0.16)">
                <GlyphIcon name="logout" :size="19" />
              </span>
              <span class="nav-text">Cerrar sesión</span>
            </button>
          </li>
        </template>
        <template v-else>
          <li>
            <router-link to="/login" class="nav-item" :title="collapsed ? 'Iniciar sesión' : undefined" @click="onNavigate">
              <span class="nav-icon" style="--tile: #34d399; --tile-soft: rgba(52, 211, 153, 0.16)">
                <GlyphIcon name="login" :size="19" />
              </span>
              <span class="nav-text">Iniciar sesión</span>
            </router-link>
          </li>
          <li>
            <router-link to="/registro" class="nav-item" :title="collapsed ? 'Crear cuenta' : undefined" @click="onNavigate">
              <span class="nav-icon" style="--tile: #38bdf8; --tile-soft: rgba(56, 189, 248, 0.16)">
                <GlyphIcon name="user-plus" :size="19" />
              </span>
              <span class="nav-text">Crear cuenta</span>
            </router-link>
          </li>
        </template>
      </ul>
    </nav>

    <div class="sidebar-foot">
      <button
        type="button"
        class="theme-switch"
        role="switch"
        :aria-checked="ui.theme === 'light'"
        :aria-label="ui.theme === 'light' ? 'Cambiar a modo oscuro' : 'Cambiar a modo claro'"
        :title="collapsed ? (ui.theme === 'light' ? 'Modo claro' : 'Modo oscuro') : undefined"
        @click="ui.toggleTheme()"
      >
        <span class="theme-switch-icon">
          <GlyphIcon :name="ui.theme === 'light' ? 'sun' : 'moon'" :size="17" />
        </span>
        <span class="nav-text theme-switch-label">{{ ui.theme === 'light' ? 'Modo claro' : 'Modo oscuro' }}</span>
        <span class="switch-track" :class="{ on: ui.theme === 'light' }" aria-hidden="true">
          <span class="switch-thumb" />
        </span>
      </button>
      <p class="sidebar-copy">© {{ year }} Mochila</p>
    </div>
  </aside>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useBasketStore } from '@/stores/basket'
import { useCatalogStore } from '@/stores/catalog'
import { useUiStore } from '@/stores/ui'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import ChevronIcon from '@/components/ui/icons/ChevronIcon.vue'

// Iconos de insignia propios para cada sección del menú lateral: cada categoría
// tiene su símbolo (nada de reutilizar el icono de otra, como pasaba con Series,
// Documentos y Estanquillo).
import iconHome from '@/assets/icons/nav-inicio.svg'
import iconMovies from '@/assets/icons/nav-peliculas.svg'
import iconSeries from '@/assets/icons/nav-series.svg'
import iconMusic from '@/assets/icons/nav-musica.svg'
import iconDocs from '@/assets/icons/nav-documentos.svg'
import iconArchive from '@/assets/icons/nav-compactados.svg'
import iconRadio from '@/assets/icons/nav-emisora.svg'
import iconCollections from '@/assets/icons/nav-colecciones.svg'
import mascot from '@/assets/icons/mochila-offline.png'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const basket = useBasketStore()
const catalog = useCatalogStore()
const ui = useUiStore()

// Secciones principales con su icono propio
const mainLinks = [
  { label: 'Inicio', to: { name: 'Home' }, icon: iconHome, color: '#a78bfa', soft: 'rgba(167, 139, 250, 0.18)' },
  { label: 'Películas', to: { name: 'Movies' }, icon: iconMovies, color: '#f472b6', soft: 'rgba(244, 114, 182, 0.18)' },
  { label: 'Series', to: { name: 'SeriesList' }, icon: iconSeries, color: '#fbbf24', soft: 'rgba(251, 191, 36, 0.18)' },
  { label: 'Música', to: { name: 'Music' }, icon: iconMusic, color: '#22d3ee', soft: 'rgba(34, 211, 238, 0.18)' },
  { label: 'Documentos', to: { name: 'Documents' }, icon: iconDocs, color: '#34d399', soft: 'rgba(52, 211, 153, 0.18)' },
  { label: 'Archivos', to: { name: 'Archives' }, icon: iconArchive, color: '#fb923c', soft: 'rgba(251, 146, 60, 0.18)' },
  {
    label: 'Emisora',
    to: { name: 'Radio' },
    icon: iconRadio,
    color: '#fb7185',
    soft: 'rgba(251, 113, 133, 0.18)',
    live: true,
  },
  { label: 'Colecciones', to: { name: 'Collections' }, icon: iconCollections, color: '#60a5fa', soft: 'rgba(96, 165, 250, 0.18)' },
]

const year = new Date().getFullYear()
const genresOpen = ref(false)

// En móvil el panel siempre se muestra completo (aunque esté "retraído" en escritorio)
const isMobile = ref(false)
let mediaQuery = null
let onMediaChange = null

const collapsed = computed(() => ui.sidebarCollapsed && !isMobile.value)
const showGenres = computed(() => genresOpen.value && !collapsed.value)

function toggleGenres() {
  if (collapsed.value) {
    ui.toggleSidebar()
    genresOpen.value = true
    return
  }
  genresOpen.value = !genresOpen.value
}

function onNavigate() {
  ui.closeMobileSidebar()
  ui.closeOverlays()
}

async function logout() {
  try {
    await auth.logout()
  } catch {
    /* la sesión local se limpia igualmente */
  }
  onNavigate()
  router.push({ name: 'Home' })
}

onMounted(() => {
  mediaQuery = window.matchMedia('(max-width: 1024px)')
  isMobile.value = mediaQuery.matches
  onMediaChange = (event) => {
    isMobile.value = event.matches
    if (!event.matches) ui.closeMobileSidebar()
  }
  mediaQuery.addEventListener('change', onMediaChange)
  catalog.ensureGenres().catch(() => {})
})

onBeforeUnmount(() => {
  if (mediaQuery && onMediaChange) mediaQuery.removeEventListener('change', onMediaChange)
})

// Al cambiar de página se cierra el panel móvil
watch(
  () => route.fullPath,
  () => ui.closeMobileSidebar(),
)

// Escape cierra el panel móvil
function onKeydown(event) {
  if (event.key === 'Escape' && ui.mobileSidebarOpen) ui.closeMobileSidebar()
}
onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<style scoped>
.sidebar-scrim {
  position: fixed;
  inset: 0;
  z-index: 240;
  background: rgba(4, 7, 18, 0.62);
  backdrop-filter: blur(3px);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.25s ease;
}

.sidebar-scrim.show {
  opacity: 1;
  pointer-events: auto;
}

.app-sidebar {
  position: fixed;
  top: 0;
  left: 0;
  bottom: 0;
  z-index: 260;
  width: var(--sidebar-w);
  display: flex;
  flex-direction: column;
  background: var(--sidebar-bg);
  color: var(--sidebar-text);
  border-right: 1px solid var(--sidebar-border);
  box-shadow: 14px 0 44px rgba(3, 6, 16, 0.45);
  transition: width 0.28s cubic-bezier(0.4, 0, 0.2, 1), transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Halo decorativo superior */
.app-sidebar::before {
  content: '';
  position: absolute;
  inset: 0 0 auto 0;
  height: 180px;
  background: radial-gradient(200px 120px at 30% 0%, rgba(139, 92, 246, 0.28), transparent 70%);
  pointer-events: none;
}

/* ---- Cabecera ---- */
.sidebar-head {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0.6rem;
  min-height: var(--header-height);
  padding: 0.75rem 1rem 0.75rem 1.1rem;
  border-bottom: 1px solid var(--sidebar-border);
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  min-width: 0;
  flex: 1;
}

.brand-mark {
  flex-shrink: 0;
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  border-radius: 13px;
  background: rgba(255, 255, 255, 0.07);
  border: 1px solid rgba(255, 255, 255, 0.12);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12);
}

.brand-mark img {
  width: 32px;
  height: 32px;
  object-fit: contain;
}

.brand-text {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.15;
  white-space: nowrap;
}

.brand-title {
  font-size: 1.12rem;
  font-weight: 800;
  letter-spacing: -0.01em;
  color: #fff;
}

.brand-sub {
  font-size: 0.7rem;
  font-weight: 600;
  color: var(--sidebar-dim);
  letter-spacing: 0.01em;
}

.collapse-btn {
  position: absolute;
  top: 50%;
  right: -13px;
  transform: translateY(-50%);
  width: 26px;
  height: 26px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.16);
  background: #1b2344;
  color: var(--sidebar-dim);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
  transition: color 0.15s ease, border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease;
  z-index: 2;
}

.collapse-btn:hover {
  color: #fff;
  border-color: rgba(167, 139, 250, 0.7);
  background: #2a1f5c;
  transform: translateY(-50%) scale(1.08);
}

.mobile-close {
  display: none;
  width: 38px;
  height: 38px;
  place-items: center;
  border-radius: 10px;
  border: 1px solid var(--sidebar-border);
  background: rgba(255, 255, 255, 0.04);
  color: var(--sidebar-text);
}

/* ---- Navegación ---- */
.sidebar-nav {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  overflow-x: hidden;
  padding: 0.6rem 0.75rem 1rem;
  scrollbar-width: thin;
  scrollbar-color: rgba(255, 255, 255, 0.16) transparent;
}

.nav-heading {
  padding: 0.85rem 0.65rem 0.4rem;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: rgba(154, 165, 196, 0.75);
  white-space: nowrap;
}

.nav-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.nav-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  width: 100%;
  min-height: 48px;
  padding: 0.4rem 0.65rem;
  border: 0;
  border-radius: 13px;
  background: transparent;
  color: var(--sidebar-dim);
  font-size: 0.92rem;
  font-weight: 600;
  text-align: left;
  transition: background-color 0.16s ease, color 0.16s ease;
}

.nav-item:hover {
  background: var(--sidebar-hover);
  color: #fff;
}

.nav-item.router-link-active,
.nav-item.is-current {
  background: linear-gradient(90deg, rgba(139, 92, 246, 0.34) 0%, rgba(139, 92, 246, 0.08) 100%);
  color: #fff;
  box-shadow: inset 3px 0 0 #a78bfa;
}

.nav-item.router-link-active .nav-icon,
.nav-item.is-current .nav-icon {
  transform: scale(1.05);
  box-shadow: 0 0 0 2px rgba(167, 139, 250, 0.4), 0 6px 14px rgba(0, 0, 0, 0.35);
}

.nav-icon {
  flex-shrink: 0;
  width: 36px;
  height: 36px;
  display: grid;
  place-items: center;
  border-radius: 11px;
  background: var(--tile-soft, rgba(255, 255, 255, 0.08));
  border: 1px solid color-mix(in srgb, var(--tile, #8b5cf6) 38%, transparent);
  color: var(--tile, #8b5cf6);
  transition: transform 0.16s ease, box-shadow 0.16s ease;
}

.nav-icon img {
  width: 26px;
  height: 26px;
  object-fit: contain;
}

.nav-text {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.nav-caret {
  margin-left: auto;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  transform: rotate(90deg);
  transition: transform 0.2s ease;
}

.nav-caret.open {
  transform: rotate(-90deg);
}

.live-dot {
  margin-left: auto;
  width: 8px;
  height: 8px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #fb7185;
  box-shadow: 0 0 0 0 rgba(251, 113, 133, 0.65);
  animation: live-pulse 1.8s ease-out infinite;
}

.nav-badge {
  margin-left: auto;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--gradient-accent);
  color: #fff;
  font-size: 0.7rem;
  font-weight: 800;
  line-height: 20px;
  text-align: center;
}

/* Géneros */
.genre-list {
  list-style: none;
  display: grid;
  gap: 0.1rem;
  margin: 0.25rem 0 0.35rem;
  padding: 0.15rem 0 0.15rem 1.15rem;
  border-left: 1px dashed rgba(255, 255, 255, 0.14);
  margin-left: 1.4rem;
}

.genre-link {
  display: block;
  padding: 0.38rem 0.6rem;
  border-radius: 8px;
  color: var(--sidebar-dim);
  font-size: 0.84rem;
  font-weight: 500;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.genre-link:hover {
  color: #fff;
  background: var(--sidebar-hover);
}

.genre-link.router-link-active {
  color: #c4b5fd;
  font-weight: 700;
}

/* ---- Pie del menú ---- */
.sidebar-foot {
  padding: 0.7rem 0.85rem 0.9rem;
  border-top: 1px solid var(--sidebar-border);
  background: rgba(0, 0, 0, 0.16);
}

.theme-switch {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  width: 100%;
  min-height: 46px;
  padding: 0.4rem 0.55rem;
  border: 1px solid var(--sidebar-border);
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.04);
  color: var(--sidebar-text);
  font-size: 0.86rem;
  font-weight: 600;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}

.theme-switch:hover {
  background: var(--sidebar-hover);
  border-color: rgba(167, 139, 250, 0.45);
}

.theme-switch-icon {
  flex-shrink: 0;
  width: 30px;
  height: 30px;
  display: grid;
  place-items: center;
  border-radius: 9px;
  background: rgba(139, 92, 246, 0.22);
  color: #c4b5fd;
}

.theme-switch-label {
  flex: 1;
  text-align: left;
}

.switch-track {
  position: relative;
  flex-shrink: 0;
  width: 38px;
  height: 22px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.14);
  transition: background 0.2s ease;
}

.switch-track.on {
  background: linear-gradient(135deg, #8b5cf6, #ec4899);
}

.switch-thumb {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.35);
  transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.switch-track.on .switch-thumb {
  transform: translateX(16px);
}

.sidebar-copy {
  margin-top: 0.55rem;
  padding: 0 0.3rem;
  font-size: 0.7rem;
  color: rgba(154, 165, 196, 0.65);
  white-space: nowrap;
  overflow: hidden;
}

/* ---- Estado retraído (solo escritorio) ---- */
.app-sidebar.collapsed {
  width: var(--sidebar-w-collapsed);
}

.app-sidebar.collapsed .sidebar-head {
  justify-content: center;
  padding: 0.75rem 0.5rem;
}

.app-sidebar.collapsed .sidebar-brand {
  flex: 0 0 auto;
}

.app-sidebar.collapsed .brand-text,
.app-sidebar.collapsed .nav-text,
.app-sidebar.collapsed .nav-caret,
.app-sidebar.collapsed .live-dot,
.app-sidebar.collapsed .nav-badge,
.app-sidebar.collapsed .sidebar-copy,
.app-sidebar.collapsed .genre-list {
  display: none;
}

.app-sidebar.collapsed .sidebar-nav {
  padding-left: 0.6rem;
  padding-right: 0.6rem;
}

.app-sidebar.collapsed .nav-heading {
  height: 1px;
  padding: 0;
  margin: 0.7rem 0.55rem;
  font-size: 0;
  background: var(--sidebar-border);
  overflow: hidden;
}

.app-sidebar.collapsed .nav-list {
  align-items: center;
}

.app-sidebar.collapsed .nav-item {
  justify-content: center;
  padding: 0.4rem;
  gap: 0;
}

.app-sidebar.collapsed .theme-switch {
  justify-content: center;
  padding: 0.4rem;
}

.app-sidebar.collapsed .switch-track {
  display: none;
}

.app-sidebar.collapsed .sidebar-foot {
  padding: 0.6rem 0.6rem 0.7rem;
}

@keyframes live-pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(251, 113, 133, 0.6);
  }
  70% {
    box-shadow: 0 0 0 7px rgba(251, 113, 133, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(251, 113, 133, 0);
  }
}

/* ---- Móvil / tablet: panel deslizante ---- */
@media (max-width: 1024px) {
  .app-sidebar {
    width: min(304px, 86vw);
    transform: translateX(-102%);
    box-shadow: none;
  }

  .app-sidebar.open {
    transform: translateX(0);
    box-shadow: 18px 0 50px rgba(3, 6, 16, 0.55);
  }

  .collapse-btn {
    display: none;
  }

  .mobile-close {
    display: inline-grid;
  }
}
</style>
