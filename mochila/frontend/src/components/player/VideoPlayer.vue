<template>
  <div
    ref="root"
    class="vp"
    :class="{ 'is-fullscreen': fullscreen, 'is-theater': theater, 'is-mini': compact, 'controls-hidden': !controlsVisible, 'is-paused': !playing }"
    tabindex="0"
    @mousemove="showControls"
    @mouseleave="hideControlsSoon(300)"
    @contextmenu="openContextMenu"
  >
    <video
      ref="video"
      :poster="poster"
      :src="isHls ? undefined : currentSource?.url"
      preload="metadata"
      playsinline
      @click="onVideoClick"
      @dblclick="toggleFullscreen"
      @play="onPlay"
      @pause="onPause"
      @ended="onEnded"
      @timeupdate="onTimeUpdate"
      @progress="updateBuffered"
      @loadedmetadata="onLoadedMetadata"
      @durationchange="duration = video.duration || 0"
      @waiting="waiting = true"
      @playing="waiting = false"
      @canplay="waiting = false"
      @volumechange="syncVolume"
      @error="onError"
    >
      <track
        v-for="t in textTracks"
        :key="t.id"
        kind="subtitles"
        :src="t.url"
        :srclang="t.language"
        :label="t.language"
      />
    </video>

    <div v-if="!sources.length || error" class="vp-message">
      <p>{{ error || unavailableMessage || 'Este video todavía no está disponible.' }}</p>
    </div>

    <div v-if="waiting && playing" class="vp-spinner" />

    <transition name="vp-flash">
      <div v-if="flashIcon" :key="flashKey" class="vp-flash">
        <svg viewBox="0 0 24 24"><path :d="flashIcon" /></svg>
      </div>
    </transition>

    <div v-show="!compact" class="vp-gradient" />

    <!-- Capas de quien lo usa (p. ej. sugerencias al final); dentro de .vp para verse en pantalla completa -->
    <slot />

    <div v-show="!compact" class="vp-controls" @click.stop>
      <div
        ref="bar"
        class="vp-progress"
        :class="{ scrubbing }"
        @pointerdown="startScrub"
        @pointermove="onBarHover"
        @pointerleave="hoverPercent = null"
      >
        <div class="vp-progress-track">
          <div class="vp-progress-buffered" :style="{ width: bufferedPercent + '%' }" />
          <div v-if="hoverPercent !== null" class="vp-progress-hover" :style="{ width: hoverPercent + '%' }" />
          <div class="vp-progress-played" :style="{ width: playedPercent + '%' }" />
        </div>
        <div class="vp-scrubber" :style="{ left: playedPercent + '%' }" />
        <div v-if="hoverPercent !== null && duration" class="vp-tooltip" :style="{ left: tooltipLeft }">
          {{ formatTime((hoverPercent / 100) * duration) }}
        </div>
      </div>

      <div class="vp-row">
        <div class="vp-left">
          <button type="button" class="vp-btn" :title="playing ? 'Pausa (k)' : 'Reproducir (k)'" @click="togglePlay">
            <svg viewBox="0 0 24 24"><path :d="playing ? icons.pause : icons.play" /></svg>
          </button>
          <button v-if="hasNext" type="button" class="vp-btn" title="Siguiente (Shift+N)" @click="$emit('next')">
            <svg viewBox="0 0 24 24"><path :d="icons.next" /></svg>
          </button>

          <div class="vp-volume">
            <button type="button" class="vp-btn" :title="muted ? 'Activar sonido (m)' : 'Silenciar (m)'" @click="toggleMute">
              <svg viewBox="0 0 24 24"><path :d="volumeIcon" /></svg>
            </button>
            <input
              class="vp-volume-slider"
              type="range"
              min="0"
              max="1"
              step="0.05"
              :value="muted ? 0 : volume"
              :style="{ '--fill': (muted ? 0 : volume) * 100 + '%' }"
              aria-label="Volumen"
              @input="setVolume(Number($event.target.value))"
            />
          </div>

          <span class="vp-time">{{ formatTime(currentTime) }} / {{ formatTime(duration) }}</span>
        </div>

        <div class="vp-right">
          <button
            v-if="textTracks.length"
            type="button"
            class="vp-btn vp-cc"
            :class="{ active: activeTrack !== null }"
            title="Subtítulos (c)"
            @click="toggleCaptions"
          >
            <svg viewBox="0 0 24 24"><path :d="icons.cc" /></svg>
          </button>

          <div class="vp-settings-wrap">
            <button
              type="button"
              class="vp-btn vp-gear"
              :class="{ open: settingsOpen }"
              title="Configuración"
              @click="toggleSettings"
            >
              <svg viewBox="0 0 24 24"><path :d="icons.gear" /></svg>
            </button>

            <div v-if="settingsOpen" class="vp-menu">
              <template v-if="menu === 'main'">
                <button type="button" class="vp-menu-item" @click="menu = 'speed'">
                  <span>Velocidad</span><span class="vp-menu-value">{{ rate === 1 ? 'Normal' : rate + 'x' }} ›</span>
                </button>
                <button v-if="qualityOptions.length > 1" type="button" class="vp-menu-item" @click="menu = 'quality'">
                  <span>Calidad</span><span class="vp-menu-value">{{ qualityLabel }} ›</span>
                </button>
                <button v-if="textTracks.length" type="button" class="vp-menu-item" @click="menu = 'subtitles'">
                  <span>Subtítulos</span>
                  <span class="vp-menu-value">{{ activeTrack === null ? 'Desactivados' : textTracks[activeTrack].language }} ›</span>
                </button>
              </template>

              <template v-else>
                <button type="button" class="vp-menu-item vp-menu-back" @click="menu = 'main'">‹ {{ menuTitles[menu] }}</button>
                <template v-if="menu === 'speed'">
                  <button
                    v-for="r in rates"
                    :key="r"
                    type="button"
                    class="vp-menu-item"
                    :class="{ selected: r === rate }"
                    @click="setRate(r)"
                  >
                    {{ r === 1 ? 'Normal' : r }}
                  </button>
                </template>
                <template v-else-if="menu === 'quality'">
                  <button
                    v-for="o in qualityOptions"
                    :key="o.key"
                    type="button"
                    class="vp-menu-item"
                    :class="{ selected: o.selected }"
                    @click="o.select"
                  >
                    {{ o.label }}
                  </button>
                </template>
                <template v-else-if="menu === 'subtitles'">
                  <button
                    type="button"
                    class="vp-menu-item"
                    :class="{ selected: activeTrack === null }"
                    @click="setTrack(null)"
                  >
                    Desactivados
                  </button>
                  <button
                    v-for="(t, i) in textTracks"
                    :key="t.id"
                    type="button"
                    class="vp-menu-item"
                    :class="{ selected: activeTrack === i }"
                    @click="setTrack(i)"
                  >
                    {{ t.language }}
                  </button>
                </template>
              </template>
            </div>
          </div>

          <button
            v-if="!fullscreen"
            type="button"
            class="vp-btn vp-theater-btn"
            :title="theater ? 'Vista predeterminada (t)' : 'Modo cine (t)'"
            @click="$emit('update:theater', !theater)"
          >
            <svg viewBox="0 0 24 24"><path :d="theater ? icons.theaterOff : icons.theaterOn" /></svg>
          </button>
          <button
            type="button"
            class="vp-btn"
            :title="fullscreen ? 'Salir de pantalla completa (f)' : 'Pantalla completa (f)'"
            @click="toggleFullscreen"
          >
            <svg viewBox="0 0 24 24"><path :d="fullscreen ? icons.fullscreenOff : icons.fullscreenOn" /></svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Menú del clic derecho (como el de YouTube) -->
    <div
      v-if="contextMenu"
      ref="ctxMenu"
      class="vp-menu vp-ctx"
      :style="{ left: contextMenu.x + 'px', top: contextMenu.y + 'px' }"
      role="menu"
      @click.stop
      @contextmenu.stop.prevent
    >
      <button type="button" class="vp-ctx-item" role="menuitemcheckbox" :aria-checked="loop" @click="toggleLoop">
        <svg viewBox="0 0 24 24"><path :d="icons.loop" /></svg>
        <span>Bucle</span>
        <svg v-if="loop" class="vp-ctx-check" viewBox="0 0 24 24"><path :d="icons.check" /></svg>
      </button>
      <button type="button" class="vp-ctx-item" role="menuitem" @click="runContextAction(() => emit('miniplayer'))">
        <svg viewBox="0 0 24 24"><path :d="icons.miniplayer" /></svg>
        <span>Minirreproductor</span>
      </button>
      <template v-if="shareUrl">
        <button type="button" class="vp-ctx-item" role="menuitem" @click="copy(shareUrl, 'URL del video copiada')">
          <svg viewBox="0 0 24 24"><path :d="icons.link" /></svg>
          <span>Copiar URL del video</span>
        </button>
        <button type="button" class="vp-ctx-item" role="menuitem" @click="copy(urlAtCurrentTime(), 'URL del video copiada')">
          <svg viewBox="0 0 24 24"><path :d="icons.link" /></svg>
          <span>Copiar URL del video en el tiempo actual</span>
        </button>
        <button type="button" class="vp-ctx-item" role="menuitem" @click="copy(embedCode(), 'Código de inserción copiado')">
          <svg viewBox="0 0 24 24"><path :d="icons.code" /></svg>
          <span>Copiar código de inserción</span>
        </button>
      </template>
    </div>

    <transition name="vp-fade">
      <div v-if="toast" class="vp-toast">{{ toast }}</div>
    </transition>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted, onBeforeUnmount } from 'vue'

