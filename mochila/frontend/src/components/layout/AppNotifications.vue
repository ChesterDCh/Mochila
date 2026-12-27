<template>
  <div class="notif-root">
    <button
      type="button"
      class="notif-btn"
      :class="{ active: open }"
      aria-label="Notificaciones"
      aria-haspopup="dialog"
      :aria-expanded="open"
      title="Notificaciones"
      @click="toggle"
    >
      <GlyphIcon name="bell" :size="20" />
      <span v-if="notifications.unreadCount" class="notif-count">
        {{ notifications.unreadCount > 9 ? '9+' : notifications.unreadCount }}
      </span>
    </button>

    <!-- El panel se teletransporta al body para quedar por encima del header -->
    <Teleport to="body">
      <Transition name="notif-layer">
        <div v-if="open" class="notif-layer" :class="{ hanging }">
          <div class="notif-scrim" aria-hidden="true" @click="close" />

          <section
            ref="panelEl"
            class="notif-panel"
            role="dialog"
            aria-label="Notificaciones"
            aria-modal="true"
            tabindex="-1"
            @click.stop
          >
            <!-- Pinzas de tendedero: solo se ven en la app móvil / pantallas estrechas -->
            <span class="clothes-pin pin-left" aria-hidden="true" />
            <span class="clothes-pin pin-right" aria-hidden="true" />

            <header class="notif-head">
              <div class="notif-title-wrap">
                <h3 class="notif-title">Notificaciones</h3>
                <span v-if="notifications.unreadCount" class="notif-pill">
                  {{ notifications.unreadCount }} {{ notifications.unreadCount === 1 ? 'nueva' : 'nuevas' }}
                </span>
              </div>
              <div class="notif-actions">
                <button
                  type="button"
                  class="notif-mark"
                  :disabled="!notifications.unreadCount"
                  title="Marcar todas como leídas"
                  @click="notifications.markAllRead()"
                >
                  <GlyphIcon name="check" :size="15" />
                  <span>Marcar leídas</span>
                </button>
                <button type="button" class="notif-tool" aria-label="Cerrar notificaciones" title="Cerrar" @click="close">
                  <GlyphIcon name="close" :size="16" />
                </button>
              </div>
            </header>

            <div class="notif-list">
              <router-link
                v-for="item in notifications.items"
                :key="item.id"
                :to="item.to"
                class="notif-item"
                :class="{ unread: !notifications.isRead(item.id) }"
                @click="onSelect(item)"
              >
                <span class="notif-icon" :style="{ '--k': kindOf(item).color }">
                  <GlyphIcon :name="kindOf(item).glyph" :size="18" />
                </span>
                <span class="notif-body">
                  <span class="notif-text">{{ item.title }}</span>
                  <span class="notif-meta">
                    <span v-if="!notifications.isRead(item.id)" class="unread-dot" aria-hidden="true" />
                    {{ item.time }}
                  </span>
                </span>
                <img v-if="item.image" :src="item.image" alt="" class="notif-thumb" loading="lazy" />
              </router-link>
            </div>

            <footer class="notif-foot">
              <router-link to="/notificaciones" class="notif-all" @click="close">
                Ver todas las notificaciones <span aria-hidden="true">→</span>
              </router-link>
            </footer>
          </section>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { NOTIFICATION_KINDS, useNotificationsStore } from '@/stores/notifications'
import { isNative } from '@/utils/platform'

const route = useRoute()
const notifications = useNotificationsStore()

const open = ref(false)
const panelEl = ref(null)
// En la app móvil (o en pantallas muy estrechas) las notificaciones cuelgan
// desde el borde superior como ropa en una tendedera.
const narrow = ref(false)
const hanging = computed(() => isNative || narrow.value)

let mediaQuery = null
let onMediaChange = null

function toggle() {
  open.value = !open.value
}

function close() {
  open.value = false
}

function kindOf(item) {
  return NOTIFICATION_KINDS[item.kind] || NOTIFICATION_KINDS.movie
}

function onSelect(item) {
  notifications.markRead(item.id)
  close()
}

function onKeydown(event) {
  if (event.key === 'Escape' && open.value) close()
}

onMounted(() => {
  mediaQuery = window.matchMedia('(max-width: 640px)')
  narrow.value = mediaQuery.matches
  onMediaChange = (event) => (narrow.value = event.matches)
  mediaQuery.addEventListener('change', onMediaChange)
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  if (mediaQuery && onMediaChange) mediaQuery.removeEventListener('change', onMediaChange)
  window.removeEventListener('keydown', onKeydown)
  document.body.style.overflow = ''
})

watch(
  () => route.fullPath,
  () => close(),
)

