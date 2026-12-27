<template>
  <div class="adm-shell">
    <div v-if="sideOpen" class="adm-scrim" @click="sideOpen = false" />

    <!-- Menú lateral del panel: siempre oscuro, con la marca de Mochila -->
    <aside class="adm-side" :class="{ open: sideOpen }">
      <div class="adm-brand">
        <img :src="logo" alt="Mochila" class="adm-brand-logo" />
        <span class="adm-brand-text">
          <strong>mochila</strong>
          <small>…para la familia</small>
        </span>
        <button type="button" class="adm-side-close" aria-label="Cerrar menú" @click="sideOpen = false">
          <GlyphIcon name="close" :size="18" />
        </button>
      </div>

      <div class="adm-user">
        <span class="adm-user-avatar">
          <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user.name" />
          <span v-else class="avatar-fallback">M</span>
          <i class="adm-dot" aria-hidden="true" />
        </span>
        <span class="adm-user-id">
          <strong>{{ auth.user?.name || 'Invitado' }}</strong>
          <small>@{{ handle }}</small>
        </span>
        <!-- Alta directa de publicación (estilo Picta) -->
        <router-link
          :to="{ name: 'AdminPublicationAdd' }"
          class="adm-user-add"
          title="Adicionar publicación"
          aria-label="Adicionar publicación"
          @click="closeSide"
        >
          <GlyphIcon name="plus" :size="17" />
        </router-link>
      </div>

      <nav class="adm-nav" aria-label="Secciones del Panel de Control">
        <p class="adm-nav-title">General</p>
        <router-link :to="{ name: 'AdminDashboard' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><GlyphIcon name="dashboard" :size="17" /></span>
          Panel de Control
        </router-link>

        <p class="adm-nav-title">Portada</p>
        <router-link :to="{ name: 'AdminPortada' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><img :src="iconInicio" alt="" /></span>
          Página principal
        </router-link>

        <p class="adm-nav-title">Contenido</p>
        <router-link :to="{ name: 'AdminPublications' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><img :src="iconPeliculas" alt="" /></span>
          Publicaciones
        </router-link>
        <router-link :to="{ name: 'AdminSeries' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><img :src="iconSeries" alt="" /></span>
          Series
        </router-link>
        <router-link :to="{ name: 'AdminSeasons' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><GlyphIcon name="calendar" :size="17" /></span>
          Temporadas
        </router-link>
        <router-link :to="{ name: 'AdminLists' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><img :src="iconColecciones" alt="" /></span>
          Listas de reproducción
        </router-link>
        <router-link :to="{ name: 'AdminBooks' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><GlyphIcon name="book" :size="17" /></span>
          Libros
        </router-link>

        <p class="adm-nav-title">Interacciones</p>
        <router-link :to="{ name: 'AdminSuggestions' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><GlyphIcon name="sparkles" :size="17" /></span>
          Sugerencias de contenido
        </router-link>
        <router-link :to="{ name: 'AdminComments' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><GlyphIcon name="message" :size="17" /></span>
          Comentarios
        </router-link>
      </nav>

      <div class="adm-side-foot">
        <router-link :to="{ name: 'Home' }" class="adm-link" @click="closeSide">
          <span class="adm-nav-icon"><GlyphIcon name="arrow-up-right" :size="17" /></span>
          Ver sitio
        </router-link>
        <button type="button" class="adm-link adm-danger" style="width: 100%; border: 0; background: none; cursor: pointer" @click="logout">
          <span class="adm-nav-icon"><GlyphIcon name="logout" :size="17" /></span>
          Cerrar sesión
        </button>
      </div>
    </aside>

    <!-- Contenido del panel -->
    <div class="adm-main">
      <header class="adm-top">
        <button type="button" class="adm-burger" aria-label="Abrir menú del panel" @click="sideOpen = true">
          <GlyphIcon name="menu" :size="20" />
        </button>
        <span class="adm-top-title">Panel de Control</span>
        <span class="adm-top-chip">Demo</span>
        <span class="adm-top-spacer" />
        <button
          type="button"
          class="adm-op"
          :aria-label="ui.theme === 'dark' ? 'Activar modo claro' : 'Activar modo oscuro'"
          :title="ui.theme === 'dark' ? 'Modo claro' : 'Modo oscuro'"
          @click="ui.toggleTheme()"
        >
          <GlyphIcon :name="ui.theme === 'dark' ? 'sun' : 'moon'" :size="17" />
        </button>
        <router-link :to="{ name: 'Home' }" class="adm-btn adm-btn-ghost adm-btn-sm">
          <GlyphIcon name="arrow-up-right" :size="15" />
          Ver sitio
        </router-link>
      </header>

      <main class="adm-body">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import logo from '@/assets/icons/mochila-logo.png'
import iconInicio from '@/assets/icons/nav-inicio.svg'
import iconPeliculas from '@/assets/icons/nav-peliculas.svg'
import iconSeries from '@/assets/icons/nav-series.svg'
import iconColecciones from '@/assets/icons/nav-colecciones.svg'
import './admin.css'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()
const router = useRouter()

const sideOpen = ref(false)

const handle = computed(() => auth.user?.handle || auth.user?.email?.split('@')[0] || 'invitado')

function closeSide() {
  sideOpen.value = false
}

// Al cambiar de sección el menú móvil se recoge
watch(
  () => route.fullPath,
  () => closeSide(),
)

async function logout() {
  closeSide()
  try {
    await auth.logout()
  } catch {
    /* la sesión local se limpia igualmente */
  }
  router.push({ name: 'Home' })
}
</script>