const props = defineProps({
  // [{ url, quality, type? }] — la primera es la que se carga por defecto.
  // type: 'hls' = playlist adaptativa (calidad automática según la conexión);
  // las fuentes MP4 que la siguen se usan de respaldo si HLS falla.
  sources: { type: Array, default: () => [] },
  // Motivo que se muestra si no hay fuentes (p. ej. el video aún se está convirtiendo)
  unavailableMessage: { type: String, default: '' },
  // [{ id, language, url, is_default }] — solo pistas WebVTT (lo único que entiende <track>)
  subtitles: { type: Array, default: () => [] },
  poster: { type: String, default: '' },
  autoplay: { type: Boolean, default: false },
  theater: { type: Boolean, default: false },
  hasNext: { type: Boolean, default: false },
  // Segundo desde el que continuar (progreso guardado). Puede llegar después de montar.
  startTime: { type: Number, default: 0 },
  // Ventana flotante: sin controles propios (los pone quien la contiene) ni atajos de teclado
  mini: { type: Boolean, default: false },
  // Hay un anuncio encima: los atajos de teclado no deben tocar el video
  locked: { type: Boolean, default: false },
  // URL pública de este video (para "Copiar URL" en el menú del clic derecho)
  shareUrl: { type: String, default: '' },
  title: { type: String, default: '' },
})

const emit = defineEmits(['play', 'pause', 'ended', 'timeupdate', 'volumechange', 'next', 'update:theater', 'miniplayer'])