// En móvil el panel ocupa la pantalla: se bloquea el scroll de fondo mientras está abierto
watch([open, hanging], ([isOpen, isHanging]) => {
  document.body.style.overflow = isOpen && isHanging ? 'hidden' : ''
  if (isOpen) nextTick(() => panelEl.value?.focus({ preventScroll: true }))
})
</script>

<style scoped>
.notif-root {
  display: inline-flex;
  align-items: center;
}

.notif-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  border: 1px solid transparent;
  background: transparent;
  color: var(--text);
  transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.notif-btn:hover,
.notif-btn.active {
  background: var(--surface-hover);
  border-color: var(--border);
}

.notif-btn.active {
  color: var(--accent);
}

.notif-count {
  position: absolute;
  top: -2px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  padding: 0 4px;
  border-radius: 9px;
  background: var(--gradient-accent);
  color: #fff;
  font-size: 0.64rem;
  font-weight: 800;
  line-height: 18px;
  text-align: center;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
}

/* ---- Capa + fondo ---- */
.notif-layer {
  position: fixed;
  inset: 0;
  z-index: 140;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: calc(var(--header-height) + env(safe-area-inset-top, 0px) + 10px) 1rem 1rem;
  pointer-events: none;
}

.notif-layer-enter-active,
.notif-layer-leave-active {
  transition: opacity 0.26s ease;
}

.notif-layer-enter-from,
.notif-layer-leave-to {
  opacity: 0;
}

.notif-scrim {
  position: absolute;
  inset: 0;
  background: rgba(4, 7, 18, 0.4);
  backdrop-filter: blur(2px);
  -webkit-backdrop-filter: blur(2px);
  pointer-events: auto;
}

.notif-panel {
  position: relative;
  display: flex;
  flex-direction: column;
  width: min(440px, calc(100vw - 2rem));
  max-height: min(72vh, 620px);
  border-radius: 22px;
  border: 1px solid var(--border);
  background: color-mix(in srgb, var(--bg-elevated) 94%, transparent);
  backdrop-filter: blur(18px) saturate(140%);
  -webkit-backdrop-filter: blur(18px) saturate(140%);
  box-shadow: var(--shadow-card), 0 26px 60px rgba(0, 0, 0, 0.42);
  overflow: hidden;
  pointer-events: auto;
  transform-origin: top center;
  outline: none;
  /* Efecto persiana (Shade): se desenrolla desde arriba y desde el centro hacia los lados */
  animation: shade-drop 0.46s cubic-bezier(0.2, 0.85, 0.25, 1) both;
}

.notif-layer-leave-active .notif-panel {
  animation: shade-up 0.24s ease-in both;
}

@keyframes shade-drop {
  0% {
    opacity: 0;
    transform: translateY(-10px);
    clip-path: inset(0 46% 100% 46% round 22px);
  }
  55% {
    opacity: 1;
    clip-path: inset(0 7% 0 7% round 22px);
  }
  100% {
    opacity: 1;
    transform: translateY(0);
    clip-path: inset(0 0 0 0 round 22px);
  }
}

@keyframes shade-up {
  0% {
    opacity: 1;
    transform: translateY(0);
    clip-path: inset(0 0 0 0 round 22px);
  }
  100% {
    opacity: 0;
    transform: translateY(-8px);
    clip-path: inset(0 47% 100% 47% round 22px);
  }
}

/* ---- Cabecera ---- */
.notif-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.95rem 0.85rem 0.65rem 1.05rem;
}

.notif-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
}

.notif-title {
  font-size: 1.04rem;
  font-weight: 800;
  color: var(--text);
  white-space: nowrap;
}

.notif-pill {
  flex-shrink: 0;
  padding: 0.12rem 0.5rem;
  border-radius: 999px;
  background: var(--gradient-accent);
  color: #fff;
  font-size: 0.66rem;
  font-weight: 800;
  letter-spacing: 0.01em;
}

.notif-actions {
  display: flex;
  align-items: center;
  gap: 0.15rem;
  flex-shrink: 0;
}

.notif-mark {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.32rem 0.5rem;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: var(--text-dim);
  font-size: 0.74rem;
  font-weight: 700;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.notif-mark:hover:not(:disabled) {
  color: var(--accent);
  background: var(--accent-soft);
}

.notif-mark:disabled {
  opacity: 0.4;
  cursor: default;
}

.notif-tool {
  display: inline-grid;
  place-items: center;
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--text-dim);
  transition: color 0.15s ease, background-color 0.15s ease;
}

.notif-tool:hover {
  color: var(--text);
  background: var(--surface-hover);
}

/* ---- Lista ---- */
.notif-list {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  padding: 0.15rem 0.5rem 0.45rem;
  scrollbar-width: thin;
  scrollbar-color: var(--border-strong) transparent;
}

.notif-item {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  padding: 0.58rem 0.55rem;
  border-radius: 14px;
  color: var(--text);
  transition: background-color 0.15s ease;
}

