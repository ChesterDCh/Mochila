<template>
  <Transition name="loader">
    <div v-if="ui.loading" class="app-loader" role="status" aria-live="polite" aria-label="Cargando la aplicación">
      <div class="loader-content">
        <div class="loader-orbit" aria-hidden="true">
          <span class="orbit-ring ring-a" />
          <span class="orbit-ring ring-b" />
          <span class="orbit-dot dot-a" />
          <span class="orbit-dot dot-b" />
          <span class="loader-mascot">
            <img :src="mascot" alt="" width="64" height="64" />
          </span>
        </div>

        <p class="loader-brand">
          <span class="brand-word">mochila</span>
          <span class="brand-tag">…para la familia</span>
        </p>

        <div class="loader-track" aria-hidden="true">
          <span class="loader-fill" />
        </div>

        <p class="loader-text">{{ ui.loadingLabel }}</p>
      </div>
    </div>
  </Transition>
</template>

<script setup>
import { useUiStore } from '@/stores/ui'
import mascot from '@/assets/icons/mochila-offline.png'

const ui = useUiStore()
</script>

<style scoped>
.app-loader {
  position: fixed;
  inset: 0;
  z-index: 3000;
  display: grid;
  place-items: center;
  color: var(--text);
  background: radial-gradient(560px 400px at 50% 36%, rgba(139, 92, 246, 0.3), transparent 70%),
    radial-gradient(420px 320px at 62% 68%, rgba(236, 72, 153, 0.16), transparent 70%), var(--bg);
}

.loader-enter-active,
.loader-leave-active {
  transition: opacity 0.38s ease, visibility 0.38s ease;
}

.loader-enter-from,
.loader-leave-to {
  opacity: 0;
  visibility: hidden;
}

.loader-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1.1rem;
  padding: 2rem;
}

/* ---- Icono de la mochila con órbitas ---- */
.loader-orbit {
  position: relative;
  width: 164px;
  height: 164px;
  display: grid;
  place-items: center;
  margin-bottom: 0.4rem;
}

.orbit-ring {
  position: absolute;
  border-radius: 50%;
  border: 2px solid transparent;
}

.ring-a {
  inset: 0;
  border-top-color: #a78bfa;
  border-right-color: rgba(167, 139, 250, 0.35);
  animation: loader-spin 1.9s linear infinite;
}

.ring-b {
  inset: 15px;
  border-bottom-color: #f472b6;
  border-left-color: rgba(244, 114, 182, 0.3);
  animation: loader-spin 2.7s linear infinite reverse;
}

.orbit-dot {
  position: absolute;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  top: -4px;
  left: calc(50% - 4.5px);
  transform-origin: 4.5px 86px;
}

.dot-a {
  background: #c4b5fd;
  box-shadow: 0 0 12px rgba(167, 139, 250, 0.9);
  animation: loader-spin 1.9s linear infinite;
}

.dot-b {
  background: #f9a8d4;
  box-shadow: 0 0 12px rgba(244, 114, 182, 0.9);
  transform-origin: 4.5px 71px;
  animation: loader-spin 2.7s linear infinite reverse;
}

.loader-mascot {
  position: relative;
  width: 94px;
  height: 94px;
  display: grid;
  place-items: center;
  border-radius: 28px;
  background: linear-gradient(150deg, #2a1e5e 0%, #17122e 100%);
  border: 1px solid rgba(255, 255, 255, 0.14);
  box-shadow: 0 20px 44px rgba(109, 40, 217, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.2);
  animation: loader-bounce 1.6s ease-in-out infinite;
}

.loader-mascot img {
  width: 64px;
  height: 64px;
  object-fit: contain;
  filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.35));
}

/* ---- Texto de marca ---- */
.loader-brand {
  display: flex;
  flex-direction: column;
  align-items: center;
  line-height: 1.1;
  gap: 0.25rem;
}

.brand-word {
  font-size: 1.65rem;
  font-weight: 800;
  letter-spacing: -0.03em;
  color: var(--text);
}

.brand-tag {
  font-size: 0.95rem;
  font-weight: 700;
  font-style: italic;
  background: var(--gradient-brand);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

/* ---- Barra de progreso ---- */
.loader-track {
  position: relative;
  width: 176px;
  height: 4px;
  border-radius: 999px;
  background: var(--border);
  overflow: hidden;
}

.loader-fill {
  position: absolute;
  top: 0;
  left: 0;
  width: 45%;
  height: 100%;
  border-radius: inherit;
  background: var(--gradient-accent);
  animation: loader-slide 1.25s ease-in-out infinite;
}

.loader-text {
  font-size: 0.82rem;
  font-weight: 600;
  letter-spacing: 0.02em;
  color: var(--text-dim);
}

@keyframes loader-spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes loader-bounce {
  0%,
  100% {
    transform: translateY(0) scale(1);
  }
  50% {
    transform: translateY(-7px) scale(1.03);
  }
}

@keyframes loader-slide {
  0% {
    transform: translateX(-110%);
  }
  100% {
    transform: translateX(235%);
  }
}

@media (prefers-reduced-motion: reduce) {
  .orbit-ring,
  .orbit-dot,
  .loader-mascot,
  .loader-fill {
    animation: none;
  }

  .loader-fill {
    width: 100%;
    opacity: 0.7;
  }
}
</style>