const icons = {
  play: 'M8 5.14v13.72a1 1 0 0 0 1.52.85l10.6-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z',
  pause: 'M7 5h3.5v14H7zM13.5 5H17v14h-3.5z',
  next: 'M6 6.5v11l8.5-5.5L6 6.5zM16 6h2v12h-2z',
  volumeHigh: 'M4 9v6h4l5 5V4L8 9H4zm12.5 3A4.5 4.5 0 0 0 14 7.97v8.05A4.47 4.47 0 0 0 16.5 12zM14 3.23v2.06a7 7 0 0 1 0 13.42v2.06A9 9 0 0 0 14 3.23z',
  volumeLow: 'M4 9v6h4l5 5V4L8 9H4zm12.5 3A4.5 4.5 0 0 0 14 7.97v8.05A4.47 4.47 0 0 0 16.5 12z',
  volumeMuted: 'M16.5 12A4.5 4.5 0 0 0 14 7.97v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51A8.8 8.8 0 0 0 21 12a9 9 0 0 0-7-8.77v2.06A7 7 0 0 1 19 12zM4.27 3 3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06a9 9 0 0 0 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4 9.91 6.09 12 8.18V4z',
  cc: 'M19 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm-8 7H9.5v-.5h-2v3h2V13H11v1a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1v-4a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v1zm7 0h-1.5v-.5h-2v3h2V13H18v1a1 1 0 0 1-1 1h-3a1 1 0 0 1-1-1v-4a1 1 0 0 1 1-1h3a1 1 0 0 1 1 1v1z',
  gear: 'M19.43 12.98c.04-.32.07-.64.07-.98s-.03-.66-.07-.98l2.11-1.65a.5.5 0 0 0 .12-.64l-2-3.46a.5.5 0 0 0-.61-.22l-2.49 1a7.3 7.3 0 0 0-1.69-.98l-.38-2.65A.49.49 0 0 0 14 2h-4a.49.49 0 0 0-.49.42l-.38 2.65c-.61.25-1.17.59-1.69.98l-2.49-1a.5.5 0 0 0-.61.22l-2 3.46a.49.49 0 0 0 .12.64l2.11 1.65c-.04.32-.07.65-.07.98s.03.66.07.98l-2.11 1.65a.5.5 0 0 0-.12.64l2 3.46a.5.5 0 0 0 .61.22l2.49-1c.52.4 1.08.73 1.69.98l.38 2.65c.03.24.24.42.49.42h4c.25 0 .46-.18.49-.42l.38-2.65c.61-.25 1.17-.59 1.69-.98l2.49 1a.5.5 0 0 0 .61-.22l2-3.46a.5.5 0 0 0-.12-.64l-2.11-1.65zM12 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7z',
  theaterOn: 'M19 6H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2zm0 10H5V8h14v8z',
  theaterOff: 'M19 7H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zm0 8H5V9h14v6z',
  fullscreenOn: 'M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z',
  fullscreenOff: 'M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z',
  loop: 'M7 7h10v3l4-4-4-4v3H5v6h2V7zm10 10H7v-3l-4 4 4 4v-3h12v-6h-2v4z',
  miniplayer: 'M19 11h-8v6h8v-6zm4 8V4.98C23 3.88 22.1 3 21 3H3c-1.1 0-2 .88-2 1.98V19c0 1.1.9 2 2 2h18c1.1 0 2-.9 2-2zm-2 .02H3V4.97h18v14.05z',
  link: 'M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7a5 5 0 0 0 0 10h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4a5 5 0 0 0 0-10z',
  code: 'M9.4 16.6 4.8 12l4.6-4.6L8 6l-6 6 6 6 1.4-1.4zm5.2 0 4.6-4.6-4.6-4.6L16 6l6 6-6 6-1.4-1.4z',
  check: 'M9 16.17 4.83 12l-1.42 1.42L9 19 21 7l-1.41-1.41z',
}

const rates = [0.25, 0.5, 0.75, 1, 1.25, 1.5, 1.75, 2]
const menuTitles = { speed: 'Velocidad', quality: 'Calidad', subtitles: 'Subtítulos' }
const VOLUME_KEY = 'mochila_player_volume'
const QUALITY_KEY = 'mochila_player_quality' // altura elegida a mano en HLS, o ausente = Auto

const root = ref(null)
const video = ref(null)
const bar = ref(null)
const ctxMenu = ref(null)

const playing = ref(false)
const waiting = ref(false)
const currentTime = ref(0)
const duration = ref(0)
const bufferedEnd = ref(0)
const volume = ref(1)
const muted = ref(false)
const rate = ref(1)
const fullscreen = ref(false)
// Ventana flotante sin pantalla completa: los controles los pone quien la contiene.
// En pantalla completa (desde la ventana flotante) se usan los controles completos.
const compact = computed(() => props.mini && !fullscreen.value)
const scrubbing = ref(false)
const hoverPercent = ref(null)
const controlsVisible = ref(true)
const settingsOpen = ref(false)
const menu = ref('main')
const sourceIndex = ref(0)
const activeTrack = ref(null)
const error = ref('')
const flashIcon = ref('')
const flashKey = ref(0)
const loop = ref(false)
const contextMenu = ref(null) // { x, y } relativos al reproductor, o null si está cerrado
const toast = ref('')

let hideTimer = null
let flashTimer = null
let toastTimer = null
let resumeAt = null // posición a recuperar tras cambiar de calidad
let startPending = props.startTime // posición guardada aún no aplicada
let hls = null // instancia de hls.js (solo con fuentes HLS en navegadores con MSE)
let hlsReady = false
let playWhenReady = false
let wasPlayingBeforeScrub = false

const currentSource = computed(() => props.sources[sourceIndex.value] || null)
const isHls = computed(() => currentSource.value?.type === 'hls')

