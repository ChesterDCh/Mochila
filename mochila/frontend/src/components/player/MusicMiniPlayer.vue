<template>
  <!-- Popup del reproductor de música: sigue sonando al navegar. Un video musical
       se ve en la ventana del video; aquí quedan los controles de la cola. -->
  <div v-if="music.active" class="mm" :class="{ 'mm-open': queueOpen }">
    <ol v-if="queueOpen" class="mm-queue">
      <li v-for="(item, i) in music.queue" :key="`${item.song.id}-${i}`">
        <button type="button" :class="{ current: i === music.index }" @click="music.playAt(i)">
          <span class="mm-q-title">{{ item.song.title }}</span>
          <span class="mm-q-artist">{{ item.song.artist }}</span>
          <span v-if="isVideoTrack(item.song)" class="mm-q-video">video</span>
        </button>
      </li>
    </ol>

    <div class="mm-main">
      <router-link :to="albumRoute" class="mm-cover">
        <img v-if="cover" :src="cover" alt="" />
        <span v-else>♪</span>
      </router-link>

      <div class="mm-info">
        <span class="mm-title">{{ song.title }}</span>
        <span class="mm-subtitle">{{ music.error || subtitle }}</span>
      </div>

      <button type="button" class="mm-btn" title="Anterior" @click="music.previous()">
        <svg viewBox="0 0 24 24"><path :d="icons.prev" /></svg>
      </button>
      <button type="button" class="mm-btn mm-play" :title="music.isPlaying ? 'Pausa' : 'Reproducir'" @click="music.toggle()">
        <span v-if="music.loading" class="mm-spinner" />
        <svg v-else viewBox="0 0 24 24"><path :d="music.isPlaying ? icons.pause : icons.play" /></svg>
      </button>
      <button type="button" class="mm-btn" title="Siguiente" :disabled="!music.hasNext" @click="music.next()">
        <svg viewBox="0 0 24 24"><path :d="icons.next" /></svg>
      </button>
      <button
        type="button"
        class="mm-btn mm-small"
        :class="{ on: music.shuffle }"
        title="Aleatorio"
        @click="music.shuffle = !music.shuffle"
      >
        <svg viewBox="0 0 24 24"><path :d="icons.shuffle" /></svg>
      </button>
      <button type="button" class="mm-btn mm-small" :class="{ on: music.repeat }" title="Repetir lista" @click="music.repeat = !music.repeat">
        <svg viewBox="0 0 24 24"><path :d="icons.repeat" /></svg>
      </button>
      <button type="button" class="mm-btn mm-small" :class="{ on: queueOpen }" title="Cola" @click="queueOpen = !queueOpen">
        <svg viewBox="0 0 24 24"><path :d="icons.queue" /></svg>
      </button>
      <button type="button" class="mm-btn mm-small" title="Cerrar" @click="music.close()">
        <svg viewBox="0 0 24 24"><path :d="icons.close" /></svg>
      </button>
    </div>

    <div class="mm-bottom">
      <input
        class="mm-progress"
        type="range"
        min="0"
        :max="music.duration || 0"
        step="1"
        :value="music.position"
        :disabled="!music.duration"
        :style="{ '--played': playedPercent + '%' }"
        aria-label="Posición"
        @input="music.seek(Number($event.target.value))"
      />
      <!-- Volumen del <audio>, o el del video si la pista es un video musical -->
      <button
        type="button"
        class="mm-vol-btn"
        :title="music.volume ? 'Silenciar' : 'Activar sonido'"
        @click="toggleMute"
      >
        <svg viewBox="0 0 24 24"><path :d="volumeIcon" /></svg>
      </button>
      <input
        v-model.number="music.volume"
        class="mm-volume"
        type="range"
        min="0"
        max="1"
        step="0.01"
        :style="{ '--played': music.volume * 100 + '%' }"
        aria-label="Volumen"
      />
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useMusicStore, isVideoTrack } from '@/stores/music'
import { contentRoute, formatClock } from '@/utils/content'

const music = useMusicStore()
const queueOpen = ref(false)

const icons = {
  play: 'M8 5.14v13.72a1 1 0 0 0 1.52.85l10.6-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z',
  pause: 'M7 5h3.5v14H7zM13.5 5H17v14h-3.5z',
  next: 'M6 6.5v11l8.5-5.5L6 6.5zM16 6h2v12h-2z',
  prev: 'M18 6.5v11L9.5 12 18 6.5zM6 6h2v12H6z',
  shuffle:
    'M10.59 9.17 5.41 4 4 5.41l5.17 5.17 1.42-1.41zM14.5 4l2.04 2.04L4 18.59 5.41 20 17.96 7.46 20 9.5V4h-5.5zm.33 9.41-1.41 1.41 3.13 3.13L14.5 20H20v-5.5l-2.04 2.04-3.13-3.13z',
  repeat: 'M7 7h10v3l4-4-4-4v3H5v6h2V7zm10 10H7v-3l-4 4 4 4v-3h12v-6h-2v4z',
  queue: 'M3 6h12v2H3zm0 5h12v2H3zm0 5h8v2H3zm14-6v8.18A3 3 0 1 0 19 21V12h3v-2h-5z',
  volume:
    'M3 9v6h4l5 5V4L7 9H3zm13.5 3A4.5 4.5 0 0 0 14 7.97v8.05A4.5 4.5 0 0 0 16.5 12zM14 3.23v2.06a7 7 0 0 1 0 13.42v2.06a9 9 0 0 0 0-17.54z',
  volumeLow: 'M3 9v6h4l5 5V4L7 9H3zm13.5 3A4.5 4.5 0 0 0 14 7.97v8.05A4.5 4.5 0 0 0 16.5 12z',
  muted:
    'M16.5 12A4.5 4.5 0 0 0 14 7.97v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51A8.8 8.8 0 0 0 21 12a9 9 0 0 0-7-8.77v2.06A7 7 0 0 1 19 12zM4.27 3 3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06a9 9 0 0 0 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4 9.91 6.09 12 8.18V4z',
  close: 'M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z',
}

