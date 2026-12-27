<template>
  <div ref="rootEl" class="profile-fab-root">
    <Transition name="profile-pop">
      <section
        v-if="open"
        id="profile-menu"
        class="profile-pop"
        role="menu"
        aria-label="Menú de perfil"
        @keydown.esc.stop="close(true)"
      >
        <!-- Sesión iniciada -->
        <template v-if="auth.isAuthenticated">
          <router-link :to="{ name: 'MyAccount' }" class="pp-head" role="menuitem" @click="close()">
            <span class="pp-avatar">
              <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user?.name" />
              <span v-else class="pp-initials">{{ initials }}</span>
            </span>
            <span class="pp-id">
              <strong class="pp-name">{{ auth.user?.name }}</strong>
              <span class="pp-handle">{{ handle }}</span>
            </span>
            <ChevronIcon :size="16" class="pp-head-caret" />
          </router-link>

          <div class="pp-plan">
            <span class="pp-plan-label">
              <GlyphIcon name="sparkles" :size="15" />
              Cuenta gratuita
            </span>
            <button type="button" class="pp-upgrade" @click="showUpgrade">Actualizar</button>
          </div>

          <div class="pp-sep" role="separator" />

          <div class="pp-group">
            <router-link
              v-for="item in accountLinks"
              :key="item.label"
              :to="item.to"
              class="pp-item"
              role="menuitem"
              @click="close()"
            >
              <GlyphIcon :name="item.icon" :size="18" class="pp-item-icon" />
              <span class="pp-item-label">{{ item.label }}</span>
              <span v-if="item.badge" class="pp-badge">{{ item.badge }}</span>
            </router-link>
          </div>

          <div class="pp-sep" role="separator" />

          <div class="pp-group">
            <router-link :to="{ name: 'AdminDashboard' }" class="pp-item" role="menuitem" @click="close()">
              <GlyphIcon name="dashboard" :size="18" class="pp-item-icon" />
              <span class="pp-item-label">Panel de Control</span>
            </router-link>
            <button type="button" class="pp-item" role="menuitem" @click="openAssistant">
              <GlyphIcon name="message" :size="18" class="pp-item-icon" />
              <span class="pp-item-label">Asistente de ayuda</span>
            </button>
          </div>

          <div class="pp-sep" role="separator" />

          <div class="pp-group">
            <button type="button" class="pp-item pp-danger" role="menuitem" @click="logout">
              <GlyphIcon name="logout" :size="18" class="pp-item-icon" />
              <span class="pp-item-label">Cerrar sesión</span>
            </button>
          </div>
        </template>

        <!-- Sin sesión -->
        <template v-else>
          <div class="pp-head pp-head-guest">
            <span class="pp-avatar pp-avatar-guest">
              <GlyphIcon name="user" :size="23" />
            </span>
            <span class="pp-id">
              <strong class="pp-name">Hola, invitado</strong>
              <span class="pp-handle">Inicia sesión para guardar tus favoritos, descargas y listas.</span>
            </span>
          </div>

          <div class="pp-guest-actions">
            <router-link :to="{ name: 'Login' }" class="pp-btn pp-btn-primary" role="menuitem" @click="close()">
              <GlyphIcon name="login" :size="16" />
              Iniciar sesión
            </router-link>
            <router-link :to="{ name: 'Register' }" class="pp-btn pp-btn-ghost" role="menuitem" @click="close()">
              <GlyphIcon name="user-plus" :size="16" />
              Crear cuenta
            </router-link>
          </div>

          <div class="pp-sep" role="separator" />

          <div class="pp-group">
            <button type="button" class="pp-item" role="menuitem" @click="openAssistant">
              <GlyphIcon name="message" :size="18" class="pp-item-icon" />
              <span class="pp-item-label">Asistente de ayuda</span>
            </button>
          </div>
        </template>
      </section>
    </Transition>

    <button
      ref="btnEl"
      type="button"
      class="profile-fab"
      :class="{ open, guest: !auth.isAuthenticated }"
      :aria-label="open ? 'Cerrar menú de perfil' : 'Abrir menú de perfil'"
      :title="auth.isAuthenticated ? auth.user?.name : 'Tu perfil'"
      aria-haspopup="menu"
      :aria-expanded="open"
      :aria-controls="open ? 'profile-menu' : undefined"
      @click="toggle"
    >
      <span class="fab-ring">
        <span class="fab-inner">
          <img v-if="auth.isAuthenticated && auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user?.name || 'Perfil'" />
          <span v-else-if="auth.isAuthenticated" class="fab-initials">{{ initials }}</span>
          <GlyphIcon v-else name="user" :size="25" />
        </span>
      </span>
      <span class="fab-caret" :class="{ up: open }" aria-hidden="true">
        <ChevronIcon :size="12" />
      </span>
    </button>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Swal from 'sweetalert2'
