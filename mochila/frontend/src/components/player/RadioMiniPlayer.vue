<template>
  <!-- Popup de la radio fuera de /radio. Mientras suena un video queda en pausa
       y solo se puede reanudar cuando no hay ningún video reproduciéndose. -->
  <div v-if="visible" class="rm" :class="{ 'rm-playing': radio.playing }">
    <button
      type="button"
      class="rm-btn rm-play"
      :disabled="!canPlay && !radio.playing"
      :title="playTitle"
      @click="radio.toggle()"
    >
      <span v-if="radio.loading" class="rm-spinner" />
      <svg v-else viewBox="0 0 24 24"><path :d="radio.playing ? icons.pause : icons.play" /></svg>
    </button>

    <router-link to="/radio" class="rm-info">
      <span class="rm-station">
        <span class="rm-dot" :class="{ on: radio.status.online }" />
        {{ radio.status.name || 'Radio Mochila' }}
      </span>
      <span class="rm-subtitle">{{ subtitle }}</span>
    </router-link>

    <button type="button" class="rm-btn rm-close" title="Cerrar radio" @click="radio.close()">
      <svg viewBox="0 0 24 24"><path :d="icons.close" /></svg>
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useRadioStore } from '@/stores/radio'

const route = useRoute()
const radio = useRadioStore()

const icons = {
  play: 'M8 5.14v13.72a1 1 0 0 0 1.52.85l10.6-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z',
  pause: 'M7 5h3.5v14H7zM13.5 5H17v14h-3.5z',
  close: 'M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z',
}

// En /radio ya están los controles completos
const visible = computed(() => radio.active && route.name !== 'Radio')
const canPlay = computed(() => radio.status.online && radio.supported && !radio.videoBusy)

const playTitle = computed(() => {
  if (radio.playing) return 'Pausar radio'
  if (radio.videoBusy) return 'Pausa el video para escuchar la radio'
  return 'Escuchar radio'
})

const subtitle = computed(() => {
  if (radio.error) return radio.error
  if (!radio.status.online) return 'Fuera del aire'
  if (radio.videoBusy && !radio.playing) return 'En pausa mientras ves un video'
  if (radio.loading) return 'Conectando…'
  const { title, artist } = radio.status
  if (title || artist) return [title, artist].filter(Boolean).join(' · ')
  return radio.playing ? 'En vivo' : 'En pausa'
})
</script>

<style scoped>
.rm {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  width: min(400px, calc(100vw - 2rem));
  padding: 0.5rem 0.4rem 0.5rem 0.6rem;
  border-radius: var(--radius-md);
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-card);
  animation: rm-in 0.2s ease-out;
}

@keyframes rm-in {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
}

.rm-btn {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--text);
}

.rm-btn svg {
  fill: currentColor;
}

.rm-play {
  width: 40px;
  height: 40px;
  background: var(--accent);
  color: #fff;
}

.rm-play svg {
  width: 22px;
  height: 22px;
}

.rm-play:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.rm-close {
  width: 32px;
  height: 32px;
  color: var(--text-dim);
}

.rm-close:hover {
  background: rgba(255, 255, 255, 0.1);
  color: var(--text);
}

.rm-close svg {
  width: 18px;
  height: 18px;
}

.rm-info {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-width: 0;
  color: var(--text);
  text-decoration: none;
}

.rm-station,
.rm-subtitle {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.rm-station {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.9rem;
  font-weight: 700;
}

.rm-subtitle {
  font-size: 0.8rem;
  color: var(--text-dim);
}

.rm-dot {
  flex-shrink: 0;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--text-faint);
}

.rm-dot.on {
  background: var(--danger);
}

.rm-playing .rm-dot.on {
  animation: rm-pulse 1.4s ease-in-out infinite;
}

@keyframes rm-pulse {
  50% {
    opacity: 0.3;
  }
}

.rm-spinner {
  width: 18px;
  height: 18px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #fff;
  border-radius: 50%;
  animation: rm-spin 0.8s linear infinite;
}

@keyframes rm-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 640px) {
  .rm {
    width: min(320px, calc(100vw - 2rem));
  }
}
</style>