// ---- Calidad adaptativa (HLS) -------------------------------------------
// [{ index, height }] de mayor a menor, tal como vienen en master.m3u8
const hlsLevels = ref([])
// -1 = Auto (hls.js elige según el ancho de banda medido); si no, índice fijo
const hlsLevel = ref(-1)
// Altura que se está reproduciendo ahora (para mostrar "Auto (480p)")
const hlsActiveHeight = ref(null)

const qualityOptions = computed(() => {
  if (isHls.value) {
    if (!hlsLevels.value.length) return []
    return [
      { key: 'auto', label: 'Auto', selected: hlsLevel.value === -1, select: () => setHlsLevel(-1) },
      ...hlsLevels.value.map((l) => ({
        key: l.index,
        label: `${l.height}p`,
        selected: hlsLevel.value === l.index,
        select: () => setHlsLevel(l.index),
      })),
    ]
  }
  return props.sources
    .map((s, i) => ({ s, i }))
    .filter(({ s }) => s.type !== 'hls')
    .map(({ s, i }) => ({
      key: s.url,
      label: s.quality || `Opción ${i + 1}`,
      selected: i === sourceIndex.value,
      select: () => setSource(i),
    }))
})

const qualityLabel = computed(() => {
  if (!isHls.value) return currentSource.value?.quality
  if (hlsLevel.value !== -1) return `${hlsLevels.value.find((l) => l.index === hlsLevel.value)?.height}p`
  return hlsActiveHeight.value ? `Auto (${hlsActiveHeight.value}p)` : 'Auto'
})
const textTracks = computed(() => props.subtitles.filter((s) => s.url))
const playedPercent = computed(() => (duration.value ? (currentTime.value / duration.value) * 100 : 0))
const bufferedPercent = computed(() => (duration.value ? (bufferedEnd.value / duration.value) * 100 : 0))
const tooltipLeft = computed(() => `clamp(28px, ${hoverPercent.value}%, calc(100% - 28px))`)
const volumeIcon = computed(() => {
  if (muted.value || volume.value === 0) return icons.volumeMuted
  return volume.value < 0.5 ? icons.volumeLow : icons.volumeHigh
})

function formatTime(seconds) {
  if (!Number.isFinite(seconds) || seconds < 0) seconds = 0
  const s = Math.floor(seconds % 60)
  const m = Math.floor((seconds / 60) % 60)
  const h = Math.floor(seconds / 3600)
  const pad = (n) => String(n).padStart(2, '0')
  return h ? `${h}:${pad(m)}:${pad(s)}` : `${m}:${pad(s)}`
}

// ---- Reproducción -------------------------------------------------------

function play() {
  if (!currentSource.value) return
  if (isHls.value && !hlsReady) {
    // hls.js aún no cargó la playlist: se reproduce en cuanto esté lista
    playWhenReady = true
    return
  }
  video.value.play().catch(() => {
    // El navegador bloqueó el autoplay con sonido: el usuario tendrá que pulsar play
  })
}

function togglePlay() {
  if (!video.value) return
  if (video.value.paused) {
    play()
    flash(icons.play)
  } else {
    video.value.pause()
    flash(icons.pause)
  }
}

function onVideoClick() {
  if (contextMenu.value) {
    closeContextMenu()
    return
  }
  if (settingsOpen.value) {
    settingsOpen.value = false
    return
  }
  togglePlay()
}

function onPlay() {
  playing.value = true
  hideControlsSoon()
  emit('play')
}

function onPause() {
  playing.value = false
  showControls()
  emit('pause')
}

function onEnded() {
  playing.value = false
  showControls()
  emit('ended')
}

function onTimeUpdate() {
  // El <video> aún puede emitir un último evento mientras se desmonta
  const v = video.value
  if (!v) return
  if (!scrubbing.value) currentTime.value = v.currentTime
  emit('timeupdate', { currentTime: v.currentTime, duration: v.duration || 0 })
}

function onLoadedMetadata() {
  duration.value = video.value.duration || 0
  error.value = ''
  if (resumeAt !== null) {
    video.value.currentTime = resumeAt.time
    if (resumeAt.playing) play()
    resumeAt = null
  } else {
    applyStartTime()
  }
  video.value.playbackRate = rate.value
}

// Continúa donde se dejó, salvo si el video ya casi había terminado
function applyStartTime() {
  const v = video.value
  if (!startPending || !v || v.readyState < 1) return
  const t = startPending
  startPending = 0
  // Si el usuario ya avanzó por su cuenta, no se le mueve
  if (v.currentTime > 3) return
  if (v.duration && t >= v.duration * 0.95) return
  v.currentTime = t
  currentTime.value = t
}

function onError() {
  // Con hls.js los errores se gestionan (y recuperan) en onHlsError
  if (hls) return
  if (currentSource.value) error.value = 'No se pudo cargar el video.'
}

function updateBuffered() {
  const v = video.value
  if (!v || !v.buffered.length) return
  // El tramo cargado que contiene la posición actual (o el último)
  for (let i = 0; i < v.buffered.length; i++) {
    if (v.buffered.start(i) <= v.currentTime && v.currentTime <= v.buffered.end(i)) {
      bufferedEnd.value = v.buffered.end(i)
      return
    }
  }
  bufferedEnd.value = v.buffered.end(v.buffered.length - 1)
}

function seekTo(time) {
  if (!video.value || !duration.value) return
  const t = Math.min(duration.value, Math.max(0, time))
  video.value.currentTime = t
  currentTime.value = t
}

function seekBy(delta) {
  seekTo(video.value.currentTime + delta)
  showControls()
}

// ---- Barra de progreso --------------------------------------------------

