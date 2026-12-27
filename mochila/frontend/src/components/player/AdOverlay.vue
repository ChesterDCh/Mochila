<template>
  <!-- Corte publicitario (como en YouTube): tapa el video, que queda en pausa
       debajo, hasta que el anuncio termina o se salta. -->
  <div
    class="ad"
    :class="{ 'is-mini': mini, 'is-paused': paused || blocked, 'has-controls': hasControls }"
  >
    <video
      v-if="ad.media_type === 'video'"
      ref="video"
      class="ad-media"
      :src="ad.media_url"
      playsinline
      :muted="muted"
      @playing="onStarted"
      @play="paused = false"
      @pause="onPause"
      @timeupdate="onTimeUpdate"
      @ended="finish"
      @error="finish"
      @click="togglePause"
    />
    <img v-else class="ad-media ad-image" :src="ad.media_url" alt="" @load="onImageLoaded" @error="finish" />

    <!-- Play/pausa en el centro: aparece al pasar el ratón y queda fijo en pausa, como en YouTube -->
    <button
      v-if="ad.media_type === 'video'"
      type="button"
      class="ad-play"
      :title="paused || blocked ? 'Reproducir' : 'Pausar'"
      :aria-label="paused || blocked ? 'Reproducir' : 'Pausar'"
      @click="blocked ? startVideo(false) : togglePause()"
    >
      <svg viewBox="0 0 24 24"><path :d="paused || blocked ? icons.play : icons.pause" /></svg>
    </button>

    <div class="ad-top">
      <span class="ad-badge">Anuncio</span>
      <span v-if="remaining !== null" class="ad-remaining">{{ formatClock(remaining) }}</span>
      <button v-if="ad.media_type === 'video' && muted && !blocked" type="button" class="ad-btn" @click="unmute">
        <svg viewBox="0 0 24 24"><path :d="icons.muted" /></svg>
        <span v-if="!mini">Activar sonido</span>
      </button>
    </div>

    <div class="ad-bottom">
      <div v-if="!mini && (ad.title || ad.description || ad.target_url)" class="ad-card">
        <div class="ad-text">
          <p class="ad-title">{{ ad.title }}</p>
          <p v-if="description" class="ad-desc">{{ description }}</p>
          <p v-if="domain" class="ad-domain">{{ domain }}</p>
        </div>
        <button v-if="ad.target_url" type="button" class="ad-cta" @click="openLink">
          {{ ad.cta_label || 'Visitar sitio' }}
        </button>
      </div>

      <div v-if="skippable" class="ad-skip-wrap">
        <button v-if="canSkip" type="button" class="ad-skip" @click="finish">
          Saltar
          <svg viewBox="0 0 24 24"><path :d="icons.skip" /></svg>
        </button>
        <span v-else class="ad-skip is-waiting">Saltar en {{ skipIn }}</span>
      </div>
    </div>

    <!-- Barra de controles que aparece al pasar el ratón, como en YouTube -->
    <div v-if="hasControls" class="ad-controls">
      <button
        type="button"
        class="ad-control"
        :title="paused ? 'Reproducir' : 'Pausar'"
        :aria-label="paused ? 'Reproducir' : 'Pausar'"
        @click="togglePause"
      >
        <svg viewBox="0 0 24 24"><path :d="paused ? icons.play : icons.pause" /></svg>
      </button>
      <span class="ad-time">{{ formatClock(elapsed) || '0:00' }} / {{ formatClock(duration) || '0:00' }}</span>
    </div>

    <!-- Barra de progreso amarilla, como la de los anuncios de YouTube -->
    <div class="ad-progress" :class="{ 'is-image': ad.media_type !== 'video' }">
      <div class="ad-progress-fill" :style="{ width: `${progress}%` }" />
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Browser } from '@capacitor/browser'
import { adService } from '@/services/adService'
import { isNative } from '@/utils/platform'
import { formatClock } from '@/utils/content'

const props = defineProps({
  ad: { type: Object, required: true },
  mini: { type: Boolean, default: false },
})

const emit = defineEmits(['done'])

const DESCRIPTION_MAX = 150

const icons = {
  play: 'M8 5.14v13.72a1 1 0 0 0 1.52.85l10.6-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z',
  pause: 'M6 5h4v14H6zM14 5h4v14h-4z',
  skip: 'M6 6.5v11l8.5-5.5L6 6.5zM16 6h2v12h-2z',
  muted: 'M16.5 12A4.5 4.5 0 0 0 14 7.97v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51A8.8 8.8 0 0 0 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3 3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06a8.99 8.99 0 0 0 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4 9.91 6.09 12 8.18V4z',
}

