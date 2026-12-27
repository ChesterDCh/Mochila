<!-- @author yoandev -->
<template>
  <!-- <dialog> modal nativo: foco atrapado, Escape y fondo inerte los pone el navegador -->
  <dialog
    ref="dialog"
    class="app-modal"
    :class="{ narrow }"
    closedby="any"
    tabindex="-1"
    :aria-label="label"
    @close="emit('close')"
    @pointerdown="pressedBackdrop = $event.target === dialog"
    @click="onClick"
  >
    <header class="modal-head">
      <button v-if="back" type="button" class="modal-btn modal-back" @click="emit('back')">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg>
        Volver
      </button>
      <button type="button" class="modal-btn modal-close" aria-label="Cerrar" @click="dialog.close()">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
      </button>
    </header>
    <div ref="body" class="modal-body">
      <slot />
    </div>
    <footer v-if="$slots.footer" class="modal-foot">
      <slot name="footer" />
    </footer>
  </dialog>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  // Nombre accesible del diálogo
  label: { type: String, required: true },
  // Muestra el botón "Volver" (hay un nivel anterior en el popup)
  back: { type: Boolean, default: false },
  // Para formularios cortos
  narrow: { type: Boolean, default: false },
})
const emit = defineEmits(['close', 'back'])

const dialog = ref(null)
const body = ref(null)
let pressedBackdrop = false

// Safari aún no soporta closedby: el clic en el fondo se cierra a mano
function onClick(event) {
  if ('closedBy' in HTMLDialogElement.prototype) return
  if (pressedBackdrop && event.target === dialog.value) dialog.value.close()
}

// Al cambiar de nivel el botón pulsado puede desaparecer: el foco se queda en el diálogo
watch(
  () => props.label,
  () => {
    if (!dialog.value.contains(document.activeElement)) dialog.value.focus()
  },
  { flush: 'post' },
)

onMounted(() => dialog.value.showModal())
// close() antes de salir del DOM devuelve el foco a quien abrió el popup
onBeforeUnmount(() => dialog.value.close())

defineExpose({
  scrollTop() {
    body.value.scrollTop = 0
  },
})
</script>

<style scoped>
.app-modal {
  margin: auto;
  padding: 0;
  width: min(880px, calc(100% - 2rem));
  max-width: none;
  max-height: min(88dvh, 920px);
  overflow: hidden;
  overscroll-behavior: contain;
  background: var(--bg-elevated);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-card);
  transition: opacity 0.2s ease, transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

@media (min-width: 641px) {
  .app-modal.narrow {
    width: min(480px, calc(100% - 2rem));
  }
}

/* display solo abierto: si no, taparía el estado cerrado del <dialog> */
.app-modal[open] {
  display: flex;
  flex-direction: column;
}

@starting-style {
  .app-modal[open] {
    opacity: 0;
    transform: translateY(14px);
  }
}

.app-modal::backdrop {
  background: rgba(0, 0, 0, 0.72);
  overflow: hidden;
  overscroll-behavior: contain;
}

.modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.5rem 0.7rem;
  border-bottom: 1px solid var(--border);
}

.modal-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  min-width: 40px;
  height: 40px;
  border: 0;
  border-radius: 999px;
  background: transparent;
  color: var(--text-dim);
  font-weight: 700;
  font-size: 0.88rem;
}

.modal-btn:hover {
  background: var(--surface-hover);
  color: var(--text);
}

.modal-btn svg {
  width: 20px;
  height: 20px;
  fill: none;
  stroke: currentColor;
  stroke-width: 2;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.modal-back {
  padding: 0 0.9rem 0 0.6rem;
}

.modal-close {
  margin-left: auto;
}

.modal-body {
  min-height: 0;
  flex: 1 1 auto;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 1.4rem;
  scrollbar-width: thin;
  scrollbar-color: var(--border) transparent;
}

.modal-foot {
  display: flex;
  justify-content: flex-end;
  padding: 0.5rem 1.4rem;
  border-top: 1px solid var(--border);
  font-size: 0.88rem;
  font-weight: 700;
}

.modal-foot :slotted(a) {
  display: inline-flex;
  align-items: center;
  min-height: 32px;
  color: var(--accent);
}

.modal-foot :slotted(a:hover) {
  text-decoration: underline;
  text-underline-offset: 3px;
}

/* En móvil, hoja pegada al borde inferior y a todo el ancho */
@media (max-width: 640px) {
  .app-modal {
    margin: auto 0 0;
    width: 100%;
    max-height: 92dvh;
    border-width: 1px 0 0;
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
    padding-bottom: env(safe-area-inset-bottom);
  }

  .modal-body {
    padding: 1rem;
  }

  .modal-foot {
    justify-content: center;
    padding: 0.3rem 1rem;
  }
}

@media (pointer: coarse), (max-width: 800px) {
  .modal-btn {
    min-width: 44px;
    height: 44px;
  }

  .modal-foot :slotted(a) {
    min-height: 44px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .app-modal {
    transition: none;
  }
}
</style>

<style>
/* La página no se desplaza detrás del popup */
html:has(.app-modal[open]) {
  overflow: hidden;
  scrollbar-gutter: stable;
}

.app-modal :focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}

.app-modal:focus {
  outline: none;
}
</style>