import { useAuthStore } from '@/stores/auth'
import { useBasketStore } from '@/stores/basket'
import { useUiStore } from '@/stores/ui'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import ChevronIcon from '@/components/ui/icons/ChevronIcon.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const basket = useBasketStore()
const ui = useUiStore()

const rootEl = ref(null)
const btnEl = ref(null)
const open = ref(false)

const initials = computed(() => (auth.user?.name || '?').trim().charAt(0).toUpperCase())

// @usuario: si la API no lo envía, se deriva del correo o del nombre
const handle = computed(() => {
  const user = auth.user
  if (!user) return ''
  const raw = user.username || user.handle || (user.email ? String(user.email).split('@')[0] : user.name)
  return '@' + String(raw || 'usuario').toLowerCase().replace(/\s+/g, '')
})

const accountLinks = computed(() => [
  { label: 'Mi perfil', icon: 'user', to: { name: 'MyAccount' } },
  { label: 'Favoritos', icon: 'heart', to: { name: 'MyAccount', query: { tab: 'favoritos' } } },
  { label: 'Historial', icon: 'clock', to: { name: 'MyAccount', query: { tab: 'historial' } } },
  { label: 'Mis listas', icon: 'list', to: { name: 'MyPlaylists' } },
  { label: 'Mi cesta', icon: 'offline', to: { name: 'MyBasket' }, badge: basket.count || null },
])

function toggle() {
  open.value = !open.value
}

function close(returnFocus = false) {
  if (!open.value) return
  open.value = false
  if (returnFocus) btnEl.value?.focus()
}

// Clic fuera del menú: se cierra
function onPointerDown(event) {
  if (!open.value) return
  if (rootEl.value && !rootEl.value.contains(event.target)) close()
}

function onKeydown(event) {
  if (event.key === 'Escape' && open.value) close(true)
}

onMounted(() => {
  document.addEventListener('pointerdown', onPointerDown, true)
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onPointerDown, true)
  window.removeEventListener('keydown', onKeydown)
})

// Al cambiar de página o abrir el asistente, el menú se recoge
watch(
  () => route.fullPath,
  () => close(),
)
watch(
  () => ui.chatOpen,
  (isOpen) => {
    if (isOpen) close()
  },
)

const dialogTheme = {
  background: 'var(--bg-elevated)',
  color: 'var(--text)',
  confirmButtonColor: 'var(--accent)',
}

// El Panel de Control vive en /panel (su propio layout con menú oscuro)
function showUpgrade() {
  close()
  Swal.fire({
    icon: 'info',
    title: 'Mochila Premium',
    text: 'Los planes con contenido exclusivo y descargas ampliadas llegarán muy pronto. Mientras tanto, disfruta de todo lo que Mochila tiene para ti.',
    confirmButtonText: 'Entendido',
    ...dialogTheme,
  })
}

function openAssistant() {
  close()
  ui.openChat()
}

async function logout() {
  close()
  try {
    await auth.logout()
  } catch {
    /* la sesión local se limpia igualmente */
  }
  router.push({ name: 'Home' })
}
</script>