function percentFromEvent(e) {
  const rect = bar.value.getBoundingClientRect()
  return Math.min(100, Math.max(0, ((e.clientX - rect.left) / rect.width) * 100))
}

function onBarHover(e) {
  hoverPercent.value = percentFromEvent(e)
  if (scrubbing.value) currentTime.value = (hoverPercent.value / 100) * duration.value
}

function startScrub(e) {
  if (!duration.value || e.button !== 0) return
  scrubbing.value = true
  wasPlayingBeforeScrub = !video.value.paused
  video.value.pause()
  bar.value.setPointerCapture(e.pointerId)
  currentTime.value = (percentFromEvent(e) / 100) * duration.value
  bar.value.addEventListener('pointerup', endScrub, { once: true })
}

function endScrub(e) {
  scrubbing.value = false
  seekTo((percentFromEvent(e) / 100) * duration.value)
  if (wasPlayingBeforeScrub) play()
}

// ---- Volumen ------------------------------------------------------------

function setVolume(v) {
  video.value.volume = v
  video.value.muted = v === 0
}

function toggleMute() {
  const v = video.value
  if (v.muted || v.volume === 0) {
    v.muted = false
    if (v.volume === 0) v.volume = 0.5
  } else {
    v.muted = true
  }
}

function syncVolume() {
  volume.value = video.value.volume
  muted.value = video.value.muted
  try {
    localStorage.setItem(VOLUME_KEY, JSON.stringify({ volume: volume.value, muted: muted.value }))
  } catch {
    // Sin almacenamiento disponible: el volumen simplemente no se recuerda
  }
}

function restoreVolume() {
  try {
    const saved = JSON.parse(localStorage.getItem(VOLUME_KEY))
    if (saved) {
      video.value.volume = Math.min(1, Math.max(0, Number(saved.volume) || 0))
      video.value.muted = Boolean(saved.muted)
    }
  } catch {
    // Ídem
  }
  volume.value = video.value.volume
  muted.value = video.value.muted
}

// Avisa del volumen (también el restaurado al montar) para que la ventana de música lo muestre
watch([volume, muted], () => emit('volumechange', { volume: volume.value, muted: muted.value }))

// ---- Ajustes ------------------------------------------------------------

function toggleSettings() {
  settingsOpen.value = !settingsOpen.value
  menu.value = 'main'
}

function setRate(r) {
  rate.value = r
  video.value.playbackRate = r
  settingsOpen.value = false
}

function setSource(i) {
  settingsOpen.value = false
  if (i === sourceIndex.value) return
  resumeAt = { time: video.value.currentTime, playing: !video.value.paused }
  sourceIndex.value = i
}

function setTrack(i) {
  activeTrack.value = i
  const tracks = video.value.textTracks
  for (let n = 0; n < tracks.length; n++) tracks[n].mode = n === i ? 'showing' : 'disabled'
  settingsOpen.value = false
}

function toggleCaptions() {
  setTrack(activeTrack.value === null ? 0 : null)
}

function readQualityPreference() {
  try {
    return Number(localStorage.getItem(QUALITY_KEY)) || null
  } catch {
    return null
  }
}

function setHlsLevel(index) {
  settingsOpen.value = false
  hlsLevel.value = index
  // Fija la calidad al instante (vacía el buffer), o vuelve al modo automático
  if (hls) hls.currentLevel = index
  try {
    const height = hlsLevels.value.find((l) => l.index === index)?.height
    if (height) localStorage.setItem(QUALITY_KEY, String(height))
    else localStorage.removeItem(QUALITY_KEY)
  } catch {
    // Sin almacenamiento disponible: la calidad simplemente no se recuerda
  }
}

function destroyHls() {
  if (hls) {
    hls.destroy()
    hls = null
  }
  hlsReady = false
  playWhenReady = false
  hlsLevels.value = []
  hlsLevel.value = -1
  hlsActiveHeight.value = null
}

function onHlsReady() {
  hlsReady = true
  if (playWhenReady) {
    playWhenReady = false
    play()
  }
}

// Si HLS no se puede reproducir, se pasa al primer MP4 de respaldo
function fallbackFromHls() {
  const next = props.sources.findIndex((s, i) => i > sourceIndex.value && s.type !== 'hls')
  const v = video.value
  const state = v ? { time: v.currentTime, playing: !v.paused || playWhenReady } : null
  destroyHls()
  if (next === -1) {
    error.value = 'No se pudo cargar el video.'
    return
  }
  resumeAt = state
  sourceIndex.value = next
}