const video = ref(null)
const elapsed = ref(0)
const duration = ref(0)
const muted = ref(false)
const blocked = ref(false) // el navegador no deja reproducir ni siquiera sin sonido
const paused = ref(false) // el visitante pausó el anuncio (o abrió su enlace)
let impressionSent = false
let finished = false
let imageTimer = null

// En la ventana flotante la barra no cabe: ahí queda solo el botón del centro
const hasControls = computed(() => props.ad.media_type === 'video' && !props.mini && !blocked.value)
const skipAfter = computed(() => props.ad.skip_after_seconds ?? 0)
const skippable = computed(() => skipAfter.value > 0)
const canSkip = computed(() => elapsed.value >= skipAfter.value)
const skipIn = computed(() => Math.max(Math.ceil(skipAfter.value - elapsed.value), 0))
const remaining = computed(() => {
  const total = props.ad.media_type === 'video' ? duration.value : props.ad.display_seconds
  return total ? Math.max(Math.ceil(total - elapsed.value), 0) : null
})
const progress = computed(() => {
  const total = props.ad.media_type === 'video' ? duration.value : props.ad.display_seconds
  return total ? Math.min((elapsed.value / total) * 100, 100) : 0
})
const description = computed(() => {
  const text = (props.ad.description || '').trim()
  return text.length > DESCRIPTION_MAX ? `${text.slice(0, DESCRIPTION_MAX).trimEnd()}…` : text
})
const domain = computed(() => {
  try {
    return props.ad.target_url ? new URL(props.ad.target_url).hostname.replace(/^www\./, '') : ''
  } catch {
    return ''
  }
})

function finish() {
  if (finished) return
  finished = true
  clearInterval(imageTimer)
  emit('done')
}

function onStarted() {
  blocked.value = false
  if (impressionSent) return
  impressionSent = true
  adService.trackImpression(props.ad.id).catch(() => {})
}

// Al terminar el video el navegador también emite "pause": no es una pausa del visitante
function onPause() {
  if (!video.value?.ended) paused.value = true
}

function onTimeUpdate() {
  elapsed.value = video.value.currentTime
  duration.value = video.value.duration || 0
}

// Los navegadores bloquean el autoplay con sonido sin interacción previa:
// se reintenta sin sonido y, si tampoco se puede, se muestra el botón de play.
async function startVideo(allowMuteFallback = true) {
  const el = video.value
  if (!el) return
  try {
    await el.play()
  } catch {
    if (!allowMuteFallback) return
    muted.value = true
    el.muted = true
    try {
      await el.play()
    } catch {
      blocked.value = true
    }
  }
}

function togglePause() {
  const el = video.value
  if (!el) return
  if (el.paused) el.play().catch(() => {})
  else el.pause()
}

function unmute() {
  muted.value = false
  if (video.value) video.value.muted = false
}

function onImageLoaded() {
  onStarted()
  imageTimer = setInterval(() => {
    elapsed.value += 1
    if (elapsed.value >= props.ad.display_seconds) finish()
  }, 1000)
}

async function openLink() {
  video.value?.pause()
  adService.trackClick(props.ad.id).catch(() => {})
  if (isNative) await Browser.open({ url: props.ad.target_url })
  else window.open(props.ad.target_url, '_blank', 'noopener')
}

onMounted(() => {
  if (props.ad.media_type === 'video') startVideo()
})

onBeforeUnmount(() => clearInterval(imageTimer))
</script>

<style scoped>
/* Por encima de los controles y menús del reproductor (z-index 5) */
.ad {
  position: absolute;
  inset: 0;
  z-index: 6;
  background: #000;
  overflow: hidden;
  color: #fff;
  user-select: none;
}

.ad-media {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
  cursor: pointer;
}

.ad-image {
  cursor: default;
}

.ad-play {
  position: absolute;
  inset: 50% auto auto 50%;
  transform: translate(-50%, -50%);
  width: 64px;
  height: 64px;
  border-radius: 50%;
  border: none;
  background: rgba(0, 0, 0, 0.6);
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.2s;
}

.ad:hover .ad-play,
.ad.is-paused .ad-play,
.ad-play:focus-visible {
  opacity: 1;
}

.ad.is-mini .ad-play {
  width: 44px;
  height: 44px;
}

.ad.is-mini .ad-play svg {
  width: 22px;
  height: 22px;
}

.ad-play svg {
  width: 32px;
  height: 32px;
  fill: #fff;
}

