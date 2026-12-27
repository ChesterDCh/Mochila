<template>
  <el-container class="shell">
    <div
      class="backdrop"
      :class="{ 'is-visible': sidebarOpen }"
      @click="sidebarOpen = false"
    />

    <el-aside
      :width="menuCollapsed ? '64px' : '220px'"
      class="sidebar"
      :class="{ 'is-open': sidebarOpen, 'is-collapsed': menuCollapsed }"
    >
      <div class="brand">
        <template v-if="menuCollapsed">M<span>A</span></template>
        <template v-else>Mochila <span>Admin</span></template>
      </div>
      <el-menu
        :default-active="activePath"
        :collapse="menuCollapsed"
        :collapse-transition="false"
        router
        class="menu"
      >
        <el-menu-item index="/">
          <el-icon><Odometer /></el-icon>
          <template #title>Dashboard</template>
        </el-menu-item>
        <el-menu-item index="/peliculas">
          <el-icon><Film /></el-icon>
          <template #title>Películas</template>
        </el-menu-item>
        <el-menu-item index="/series">
          <el-icon><Monitor /></el-icon>
          <template #title>Series</template>
        </el-menu-item>
        <el-menu-item index="/colecciones">
          <el-icon><Collection /></el-icon>
          <template #title>Colecciones</template>
        </el-menu-item>
        <el-menu-item index="/generos">
          <el-icon><PriceTag /></el-icon>
          <template #title>Géneros</template>
        </el-menu-item>
        <el-menu-item index="/musica">
          <el-icon><Headset /></el-icon>
          <template #title>Música</template>
        </el-menu-item>
        <el-menu-item index="/documentos">
          <el-icon><Document /></el-icon>
          <template #title>Documentos</template>
        </el-menu-item>
        <el-menu-item index="/compactados">
          <el-icon><Box /></el-icon>
          <template #title>Compactados</template>
        </el-menu-item>
        <el-menu-item index="/radio">
          <el-icon><Microphone /></el-icon>
          <template #title>Radio</template>
        </el-menu-item>
        <el-menu-item v-if="auth.isAdmin" index="/anuncios">
          <el-icon><Promotion /></el-icon>
          <template #title>Anuncios</template>
        </el-menu-item>
        <el-menu-item index="/comentarios">
          <el-icon><ChatDotRound /></el-icon>
          <template #title>Comentarios</template>
        </el-menu-item>
        <el-menu-item v-if="auth.isAdmin" index="/usuarios">
          <el-icon><UserFilled /></el-icon>
          <template #title>Usuarios</template>
        </el-menu-item>
        <el-menu-item v-if="auth.isAdmin" index="/bitacora">
          <el-icon><Tickets /></el-icon>
          <template #title>Bitácora</template>
        </el-menu-item>
        <el-menu-item index="/perfil">
          <el-icon><Avatar /></el-icon>
          <template #title>Mi perfil</template>
        </el-menu-item>
      </el-menu>
    </el-aside>

    <el-container class="main">
      <el-header class="topbar">
        <button
          type="button"
          class="hamburger"
          :class="{ 'is-active': isMobile ? sidebarOpen : !collapsed }"
          :aria-label="isMobile ? 'Abrir menú' : 'Contraer menú'"
          @click="toggleMenu"
        >
          <span />
          <span />
          <span />
        </button>
        <div class="spacer" />
        <el-tooltip :content="isDark ? 'Modo claro' : 'Modo oscuro'" placement="bottom">
          <button
            type="button"
            class="theme-toggle"
            :aria-label="isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
            @click="toggleTheme"
          >
            <el-icon :size="18"><Sunny v-if="isDark" /><Moon v-else /></el-icon>
          </button>
        </el-tooltip>
        <div class="user-info">
          <router-link to="/perfil" class="profile-link">
            <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" class="avatar" />
            <span class="name">{{ auth.user?.name }}</span>
          </router-link>
          <el-tag size="small" :type="auth.isAdmin ? 'danger' : 'warning'">
            {{ auth.isAdmin ? 'Administrador' : 'Moderador' }}
          </el-tag>
          <el-button size="small" @click="logout">Salir</el-button>
        </div>
      </el-header>
      <el-main class="content">
        <router-view />
      </el-main>
    </el-container>
  </el-container>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  Avatar,
  Box,
  ChatDotRound,
  Collection,
  Document,
  Film,
  Headset,
  Microphone,
  Monitor,
  Moon,
  Odometer,
  PriceTag,
  Promotion,
  Sunny,
  Tickets,
  UserFilled,
} from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import { useTheme } from '@/utils/theme'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { isDark, toggleTheme } = useTheme()