<style scoped>
.profile-fab-root {
  position: fixed;
  right: 1.25rem;
  bottom: 1.25rem;
  z-index: 66;
}

/* ---- Botón flotante con la foto de perfil ---- */
.profile-fab {
  position: relative;
  display: grid;
  place-items: center;
  width: 58px;
  height: 58px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: transparent;
  filter: drop-shadow(0 12px 24px rgba(0, 0, 0, 0.42));
  transition: transform 0.18s ease, filter 0.18s ease;
}

.profile-fab:hover {
  transform: translateY(-2px) scale(1.03);
}

.profile-fab:active {
  transform: scale(0.96);
}

.fab-ring {
  display: grid;
  place-items: center;
  width: 100%;
  height: 100%;
  padding: 3px;
  border-radius: 50%;
  background: var(--gradient-brand);
  transition: box-shadow 0.2s ease;
}

.profile-fab.open .fab-ring {
  box-shadow: 0 0 0 4px var(--accent-soft);
}

.profile-fab.guest .fab-ring {
  background: linear-gradient(135deg, #a78bfa 0%, #7c3aed 55%, #ec4899 100%);
}

.fab-inner {
  display: grid;
  place-items: center;
  width: 100%;
  height: 100%;
  border-radius: 50%;
  overflow: hidden;
  background: var(--surface);
  color: var(--text);
  border: 2px solid var(--bg);
  font-size: 1.2rem;
  font-weight: 800;
}

.fab-inner img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.profile-fab.guest .fab-inner {
  background: var(--bg-elevated);
  color: var(--accent);
}

.fab-initials {
  line-height: 1;
}

.fab-caret {
  position: absolute;
  right: -2px;
  bottom: -2px;
  display: grid;
  place-items: center;
  width: 21px;
  height: 21px;
  border-radius: 50%;
  background: var(--bg-elevated);
  color: var(--text-dim);
  border: 1px solid var(--border-strong);
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
  transform: rotate(-90deg);
  transition: transform 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}

.profile-fab:hover .fab-caret {
  color: var(--accent);
  border-color: var(--accent);
}

.fab-caret.up {
  transform: rotate(90deg);
  color: var(--accent);
  border-color: var(--accent);
}

/* ---- Menú desplegable ---- */
.profile-pop {
  position: absolute;
  right: 0;
  bottom: calc(100% + 0.8rem);
  width: min(308px, calc(100vw - 1.5rem));
  max-height: calc(100dvh - 6.5rem);
  overflow-y: auto;
  padding: 0.45rem;
  border-radius: 18px;
  border: 1px solid var(--border);
  background: color-mix(in srgb, var(--bg-elevated) 96%, transparent);
  backdrop-filter: blur(20px) saturate(140%);
  -webkit-backdrop-filter: blur(20px) saturate(140%);
  box-shadow: var(--shadow-card), 0 24px 60px rgba(0, 0, 0, 0.45);
  transform-origin: bottom right;
  scrollbar-width: thin;
  scrollbar-color: var(--border-strong) transparent;
}

.profile-pop-enter-active {
  transition: opacity 0.2s ease, transform 0.22s cubic-bezier(0.2, 0.85, 0.25, 1);
}

.profile-pop-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.profile-pop-enter-from,
.profile-pop-leave-to {
  opacity: 0;
  transform: translateY(10px) scale(0.96);
}

/* Cabecera con avatar y nombre */
.pp-head {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.5rem 0.55rem 0.6rem;
  border-radius: 14px;
  color: inherit;
  transition: background-color 0.15s ease;
}

a.pp-head:hover {
  background: var(--surface-hover);
}

.pp-avatar {
  flex-shrink: 0;
  width: 46px;
  height: 46px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  overflow: hidden;
  background: var(--gradient-accent);
  color: #fff;
  font-size: 1.08rem;
  font-weight: 800;
  border: 2px solid color-mix(in srgb, var(--accent) 55%, transparent);
}

.pp-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.pp-avatar-guest {
  background: var(--surface);
  color: var(--accent);
  border-color: var(--border);
}

.pp-id {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.pp-name {
  font-size: 0.95rem;
  font-weight: 800;
  color: var(--text);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pp-handle {
  font-size: 0.78rem;
  color: var(--text-faint);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pp-head-guest .pp-handle {
  white-space: normal;
  line-height: 1.35;
}

.pp-head-caret {
  flex-shrink: 0;
  color: var(--text-faint);
}

/* Fila del plan */
.pp-plan {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin: 0 0.15rem;
  padding: 0.55rem 0.6rem 0.6rem;
  border-top: 1px solid var(--border);
}

.pp-plan-label {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--text-dim);
}

.pp-plan-label svg {
  color: var(--accent-warm);
}

.pp-upgrade {
  padding: 0.26rem 0.68rem;
  border-radius: 999px;
  border: 1px solid color-mix(in srgb, var(--accent-warm) 55%, transparent);
  background: color-mix(in srgb, var(--accent-warm) 14%, transparent);
  color: var(--accent-warm);
  font-size: 0.74rem;
  font-weight: 800;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}

.pp-upgrade:hover {
  background: color-mix(in srgb, var(--accent-warm) 26%, transparent);
}

:root[data-theme='light'] .pp-upgrade,
:root[data-theme='light'] .pp-plan-label svg {
  color: #b45309;
}

.pp-sep {
  height: 1px;
  margin: 0.35rem 0.45rem;
  background: var(--border);
}

/* Opciones */
.pp-group {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.pp-item {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  width: 100%;
  padding: 0.58rem 0.62rem;
  border: 0;
  border-radius: 11px;
  background: transparent;
  color: var(--text-dim);
  font-size: 0.87rem;
  font-weight: 600;
  text-align: left;
  transition: background-color 0.14s ease, color 0.14s ease;
}

.pp-item:hover,
.pp-item:focus-visible {
  background: var(--surface-hover);
  color: var(--text);
}

.pp-item-icon {
  flex-shrink: 0;
  color: var(--text-faint);
  transition: color 0.14s ease;
}

.pp-item:hover .pp-item-icon {
  color: var(--accent);
}

.pp-item-label {
  flex: 1;
  min-width: 0;
}

.pp-badge {
  flex-shrink: 0;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--gradient-accent);
  color: #fff;
  font-size: 0.68rem;
  font-weight: 800;
  line-height: 20px;
  text-align: center;
}

.pp-soon {
  flex-shrink: 0;
  padding: 0.14rem 0.5rem;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 0.62rem;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.pp-danger,
.pp-danger .pp-item-icon {
  color: var(--danger);
}

.pp-danger:hover {
  background: color-mix(in srgb, var(--danger) 13%, transparent);
  color: var(--danger);
}

.pp-danger:hover .pp-item-icon {
  color: var(--danger);
}

/* Invitado */
.pp-guest-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.5rem;
  padding: 0.1rem 0.4rem 0.4rem;
}

.pp-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.58rem 0.5rem;
  border-radius: 11px;
  font-size: 0.82rem;
  font-weight: 700;
  white-space: nowrap;
  transition: filter 0.15s ease, background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.pp-btn-primary {
  background: var(--gradient-accent);
  color: #fff;
  box-shadow: 0 6px 16px rgba(109, 40, 217, 0.35);
}

.pp-btn-primary:hover {
  filter: brightness(1.08);
}

.pp-btn-ghost {
  border: 1px solid var(--border-strong);
  background: var(--surface);
  color: var(--text);
}

.pp-btn-ghost:hover {
  border-color: var(--accent);
  background: var(--accent-soft);
  color: var(--accent);
}

@media (max-width: 480px) {
  .profile-fab-root {
    right: 0.75rem;
    bottom: 0.75rem;
  }

  .profile-fab {
    width: 54px;
    height: 54px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .profile-fab,
  .profile-pop-enter-active,
  .profile-pop-leave-active,
  .fab-caret {
    transition-duration: 0.01s;
  }
}
</style>