async function setupHls() {
  destroyHls()
  const source = currentSource.value
  if (!source || source.type !== 'hls' || !video.value) return

  // hls.js se carga solo cuando hace falta (no pesa en el resto de la app). La
  // versión light basta: los subtítulos van por <track> y no hay DRM ni audios alternativos
  let Hls
  try {
    Hls = (await import('hls.js/light')).default
  } catch {
    fallbackFromHls()
    return
  }
  if (currentSource.value?.url !== source.url) return // cambió el video mientras se cargaba

  if (!Hls.isSupported()) {
    // Safari en iPhone antiguo: HLS nativo, que también adapta la calidad solo
    if (video.value.canPlayType('application/vnd.apple.mpegurl')) {
      video.value.src = source.url
      onHlsReady()
    } else {
      fallbackFromHls()
    }
    return
  }

  const instance = new Hls({
    // No pedir 1080p para un reproductor de 640px: ahorra datos en conexiones lentas
    capLevelToPlayerSize: true,
    // Estimación inicial conservadora (~500 kbps): arranca en baja y sube al medir
    abrEwmaDefaultEstimate: 500_000,
    startLevel: -1,
    maxBufferLength: 30,
  })
  hls = instance

  instance.on(Hls.Events.MANIFEST_PARSED, () => {
    hlsLevels.value = instance.levels
      .map((l, index) => ({ index, height: l.height }))
      .sort((a, b) => b.height - a.height)
    const preferred = readQualityPreference()
    const match = preferred && hlsLevels.value.find((l) => l.height === preferred)
    if (match) {
      hlsLevel.value = match.index
      instance.currentLevel = match.index
    }
    onHlsReady()
  })

  instance.on(Hls.Events.LEVEL_SWITCHED, (_, data) => {
    hlsActiveHeight.value = instance.levels[data.level]?.height || null
  })

  let mediaRecoveries = 0
  let networkRetries = 0
  // Cada fragmento cargado bien rehabilita los reintentos ante cortes de red
  instance.on(Hls.Events.FRAG_BUFFERED, () => (networkRetries = 0))

  instance.on(Hls.Events.ERROR, (_, data) => {
    if (!data.fatal) return // hls.js reintenta solo los errores no fatales
    if (data.type === Hls.ErrorTypes.MEDIA_ERROR && mediaRecoveries++ < 2) {
      instance.recoverMediaError()
    } else if (data.type === Hls.ErrorTypes.NETWORK_ERROR && hlsReady && networkRetries++ < 3) {
      // Corte de red a mitad del video: se reintenta desde donde iba
      instance.startLoad()
    } else {
      fallbackFromHls()
    }
  })

  instance.loadSource(source.url)
  instance.attachMedia(video.value)
}

// ---- Pantalla completa --------------------------------------------------

function toggleFullscreen() {
  if (document.fullscreenElement) {
    document.exitFullscreen()
  } else if (root.value.requestFullscreen) {
    root.value.requestFullscreen()
  } else if (video.value.webkitEnterFullscreen) {
    // iOS Safari solo permite pantalla completa sobre el <video>
    video.value.webkitEnterFullscreen()
  }
}

function onFullscreenChange() {
  fullscreen.value = document.fullscreenElement === root.value
}

// ---- Controles auto-ocultables -----------------------------------------

function showControls() {
  controlsVisible.value = true
  hideControlsSoon()
}

function hideControlsSoon(delay = 2500) {
  clearTimeout(hideTimer)
  hideTimer = setTimeout(() => {
    if (playing.value && !settingsOpen.value && !scrubbing.value) controlsVisible.value = false
  }, delay)
}

function flash(icon) {
  flashIcon.value = icon
  flashKey.value++
  clearTimeout(flashTimer)
  flashTimer = setTimeout(() => (flashIcon.value = ''), 500)
}

// ---- Menú del clic derecho ---------------------------------------------

async function openContextMenu(e) {
  // En la ventana flotante los controles son de quien la contiene: menú nativo
  if (compact.value) return
  e.preventDefault()
  settingsOpen.value = false
  const rect = root.value.getBoundingClientRect()
  contextMenu.value = { x: e.clientX - rect.left, y: e.clientY - rect.top }
  showControls()
  // Si no cabe donde se hizo clic, se abre hacia la izquierda / arriba
  await nextTick()
  const menuEl = ctxMenu.value
  if (!menuEl || !contextMenu.value) return
  const margin = 8
  const { x, y } = contextMenu.value
  contextMenu.value = {
    x: Math.max(margin, x + menuEl.offsetWidth > rect.width - margin ? x - menuEl.offsetWidth : x),
    y: Math.max(margin, y + menuEl.offsetHeight > rect.height - margin ? y - menuEl.offsetHeight : y),
  }
}

function closeContextMenu() {
  contextMenu.value = null
}

function runContextAction(action) {
  closeContextMenu()
  action()
}

function toggleLoop() {
  loop.value = !loop.value
  if (video.value) video.value.loop = loop.value
  closeContextMenu()
}

function urlAtCurrentTime() {
  const url = new URL(props.shareUrl)
  url.searchParams.set('t', String(Math.floor(video.value?.currentTime || 0)))
  return url.toString()
}

function embedCode() {
  const title = (props.title || 'Reproductor de video').replace(/"/g, '&quot;')
  return `<iframe width="560" height="315" src="${props.shareUrl}" title="${title}" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>`
}

async function copy(text, message) {
  closeContextMenu()
  try {
    await navigator.clipboard.writeText(text)
  } catch {
    // navigator.clipboard solo existe en HTTPS/localhost (no al entrar por la IP de la LAN)
    const area = document.createElement('textarea')
    area.value = text
    area.setAttribute('readonly', '')
    area.style.cssText = 'position:fixed;opacity:0'
    document.body.appendChild(area)
    area.select()
    const ok = document.execCommand('copy')
    area.remove()
    if (!ok) message = 'No se pudo copiar'
  }
  showToast(message)
}

function showToast(message) {
  toast.value = message
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = ''), 2000)
}

// ---- Atajos de teclado (los mismos que YouTube) -------------------------