.notif-item:hover {
  background: var(--surface-hover);
}

.notif-item.unread {
  background: color-mix(in srgb, var(--accent) 7%, transparent);
}

.notif-item.unread:hover {
  background: color-mix(in srgb, var(--accent) 12%, transparent);
}

.notif-icon {
  flex-shrink: 0;
  width: 38px;
  height: 38px;
  display: grid;
  place-items: center;
  border-radius: 12px;
  background: color-mix(in srgb, var(--k, var(--accent)) 16%, transparent);
  border: 1px solid color-mix(in srgb, var(--k, var(--accent)) 40%, transparent);
  color: var(--k, var(--accent));
}

.notif-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.16rem;
}

.notif-text {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  font-size: 0.86rem;
  font-weight: 700;
  line-height: 1.3;
  color: var(--text-dim);
}

.notif-item.unread .notif-text {
  color: var(--text);
}

.notif-meta {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.75rem;
  color: var(--text-faint);
}

.unread-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: var(--accent);
  box-shadow: 0 0 0 3px var(--accent-soft);
}

.notif-thumb {
  flex-shrink: 0;
  width: 64px;
  height: 42px;
  object-fit: cover;
  border-radius: 9px;
  background: var(--surface);
  border: 1px solid var(--border);
}

/* ---- Pie ---- */
.notif-foot {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0.6rem 0.9rem 0.72rem;
  border-top: 1px solid var(--border);
}

.notif-all {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.3rem 0.65rem;
  border-radius: 999px;
  color: var(--accent);
  font-size: 0.82rem;
  font-weight: 700;
  transition: background-color 0.15s ease;
}

.notif-all:hover {
  background: var(--accent-soft);
}

/* ---- Tendedero (app móvil / pantallas estrechas) ---- */
.clothes-pin {
  display: none;
}

.notif-layer.hanging {
  padding: 0;
  align-items: flex-start;
  justify-content: stretch;
}

.notif-layer.hanging::before {
  content: '';
  position: absolute;
  top: calc(env(safe-area-inset-top, 0px) + 6px);
  left: 0;
  right: 0;
  height: 2px;
  background: linear-gradient(
    90deg,
    transparent,
    color-mix(in srgb, var(--text) 42%, transparent) 10%,
    color-mix(in srgb, var(--text) 42%, transparent) 90%,
    transparent
  );
  z-index: 3;
  pointer-events: none;
}

.notif-layer.hanging .notif-scrim {
  background: rgba(4, 7, 18, 0.58);
}

.notif-layer.hanging .notif-panel {
  width: 100%;
  max-width: none;
  max-height: min(84dvh, 780px);
  border-radius: 0 0 26px 26px;
  border-top: 0;
  border-left: 0;
  border-right: 0;
  padding-top: calc(env(safe-area-inset-top, 0px) + 0.35rem);
  overflow: visible;
  animation: tendedera-drop 0.62s cubic-bezier(0.25, 0.9, 0.3, 1.08) both;
}

.notif-layer.hanging.notif-layer-leave-active .notif-panel {
  animation: tendedera-up 0.28s ease-in both;
}

.notif-layer.hanging .clothes-pin {
  display: block;
  position: absolute;
  top: calc(env(safe-area-inset-top, 0px) - 3px);
  width: 9px;
  height: 27px;
  border-radius: 4px;
  background: linear-gradient(180deg, #fbbf24 0%, #f59e0b 55%, #d97706 100%);
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.45), inset 0 -8px 0 rgba(0, 0, 0, 0.16);
  z-index: 4;
}

.notif-layer.hanging .pin-left {
  left: 14%;
  transform: rotate(-7deg);
}

.notif-layer.hanging .pin-right {
  right: 14%;
  transform: rotate(7deg);
}

@keyframes tendedera-drop {
  0% {
    transform: translateY(-105%) rotate(-1.8deg);
  }
  55% {
    transform: translateY(1.4%) rotate(1deg);
  }
  78% {
    transform: translateY(-0.7%) rotate(-0.5deg);
  }
  100% {
    transform: translateY(0) rotate(0deg);
  }
}

@keyframes tendedera-up {
  0% {
    transform: translateY(0) rotate(0deg);
  }
  100% {
    transform: translateY(-106%) rotate(-1deg);
  }
}

@media (max-width: 560px) {
  .notif-layer:not(.hanging) {
    padding-left: 0.5rem;
    padding-right: 0.5rem;
  }

  .notif-panel {
    width: calc(100vw - 1rem);
  }

  .notif-mark span {
    display: none;
  }

  .notif-mark {
    width: 30px;
    height: 30px;
    padding: 0;
    justify-content: center;
  }
}

@media (prefers-reduced-motion: reduce) {
  .notif-panel,
  .notif-layer.hanging .notif-panel {
    animation-duration: 0.01s;
  }
}
</style>
