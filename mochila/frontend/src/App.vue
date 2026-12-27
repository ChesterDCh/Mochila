<template>
  <div class="app-shell" :class="{ 'sidebar-collapsed': ui.sidebarCollapsed }">
    <!-- El Panel de Control (/panel) monta su propio layout (AdminLayout, con
         menú lateral oscuro al estilo de admin.picta.cu, marca Mochila):
         el router lo resuelve y el shell del sitio no se renderiza. -->
    <template v-if="!isAdminRoute">
      <AppSidebar />

      <div class="app-main">
        <AppHeader />
        <main class="page">
          <AppBreadcrumb />
          <router-view />
        </main>
        <AppFooter />
      </div>

      <!-- Botón flotante de perfil (abajo a la derecha) y panel del asistente.
           En el reproductor taparían los controles del video, así que se ocultan. -->
      <template v-if="route.name !== 'Player'">
        <FloatingProfile />
        <ChatBot />
      </template>
      <!-- Ventanas flotantes apiladas abajo a la izquierda: la radio y la música encima
           del video. En /ver el video se teletransporta a la página y aquí quedan las demás. -->
      <div
        ref="dockEl"
        class="float-dock"
        :class="{ dragging }"
        :style="dockStyle"
        @pointerdown="onDragStart"
        @click.capture="onDockClick"
        @dragstart.prevent
      >
        <RadioMiniPlayer />
        <MusicMiniPlayer />
        <!-- Sigue reproduciendo en una ventana flotante al salir de /ver -->
        <GlobalPlayer />
      </div>
    </template>

    <!-- /panel → AdminLayout con sus vistas hijas -->
    <router-view v-else />

    <!-- Efecto de carga con el icono de la mochila en el centro -->
    <AppLoader />
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppHeader from '@/components/layout/AppHeader.vue'
import AppFooter from '@/components/layout/AppFooter.vue'
import AppBreadcrumb from '@/components/layout/AppBreadcrumb.vue'
import AppLoader from '@/components/layout/AppLoader.vue'
import FloatingProfile from '@/components/layout/FloatingProfile.vue'
import ChatBot from '@/components/layout/ChatBot.vue'
import GlobalPlayer from '@/components/player/GlobalPlayer.vue'
import RadioMiniPlayer from '@/components/player/RadioMiniPlayer.vue'
import MusicMiniPlayer from '@/components/player/MusicMiniPlayer.vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()

// El Panel de Control sustituye al shell del sitio (sidebar, header, pie…)
const isAdminRoute = computed(() => route.path.startsWith('/panel'))

onMounted(() => {
  auth.fetchCurrentUser()
  ui.boot()
})

// ---- Arrastre de las ventanas flotantes ----
// Hasta que el usuario lo mueve, el CSS lo coloca abajo a la izquierda; después se
// guarda su posición (left/top) limitada al área de contenido de .container.
const DRAG_THRESHOLD = 5 // px antes de considerar que es un arrastre y no un clic
const EDGE_GAP = 16 // separación respecto al header y al borde inferior

const dockEl = ref(null)
const pos = ref(null)
const dragging = ref(false)
let drag = null
let justDragged = false

const dockStyle = computed(() =>
  pos.value ? { left: `${pos.value.x}px`, top: `${pos.value.y}px`, bottom: 'auto' } : null,
)

function cssPx(name, el = document.documentElement) {
  const value = getComputedStyle(el).getPropertyValue(name)
  if (!value) return 0
  const probe = document.createElement('div')
  probe.style.width = value
  document.body.appendChild(probe)
  const px = probe.getBoundingClientRect().width
  probe.remove()
  return px
}

// Límites del contenido del sitio: mismo ancho máximo y padding que .container,
// desplazado a la derecha por el ancho del menú lateral.
function bounds() {
  const vw = document.documentElement.clientWidth
  const shell = dockEl.value?.closest('.app-shell')
  const offset = shell ? cssPx('--sidebar-offset', shell) : 0
  const pad = cssPx('--container-pad')
  // En móvil el menú lateral es un panel superpuesto: no ocupa espacio
  const shift = vw <= 1024 ? 0 : offset
  const area = vw - shift
  const edge = Math.max(pad, (area - cssPx('--container-max')) / 2 + pad)
  return {
    left: shift + edge,
    right: vw - edge,
    top: cssPx('--header-height') + EDGE_GAP,
    bottom: window.innerHeight - EDGE_GAP,
  }
}

function clamp(x, y) {
  const { width, height } = dockEl.value.getBoundingClientRect()
  const b = bounds()
  return {
    x: Math.min(Math.max(x, b.left), Math.max(b.left, b.right - width)),
    y: Math.min(Math.max(y, b.top), Math.max(b.top, b.bottom - height)),
  }
}