.ad-top {
  position: absolute;
  top: 0.75rem;
  left: 0.75rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8rem;
}

.ad-badge {
  padding: 0.15rem 0.45rem;
  border-radius: 3px;
  background: #f5c518;
  color: #111;
  font-weight: 700;
}

.ad-remaining {
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
}

.ad-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.25rem 0.55rem;
  border: none;
  border-radius: 3px;
  background: rgba(0, 0, 0, 0.6);
  color: #fff;
  font-size: 0.8rem;
  cursor: pointer;
}

.ad-btn svg {
  width: 16px;
  height: 16px;
  fill: currentColor;
}

.ad-bottom {
  position: absolute;
  left: 0.75rem;
  right: 0;
  bottom: 1rem;
  display: flex;
  align-items: flex-end;
  transition: bottom 0.2s;
  justify-content: space-between;
  gap: 0.75rem;
  pointer-events: none;
}

.ad-bottom > * {
  pointer-events: auto;
}

.ad-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  max-width: min(420px, 65%);
  padding: 0.6rem 0.75rem;
  border-radius: 6px;
  background: rgba(0, 0, 0, 0.7);
}

.ad-text {
  min-width: 0;
}

.ad-title,
.ad-desc,
.ad-domain {
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
}

.ad-title {
  font-weight: 600;
  font-size: 0.9rem;
  white-space: nowrap;
}

.ad-desc {
  font-size: 0.8rem;
  opacity: 0.85;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  line-clamp: 3;
  -webkit-box-orient: vertical;
}

.ad-progress {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 4px;
  background: rgba(255, 255, 255, 0.3);
  pointer-events: none;
}

.ad-progress-fill {
  height: 100%;
  background: #ffcc00;
  transition: width 0.25s linear;
}

/* La imagen avanza de segundo en segundo: se interpola para que no salte */
.ad-progress.is-image .ad-progress-fill {
  transition-duration: 1s;
}

.ad-controls {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 4px;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0 0.5rem;
  height: 2.75rem;
  background: linear-gradient(transparent, rgba(0, 0, 0, 0.6));
  opacity: 0;
  transition: opacity 0.2s;
  pointer-events: none;
}

.ad-control {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  padding: 0;
  border: none;
  background: transparent;
  cursor: pointer;
}

.ad-control svg {
  width: 26px;
  height: 26px;
  fill: #fff;
}

.ad-time {
  font-size: 0.8rem;
  font-variant-numeric: tabular-nums;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
}

/* Con el ratón encima (o en pausa) se muestra la barra y la tarjeta y el
   botón de saltar suben para no taparla */
.ad.has-controls:hover .ad-controls,
.ad.has-controls.is-paused .ad-controls {
  opacity: 1;
  pointer-events: auto;
}

.ad.has-controls:hover .ad-bottom,
.ad.has-controls.is-paused .ad-bottom {
  bottom: 3.25rem;
}

.ad-domain {
  font-size: 0.75rem;
  opacity: 0.65;
  white-space: nowrap;
}

.ad-cta {
  flex-shrink: 0;
  padding: 0.45rem 0.9rem;
  border: none;
  border-radius: 999px;
  background: #3ea6ff;
  color: #0f0f0f;
  font-weight: 600;
  font-size: 0.85rem;
  cursor: pointer;
}

.ad-skip-wrap {
  margin-left: auto;
}

.ad-skip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  min-width: 7.5rem;
  justify-content: center;
  padding: 0.6rem 1rem;
  border: 1px solid rgba(255, 255, 255, 0.35);
  border-right: none;
  background: rgba(0, 0, 0, 0.75);
  color: #fff;
  font-size: 0.95rem;
  cursor: pointer;
}

.ad-skip svg {
  width: 20px;
  height: 20px;
  fill: currentColor;
}

.ad-skip.is-waiting {
  cursor: default;
  font-size: 0.8rem;
  opacity: 0.9;
}

.ad.is-mini .ad-skip {
  min-width: 0;
  padding: 0.35rem 0.6rem;
  font-size: 0.8rem;
}

.ad.is-mini .ad-bottom {
  bottom: 0.5rem;
}

/* Arriba quedan los botones de abrir/cerrar de la ventana flotante */
.ad.is-mini .ad-top {
  top: auto;
  bottom: 0.7rem;
  left: 0.5rem;
}

@media (max-width: 600px) {
  .ad-card {
    max-width: 60%;
  }

  .ad-desc {
    display: none;
  }

  .ad-skip {
    min-width: 0;
    padding: 0.45rem 0.7rem;
  }
}
</style>