const COLLAPSED_KEY = 'admin.sidebarCollapsed'
const mobileQuery = window.matchMedia('(max-width: 768px)')

const sidebarOpen = ref(false)
const isMobile = ref(mobileQuery.matches)
const collapsed = ref(readCollapsed())

// En móvil el menú es un panel deslizante y siempre se muestra completo
const menuCollapsed = computed(() => collapsed.value && !isMobile.value)

function readCollapsed() {
  try {
    return localStorage.getItem(COLLAPSED_KEY) === '1'
  } catch {
    return false
  }
}

function toggleMenu() {
  if (isMobile.value) {
    sidebarOpen.value = !sidebarOpen.value
    return
  }
  collapsed.value = !collapsed.value
  try {
    localStorage.setItem(COLLAPSED_KEY, collapsed.value ? '1' : '0')
  } catch {
    // almacenamiento no disponible: el estado solo dura la sesión
  }
}

function onMediaChange(e) {
  isMobile.value = e.matches
  if (!e.matches) sidebarOpen.value = false
}

onMounted(() => mobileQuery.addEventListener('change', onMediaChange))
onBeforeUnmount(() => mobileQuery.removeEventListener('change', onMediaChange))

const activePath = computed(() => route.path)

watch(() => route.path, () => {
  sidebarOpen.value = false
})

async function logout() {
  await auth.logout()
  router.push({ name: 'Login' })
}
</script>

<style scoped>
.shell {
  min-height: 100vh;
}

.sidebar {
  background: var(--chrome-bg);
  border-right: 1px solid var(--chrome-border);
  overflow-x: hidden;
  transition: width 0.2s ease;
}

.main {
  min-width: 0;
}

.brand {
  padding: 1.1rem 1.2rem;
  font-weight: 700;
  font-size: 1.1rem;
  color: var(--chrome-text-strong);
  border-bottom: 1px solid var(--chrome-border);
  white-space: nowrap;
}

.sidebar.is-collapsed .brand {
  padding-left: 0;
  padding-right: 0;
  text-align: center;
}

.brand span {
  color: var(--accent);
}

.menu {
  border-right: none;
  --el-menu-bg-color: var(--chrome-bg);
  --el-menu-hover-bg-color: var(--chrome-hover);
  --el-menu-text-color: var(--chrome-text);
  --el-menu-active-color: var(--chrome-text-strong);
}

.menu:not(.el-menu--collapse) {
  width: 220px;
}

.menu :deep(.el-menu-item.is-active) {
  background: var(--chrome-hover);
  box-shadow: inset 3px 0 0 var(--accent);
}

.topbar {
  background: var(--chrome-bg);
  border-bottom: 1px solid var(--chrome-border);
  color: var(--chrome-text-strong);
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.spacer {
  flex: 1;
}

.theme-toggle {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  padding: 0;
  border: none;
  border-radius: 50%;
  background: transparent;
  color: var(--chrome-text);
  cursor: pointer;
  flex-shrink: 0;
  transition: background 0.2s ease, color 0.2s ease;
}

.theme-toggle:hover {
  background: var(--chrome-hover);
  color: var(--chrome-text-strong);
}

.user-info {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.profile-link {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  text-decoration: none;
  color: inherit;
}

.avatar {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  object-fit: cover;
}

.name {
  font-weight: 600;
  font-size: 0.9rem;
}

.content {
  padding: 1.5rem;
}

.backdrop {
  display: none;
}

.hamburger {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 4px;
  width: 36px;
  height: 36px;
  padding: 0;
  border: none;
  background: transparent;
  cursor: pointer;
  flex-shrink: 0;
}

.hamburger span {
  display: block;
  width: 20px;
  height: 2px;
  background: var(--chrome-text-strong);
  border-radius: 2px;
  transition: transform 0.2s ease, opacity 0.2s ease;
}

.hamburger.is-active span:nth-child(1) {
  transform: translateY(6px) rotate(45deg);
}

.hamburger.is-active span:nth-child(2) {
  opacity: 0;
}

.hamburger.is-active span:nth-child(3) {
  transform: translateY(-6px) rotate(-45deg);
}

@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 1000;
    width: 220px !important;
    transform: translateX(-100%);
    transition: transform 0.25s ease;
    box-shadow: 2px 0 12px rgba(0, 0, 0, 0.15);
  }

  .sidebar.is-open {
    transform: translateX(0);
  }

  .backdrop {
    display: block;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.4);
    z-index: 999;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.2s ease;
  }

  .backdrop.is-visible {
    opacity: 1;
    pointer-events: auto;
  }

  .content {
    padding: 1rem;
  }

  .user-info .name {
    display: none;
  }
}
</style>