function onDragStart(e) {
  // La barra de progreso y la cola (con scroll) conservan su interacción propia
  if (e.button !== 0 || e.target.closest('input, .mm-queue')) return
  // En pantalla completa (desde la ventana flotante) no se arrastra: al salir vuelve a su sitio
  if (document.fullscreenElement) return
  const rect = dockEl.value.getBoundingClientRect()
  drag = { startX: e.clientX, startY: e.clientY, offsetX: e.clientX - rect.left, offsetY: e.clientY - rect.top }
  window.addEventListener('pointermove', onDragMove)
  window.addEventListener('pointerup', onDragEnd)
  window.addEventListener('pointercancel', onDragEnd)
}

function onDragMove(e) {
  if (!drag) return
  if (!dragging.value) {
    if (Math.hypot(e.clientX - drag.startX, e.clientY - drag.startY) < DRAG_THRESHOLD) return
    dragging.value = true
  }
  e.preventDefault()
  pos.value = clamp(e.clientX - drag.offsetX, e.clientY - drag.offsetY)
}

function onDragEnd() {
  window.removeEventListener('pointermove', onDragMove)
  window.removeEventListener('pointerup', onDragEnd)
  window.removeEventListener('pointercancel', onDragEnd)
  justDragged = dragging.value
  dragging.value = false
  drag = null
  // Si no llega el clic (soltó fuera del dock), no bloquear el siguiente
  setTimeout(() => (justDragged = false), 0)
}

// Un arrastre no debe activar el botón o enlace donde empezó
function onDockClick(e) {
  if (!justDragged) return
  e.preventDefault()
  e.stopPropagation()
  justDragged = false
}

// Mantenerlo dentro de los límites si cambia la ventana o el tamaño del dock
// (se abre la cola, aparece otro reproductor...)
function reclamp() {
  if (pos.value && dockEl.value) pos.value = clamp(pos.value.x, pos.value.y)
}

let resizeObserver
onMounted(() => {
  window.addEventListener('resize', reclamp)
  // En el Panel de Control el dock no está montado
  if (!dockEl.value) return
  resizeObserver = new ResizeObserver(reclamp)
  resizeObserver.observe(dockEl.value)
})

// El menú lateral cambia el ancho disponible: reajustar el dock cuando termina la transición
watch(
  () => [ui.sidebarCollapsed, ui.mobileSidebarOpen],
  async () => {
    await nextTick()
    setTimeout(reclamp, 340)
  },
)

onBeforeUnmount(() => {
  window.removeEventListener('resize', reclamp)
  resizeObserver?.disconnect()
  onDragEnd()
})
</script>

<style scoped>
.app-shell {
  --sidebar-offset: var(--sidebar-w);
  position: relative;
  display: flex;
  min-height: 100vh;
  width: 100%;
}

.app-shell.sidebar-collapsed {
  --sidebar-offset: var(--sidebar-w-collapsed);
}

.app-main {
  flex: 1;
  min-width: 0;
  min-height: 100vh;
  margin-left: var(--sidebar-offset);
  display: flex;
  flex-direction: column;
  transition: margin-left 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}

.app-main > .page {
  flex: 1;
}

@media (max-width: 1024px) {
  .app-shell,
  .app-shell.sidebar-collapsed {
    --sidebar-offset: 0px;
  }

  .app-main {
    margin-left: 0;
  }
}

/* Alineado con el borde izquierdo del contenido de .container (max-width + padding),
   no con el extremo de la ventana en pantallas anchas. Tiene en cuenta el menú lateral. */
.float-dock {
  position: fixed;
  left: calc(
    var(--sidebar-offset, 0px) +
      max(var(--container-pad), calc((100vw - var(--sidebar-offset, 0px) - var(--container-max)) / 2 + var(--container-pad)))
  );
  bottom: 1.25rem;
  z-index: 70; /* sobre el botón de perfil (66) y el asistente (64), bajo el header (120) */
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  pointer-events: none;
}

.float-dock > :deep(*) {
  pointer-events: auto;
  cursor: grab;
  /* Sin esto, en táctil el navegador haría scroll en vez de arrastrar */
  touch-action: none;
}

.float-dock :deep(:fullscreen) {
  cursor: auto;
}

.float-dock > :deep(* .mm-queue) {
  touch-action: pan-y;
}

.float-dock.dragging,
.float-dock.dragging > :deep(*) {
  cursor: grabbing;
  user-select: none;
}

@media (max-width: 1024px) {
  .float-dock {
    left: max(var(--container-pad), calc((100vw - var(--container-max)) / 2 + var(--container-pad)));
  }
}

@media (max-width: 640px) {
  .float-dock {
    bottom: 1rem;
  }
}
</style>