function onKeydown(e) {
  if (compact.value || props.locked) return
  if (contextMenu.value && e.key === 'Escape') {
    closeContextMenu()
    return
  }
  const tag = e.target.tagName
  if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) && e.target.type !== 'range') return
  if (e.target.isContentEditable || e.ctrlKey || e.metaKey || e.altKey) return

  const key = e.key.toLowerCase()
  const handled = {
    ' ': togglePlay,
    k: togglePlay,
    f: toggleFullscreen,
    m: toggleMute,
    t: () => !fullscreen.value && emit('update:theater', !props.theater),
    c: () => textTracks.value.length && toggleCaptions(),
    arrowleft: () => seekBy(-5),
    arrowright: () => seekBy(5),
    j: () => seekBy(-10),
    l: () => seekBy(10),
    arrowup: () => setVolume(Math.min(1, video.value.volume + 0.05)),
    arrowdown: () => setVolume(Math.max(0, video.value.volume - 0.05)),
    home: () => seekTo(0),
    end: () => seekTo(duration.value),
  }
  if (e.shiftKey && key === 'n' && props.hasNext) {
    e.preventDefault()
    emit('next')
    return
  }
  if (/^[0-9]$/.test(key)) {
    seekTo((Number(key) / 10) * duration.value)
    return
  }
  const action = handled[key]
  if (!action) return
  // Espacio y flechas no deben hacer scroll de la página
  e.preventDefault()
  action()
  showControls()
}

function onDocumentClick(e) {
  if (settingsOpen.value && !e.target.closest('.vp-settings-wrap')) settingsOpen.value = false
  closeContextMenu()
}

// ---- Cambio de fuente ---------------------------------------------------

watch(
  () => props.sources,
  async (next, prev) => {
    const sameVideo = prev && next.length && prev.length && next[0].url === prev[0].url
    if (sameVideo) return
    sourceIndex.value = 0
    startPending = props.startTime
    currentTime.value = 0
    duration.value = 0
    bufferedEnd.value = 0
    error.value = ''
    activeTrack.value = null
    await nextTick()
    if (props.autoplay) play()
  },
)

watch(() => currentSource.value?.url, setupHls)

watch(
  () => props.mini,
  (mini) => {
    if (mini) {
      settingsOpen.value = false
      closeContextMenu()
    }
  },
)

watch(
  () => props.startTime,
  (t) => {
    startPending = t
    applyStartTime()
  },
)

watch(textTracks, async (tracks) => {
  await nextTick()
  const def = tracks.findIndex((t) => t.is_default)
  if (def !== -1) setTrack(def)
})

onMounted(() => {
  restoreVolume()
  setupHls()
  if (props.autoplay) play()
  window.addEventListener('keydown', onKeydown)
  document.addEventListener('fullscreenchange', onFullscreenChange)
  document.addEventListener('click', onDocumentClick)
  window.addEventListener('blur', closeContextMenu)
  window.addEventListener('resize', closeContextMenu)
})

onBeforeUnmount(() => {
  destroyHls()
  clearTimeout(hideTimer)
  clearTimeout(flashTimer)
  clearTimeout(toastTimer)
  window.removeEventListener('keydown', onKeydown)
  document.removeEventListener('fullscreenchange', onFullscreenChange)
  document.removeEventListener('click', onDocumentClick)
  window.removeEventListener('blur', closeContextMenu)
  window.removeEventListener('resize', closeContextMenu)
})

defineExpose({ play, pause: () => video.value?.pause(), seekTo, setVolume, toggleFullscreen })
</script>

<style scoped>
.vp {
  position: relative;
  width: 100%;
  aspect-ratio: 16 / 9;
  background: #000;
  overflow: hidden;
  outline: none;
  user-select: none;
  color: #fff;
}

.vp.is-theater {
  aspect-ratio: auto;
  height: min(56.25vw, calc(100vh - var(--header-height, 64px) - 120px));
  min-height: 240px;
}

.vp.is-fullscreen {
  aspect-ratio: auto;
  width: 100vw;
  height: 100vh;
}

.vp.controls-hidden {
  cursor: none;
}

video {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
  background: #000;
}

/* Subtítulos por encima de la barra de controles */
video::cue {
  background: rgba(8, 8, 8, 0.75);
  font-size: clamp(14px, 2.2vw, 28px);
}

.vp-message {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.6);
  font-weight: 600;
  text-align: center;
  padding: 1rem;
  pointer-events: none;
}

.vp-spinner {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 56px;
  height: 56px;
  margin: -28px 0 0 -28px;
  border: 4px solid rgba(255, 255, 255, 0.25);
  border-top-color: #fff;
  border-radius: 50%;
  animation: vp-spin 0.8s linear infinite;
  pointer-events: none;
}

@keyframes vp-spin {
  to {
    transform: rotate(360deg);
  }
}

.vp-flash {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 64px;
  height: 64px;
  margin: -32px 0 0 -32px;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: none;
}

.vp-flash svg {
  width: 32px;
  height: 32px;
  fill: #fff;
}

.vp-flash-enter-active,
.vp-flash-leave-active {
  transition: opacity 0.5s, transform 0.5s;
}

.vp-flash-leave-to {
  opacity: 0;
  transform: scale(1.6);
}

.vp-gradient {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 140px;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.75), transparent);
  pointer-events: none;
  transition: opacity 0.25s;
}

.vp-controls {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 0 12px 4px;
  transition: opacity 0.25s;
}

.controls-hidden .vp-controls,
.controls-hidden .vp-gradient {
  opacity: 0;
  pointer-events: none;
}

/* ---- Barra de progreso ---- */
.vp-progress {
  position: relative;
  height: 16px;
  display: flex;
  align-items: center;
  cursor: pointer;
  touch-action: none;
}

.vp-progress-track {
  position: relative;
  width: 100%;
  height: 3px;
  background: rgba(255, 255, 255, 0.2);
  transition: height 0.1s;
}

.vp-progress:hover .vp-progress-track,
.vp-progress.scrubbing .vp-progress-track {
  height: 5px;
}

.vp-progress-buffered,
.vp-progress-hover,
.vp-progress-played {
  position: absolute;
  top: 0;
  left: 0;
  height: 100%;
}

.vp-progress-buffered {
  background: rgba(255, 255, 255, 0.4);
}

.vp-progress-hover {
  background: rgba(255, 255, 255, 0.5);
}

