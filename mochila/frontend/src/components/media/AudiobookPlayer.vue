<template>
  <div class="abk" :class="{ playing: isPlaying }">
    <!-- Portada -->
    <div class="abk-cover">
      <img v-if="book.cover" :src="book.cover" :alt="book.title" />
      <template v-else>
        <GlyphIcon name="book" :size="26" />
        <span>{{ initials }}</span>
      </template>
    </div>

    <div class="abk-main">
      <div class="abk-head">
        <div class="abk-titles">
          <strong>{{ book.title }}</strong>
          <small>{{ book.author }} · {{ book.format }} · {{ formatSize(book.size) }}</small>
        </div>
        <span class="abk-badge">Audiolibro</span>
      </div>

      <!-- Barra de progreso -->
      <div class="abk-progress">
        <input
          v-model.number="position"
          type="range"
          min="0"
          :max="duration"
          step="1"
          :aria-label="`Progreso de ${book.title}`"
          @input="onSeek"
        />
        <div class="abk-times">
          <span>{{ clock(position) }}</span>
          <span>{{ clock(duration) }}</span>
        </div>
      </div>

      <!-- Controles -->
      <div class="abk-controls">
        <button type="button" class="abk-skip" title="Retroceder 15 segundos" @click="skip(-15)">−15 s</button>
        <button
          type="button"
          class="abk-play"
          :aria-label="isPlaying ? 'Pausar' : 'Reproducir'"
          @click="toggle"
        >
          <GlyphIcon :name="isPlaying ? 'pause' : 'play'" :size="20" />
        </button>
        <button type="button" class="abk-skip" title="Avanzar 15 segundos" @click="skip(15)">+15 s</button>

        <label class="abk-rate">
          Velocidad
          <select v-model.number="rate" aria-label="Velocidad de reproducción">
            <option :value="0.75">0.75×</option>
            <option :value="1">1×</option>
            <option :value="1.25">1.25×</option>
            <option :value="1.5">1.5×</option>
            <option :value="2">2×</option>
          </select>
        </label>
      </div>
    </div>

    <!-- Audio real (pista silenciosa en bucle: el archivo vive en el backend) -->
    <audio ref="audioEl" loop preload="none" @error="audioOk = false" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { formatFileSize as formatSize } from '@/utils/content'

const props = defineProps({
  book: { type: Object, required: true },
})

// Pista WAV silenciosa de 1 s generada en memoria: mantiene un <audio>
// real en reproducción (bucle) mientras corre el reloj del audiolibro.
let silentUrl = ''
function getSilentUrl() {
  if (silentUrl) return silentUrl
  const rate = 8000
  const data = new Uint8Array(44 + rate)
  const dv = new DataView(data.buffer)
  const str = (off, s) => {
    for (let i = 0; i < s.length; i++) dv.setUint8(off + i, s.charCodeAt(i))
  }
  str(0, 'RIFF')
  dv.setUint32(4, 36 + rate, true)
  str(8, 'WAVE')
  str(12, 'fmt ')
  dv.setUint32(16, 16, true)
  dv.setUint16(20, 1, true) // PCM
  dv.setUint16(22, 1, true) // mono
  dv.setUint32(24, rate, true)
  dv.setUint32(28, rate, true)
  dv.setUint16(32, 1, true)
  dv.setUint16(34, 8, true)
  str(36, 'data')
  dv.setUint32(40, rate, true)
  data.fill(128, 44) // silencio (8 bits sin signo)
  silentUrl = URL.createObjectURL(new Blob([data], { type: 'audio/wav' }))
  return silentUrl
}

const audioEl = ref(null)
const audioOk = ref(true)
const isPlaying = ref(false)
const position = ref(0)
const rate = ref(1)
let timer = null

const duration = computed(() => Math.max(60, Number(props.book.duration) || 1800))
const initials = computed(() =>
  String(props.book.author || '?')
    .split(/\s+/)
    .slice(0, 2)
    .map((w) => w[0])
    .join('')
    .toUpperCase(),
)