const song = computed(() => music.current?.song || {})
const album = computed(() => music.current?.album || {})
const cover = computed(() => album.value.poster_url || '')
const albumRoute = computed(() => (album.value.slug ? contentRoute(album.value) : { name: 'Music' }))
const playedPercent = computed(() => (music.duration ? (music.position / music.duration) * 100 : 0))

const volumeIcon = computed(() => {
  if (!music.volume) return icons.muted
  return music.volume < 0.5 ? icons.volumeLow : icons.volume
})

// Silenciar recuerda el volumen anterior para restaurarlo
let lastVolume = 0.8
function toggleMute() {
  if (music.volume) {
    lastVolume = music.volume
    music.volume = 0
  } else {
    music.volume = lastVolume || 0.8
  }
}

const subtitle = computed(() => {
  const parts = [song.value.artist]
  if (music.currentIsVideo) parts.push('Video musical')
  if (music.duration) parts.push(`${formatClock(music.position) || '0:00'} / ${formatClock(music.duration)}`)
  return parts.filter(Boolean).join(' · ')
})
</script>

<style scoped>
.mm {
  width: min(400px, calc(100vw - 2rem));
  padding: 0.5rem 0.5rem 0.4rem;
  border-radius: var(--radius-md);
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-card);
  animation: mm-in 0.2s ease-out;
}

@keyframes mm-in {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
}

.mm-main {
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.mm-cover {
  flex-shrink: 0;
  width: 40px;
  height: 40px;
  margin-right: 0.35rem;
  border-radius: var(--radius-sm);
  overflow: hidden;
  display: grid;
  place-items: center;
  background: var(--surface);
  color: var(--text-dim);
}

.mm-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.mm-info {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-width: 0;
}

.mm-title,
.mm-subtitle {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.mm-title {
  font-size: 0.9rem;
  font-weight: 700;
}

.mm-subtitle {
  font-size: 0.78rem;
  color: var(--text-dim);
}

.mm-btn {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--text);
}

.mm-btn svg {
  width: 20px;
  height: 20px;
  fill: currentColor;
}

.mm-btn:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.1);
}

.mm-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.mm-play {
  width: 36px;
  height: 36px;
  background: var(--accent);
  color: #fff;
}

.mm-play:hover:not(:disabled) {
  background: var(--accent);
  filter: brightness(1.1);
}

.mm-small {
  width: 26px;
  height: 26px;
  color: var(--text-dim);
}

.mm-small svg {
  width: 16px;
  height: 16px;
}

.mm-small.on {
  color: var(--accent);
}

.mm-bottom {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin: 0.45rem 0 0.1rem;
}

.mm-progress,
.mm-volume {
  display: block;
  flex: 1;
  min-width: 0;
  height: 4px;
  appearance: none;
  border-radius: 2px;
  background: linear-gradient(to right, var(--accent) var(--played), rgba(255, 255, 255, 0.15) var(--played));
  cursor: pointer;
}

.mm-volume {
  flex: 0 0 70px;
}

.mm-progress:disabled,
.mm-volume:disabled {
  cursor: default;
}

.mm-volume:disabled {
  opacity: 0.4;
}

.mm-vol-btn {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 22px;
  height: 22px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text-dim);
}

.mm-vol-btn svg {
  width: 16px;
  height: 16px;
  fill: currentColor;
}

.mm-vol-btn:hover:not(:disabled) {
  color: var(--text);
}

.mm-vol-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.mm-progress::-webkit-slider-thumb,
.mm-volume::-webkit-slider-thumb {
  appearance: none;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #fff;
}

.mm-progress::-moz-range-thumb,
.mm-volume::-moz-range-thumb {
  width: 10px;
  height: 10px;
  border: 0;
  border-radius: 50%;
  background: #fff;
}

.mm-queue {
  max-height: 220px;
  overflow-y: auto;
  margin: 0 0 0.5rem;
  padding: 0;
  list-style: none;
  border-bottom: 1px solid var(--border);
}

.mm-queue button {
  display: flex;
  align-items: baseline;
  gap: 0.5rem;
  width: 100%;
  padding: 0.4rem 0.5rem;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--text);
  text-align: left;
  font-size: 0.85rem;
}

.mm-queue button:hover {
  background: rgba(255, 255, 255, 0.06);
}

.mm-queue button.current {
  color: var(--accent);
  font-weight: 700;
}

.mm-q-title {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.mm-q-artist {
  color: var(--text-dim);
  font-size: 0.75rem;
  white-space: nowrap;
}

.mm-q-video {
  font-size: 0.65rem;
  padding: 0 0.3rem;
  border: 1px solid var(--border);
  border-radius: 4px;
  color: var(--text-dim);
}

.mm-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #fff;
  border-radius: 50%;
  animation: mm-spin 0.8s linear infinite;
}

@keyframes mm-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 640px) {
  .mm {
    width: min(340px, calc(100vw - 2rem));
  }

  .mm-small:not(.mm-btn:last-child) {
    display: none;
  }
}
</style>