.vp-progress-played {
  background: var(--accent, #f00);
}

.vp-scrubber {
  position: absolute;
  top: 50%;
  width: 13px;
  height: 13px;
  border-radius: 50%;
  background: var(--accent, #f00);
  transform: translate(-50%, -50%) scale(0);
  transition: transform 0.1s;
}

.vp-progress:hover .vp-scrubber,
.vp-progress.scrubbing .vp-scrubber {
  transform: translate(-50%, -50%) scale(1);
}

.vp-tooltip {
  position: absolute;
  bottom: 22px;
  transform: translateX(-50%);
  background: rgba(28, 28, 28, 0.9);
  padding: 3px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
  pointer-events: none;
}

/* ---- Fila de botones ---- */
.vp-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 44px;
}

.vp-left,
.vp-right {
  display: flex;
  align-items: center;
  height: 100%;
}

.vp-btn {
  width: 44px;
  height: 100%;
  background: none;
  border: none;
  padding: 0 8px;
  color: #fff;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0.9;
}

.vp-btn:hover {
  opacity: 1;
}

.vp-btn svg {
  width: 26px;
  height: 26px;
  fill: currentColor;
}

.vp-cc {
  position: relative;
}

.vp-cc.active::after {
  content: '';
  position: absolute;
  bottom: 8px;
  left: 12px;
  right: 12px;
  height: 2px;
  background: var(--accent, #f00);
  border-radius: 2px;
}

.vp-gear svg {
  transition: transform 0.2s;
}

.vp-gear.open svg {
  transform: rotate(30deg);
}

.vp-volume {
  display: flex;
  align-items: center;
  height: 100%;
}

.vp-volume-slider {
  width: 0;
  opacity: 0;
  transition: width 0.2s, opacity 0.2s, margin 0.2s;
  appearance: none;
  height: 3px;
  border-radius: 3px;
  background: linear-gradient(to right, #fff var(--fill), rgba(255, 255, 255, 0.3) var(--fill));
  cursor: pointer;
}

.vp-volume:hover .vp-volume-slider,
.vp-volume-slider:focus-visible {
  width: 64px;
  opacity: 1;
  margin-right: 10px;
}

.vp-volume-slider::-webkit-slider-thumb {
  appearance: none;
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: #fff;
}

.vp-volume-slider::-moz-range-thumb {
  width: 12px;
  height: 12px;
  border: none;
  border-radius: 50%;
  background: #fff;
}

.vp-time {
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  padding: 0 8px;
  white-space: nowrap;
  opacity: 0.95;
}

/* ---- Menú de ajustes ---- */
.vp-settings-wrap {
  position: relative;
  height: 100%;
}

.vp-menu {
  position: absolute;
  right: 0;
  bottom: 52px;
  min-width: 240px;
  max-height: 60vh;
  overflow-y: auto;
  background: rgba(28, 28, 28, 0.94);
  border-radius: 12px;
  padding: 8px 0;
  backdrop-filter: blur(6px);
}

.vp-menu-item {
  width: 100%;
  display: flex;
  justify-content: space-between;
  gap: 1.5rem;
  background: none;
  border: none;
  color: #fff;
  text-align: left;
  padding: 9px 16px;
  font-size: 14px;
  cursor: pointer;
}

.vp-menu-item:hover {
  background: rgba(255, 255, 255, 0.1);
}

.vp-menu-item.selected::before {
  content: '✓';
  margin-right: 0.6rem;
}

.vp-menu-item.selected {
  justify-content: flex-start;
}

.vp-menu-value {
  color: rgba(255, 255, 255, 0.7);
}

.vp-menu-back {
  font-weight: 700;
  border-bottom: 1px solid rgba(255, 255, 255, 0.15);
  margin-bottom: 4px;
}

/* ---- Menú del clic derecho ---- */
.vp-ctx {
  position: absolute;
  bottom: auto;
  right: auto;
  z-index: 5;
  min-width: 0;
  width: max-content;
  max-width: calc(100% - 16px);
  padding: 6px 0;
  /* Algo translúcido, como el de YouTube: se intuye el video detrás */
  background: rgba(28, 28, 28, 0.75);
  backdrop-filter: blur(8px);
}

.vp-ctx-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 14px;
  background: none;
  border: none;
  color: #fff;
  text-align: left;
  padding: 0 16px 0 14px;
  height: 40px;
  font-size: 14px;
  white-space: nowrap;
  cursor: pointer;
}

.vp-ctx-item:hover,
.vp-ctx-item:focus-visible {
  background: rgba(255, 255, 255, 0.1);
  outline: none;
}

.vp-ctx-item svg {
  flex: none;
  width: 24px;
  height: 24px;
  fill: currentColor;
}

.vp-ctx-item .vp-ctx-check {
  margin-left: auto;
  padding-left: 12px;
  width: 36px;
}

.vp-toast {
  position: absolute;
  top: 16px;
  left: 50%;
  transform: translateX(-50%);
  background: rgba(28, 28, 28, 0.9);
  padding: 8px 14px;
  border-radius: 6px;
  font-size: 14px;
  pointer-events: none;
  white-space: nowrap;
}

.vp-fade-enter-active,
.vp-fade-leave-active {
  transition: opacity 0.2s;
}

.vp-fade-enter-from,
.vp-fade-leave-to {
  opacity: 0;
}

@media (max-width: 560px) {
  .vp-btn {
    width: 38px;
    padding: 0 6px;
  }

  .vp-btn svg {
    width: 22px;
    height: 22px;
  }

  .vp-theater-btn {
    display: none;
  }

  .vp-time {
    font-size: 12px;
  }
}
</style>