// Un solo audiolibro sonando a la vez
let activePause = null

function tick() {
  position.value = Math.min(duration.value, position.value + 0.5 * rate.value)
  if (position.value >= duration.value) pause()
}

function start() {
  if (position.value >= duration.value) position.value = 0
  if (activePause && activePause !== pause) activePause()
  activePause = pause
  isPlaying.value = true
  const audio = audioEl.value
  if (audio && audioOk.value) {
    audio.src = audio.src || getSilentUrl()
    audio.playbackRate = 1
    audio.play().catch(() => {
      audioOk.value = false
    })
  }
  if (!timer) timer = setInterval(tick, 500)
}

function pause() {
  isPlaying.value = false
  if (timer) {
    clearInterval(timer)
    timer = null
  }
  audioEl.value?.pause()
  if (activePause === pause) activePause = null
}

function toggle() {
  if (isPlaying.value) pause()
  else start()
}

function skip(seconds) {
  position.value = Math.min(duration.value, Math.max(0, position.value + seconds))
}

function onSeek() {
  // el input ya actualizó position; solo evita quedar en el final
  if (position.value >= duration.value) pause()
}

function clock(seconds) {
  const s = Math.max(0, Math.round(seconds))
  const h = Math.floor(s / 3600)
  const m = Math.floor((s % 3600) / 60)
  const pad = (n) => String(n).padStart(2, '0')
  return h > 0 ? `${h}:${pad(m)}:${pad(s % 60)}` : `${m}:${pad(s % 60)}`
}

// Cambio de audiolibro: se reinicia el reloj
watch(
  () => props.book.id,
  () => {
    pause()
    position.value = 0
  },
)

onBeforeUnmount(() => pause())
</script>

<style scoped>
.abk {
  display: flex;
  gap: 0.9rem;
  align-items: center;
  padding: 0.9rem 1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface);
  box-shadow: var(--shadow-soft);
}

.abk.playing {
  border-color: color-mix(in srgb, var(--accent) 55%, var(--border));
}

.abk-cover {
  flex-shrink: 0;
  width: 74px;
  height: 96px;
  border-radius: 8px;
  overflow: hidden;
  display: grid;
  place-items: center;
  gap: 0.2rem;
  background: linear-gradient(150deg, #7c3aed, #db2777);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 800;
  text-align: center;
}

.abk-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.abk-main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}

.abk-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.6rem;
}

.abk-titles {
  min-width: 0;
}

.abk-titles strong {
  display: block;
  font-size: 0.95rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.abk-titles small {
  color: var(--text-faint);
  font-size: 0.76rem;
}

.abk-badge {
  flex-shrink: 0;
  padding: 0.18rem 0.55rem;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.abk-progress input[type='range'] {
  width: 100%;
  accent-color: var(--accent);
}

.abk-times {
  display: flex;
  justify-content: space-between;
  font-size: 0.72rem;
  color: var(--text-faint);
  font-variant-numeric: tabular-nums;
}

.abk-controls {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-wrap: wrap;
}

.abk-skip {
  padding: 0.35rem 0.6rem;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--bg);
  color: var(--text-dim);
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
}

.abk-skip:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.abk-play {
  display: grid;
  place-items: center;
  width: 44px;
  height: 44px;
  border: 0;
  border-radius: 50%;
  background: var(--gradient-accent, linear-gradient(135deg, #8b5cf6, #ec4899));
  color: #fff;
  cursor: pointer;
  box-shadow: 0 6px 16px rgba(139, 92, 246, 0.4);
  transition: transform 0.15s ease;
}

.abk-play:hover {
  transform: scale(1.07);
}

.abk-rate {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--text-faint);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.abk-rate select {
  padding: 0.3rem 0.4rem;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--bg);
  color: var(--text);
  font-size: 0.8rem;
  font-weight: 700;
}

@media (max-width: 560px) {
  .abk {
    flex-wrap: wrap;
  }

  .abk-rate {
    margin-left: 0;
  }
}
</style>
