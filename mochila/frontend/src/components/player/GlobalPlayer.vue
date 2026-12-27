<template>
  <!-- Único reproductor de la app. En /ver se teletransporta al hueco de la página;
       en el resto queda como ventana flotante. Es siempre el mismo <video>, así que
       la reproducción no se corta al navegar. -->
  <Teleport v-if="player.content" :to="player.slotEl || 'body'" :disabled="!player.slotEl">
    <div class="gp" :class="{ 'gp-mini': mini, 'gp-paused': !player.playing }">
      <div class="gp-video">
        <VideoPlayer
          ref="vp"
          :key="player.content.song_id ? `song-${player.content.song_id}` : player.content.id"
          :sources="player.sources"
          :unavailable-message="player.unavailableMessage"
          :subtitles="player.subtitles"
          :poster="player.poster"
          :has-next="Boolean(player.nextEpisode)"
          :start-time="player.startTime"
          :theater="player.theater && !mini"
          :mini="mini"
          :locked="Boolean(player.ad)"
          :share-url="shareUrl"
          :title="player.content.title"
          autoplay
          @update:theater="player.theater = $event"
          @play="player.onPlay()"
          @pause="player.playing = false"
          @ended="player.onEnded()"
          @timeupdate="player.onTimeUpdate"
          @volumechange="player.onVolumeChange"
          @next="player.playEpisode(player.nextEpisode)"
          @miniplayer="toMiniplayer"
        >
          <!-- Corte publicitario: tapa el video, que queda en pausa debajo -->
          <AdOverlay v-if="player.ad" :ad="player.ad" :mini="mini" @done="player.finishAd()" />
          <EndSuggestions
            v-else-if="player.showSuggestions"
            :items="player.suggestions"
            @select="player.playSuggestion"
            @hide="player.hideSuggestions()"
          />
        </VideoPlayer>

        <template v-if="mini">
          <!-- Clic: pausa/reanuda; doble clic: pantalla completa (al salir vuelve aquí mismo) -->
          <div class="gp-overlay" :class="{ 'gp-overlay-ad': player.ad }" @click="togglePlay" @dblclick="toggleFullscreen">
            <button type="button" class="gp-btn gp-expand" title="Abrir reproductor" @click.stop="expand">
              <svg viewBox="0 0 24 24"><path :d="icons.expand" /></svg>
            </button>
            <button type="button" class="gp-btn gp-fullscreen" title="Pantalla completa" @click.stop="toggleFullscreen">
              <svg viewBox="0 0 24 24"><path :d="icons.fullscreen" /></svg>
            </button>
            <button type="button" class="gp-btn gp-close" title="Cerrar" @click.stop="player.close()">
              <svg viewBox="0 0 24 24"><path :d="icons.close" /></svg>
            </button>
            <div v-if="!player.ad" class="gp-center">
              <button
                type="button"
                class="gp-btn gp-play"
                :title="player.playing ? 'Pausa' : 'Reproducir'"
                @click.stop="togglePlay"
              >
                <svg viewBox="0 0 24 24"><path :d="player.playing ? icons.pause : icons.play" /></svg>
              </button>
              <button
                v-if="player.nextEpisode"
                type="button"
                class="gp-btn"
                title="Siguiente episodio"
                @click.stop="player.playEpisode(player.nextEpisode)"
              >
                <svg viewBox="0 0 24 24"><path :d="icons.next" /></svg>
              </button>
            </div>
          </div>
          <div v-if="!player.ad" class="gp-progress"><div :style="{ width: playedPercent + '%' }" /></div>
        </template>
      </div>

      <button v-if="mini" type="button" class="gp-info" @click="expand">
        <span class="gp-title">{{ player.content.title }}</span>
        <span v-if="player.currentEpisode" class="gp-subtitle">
          {{ player.currentEpisode.episode_number }}. {{ player.currentEpisode.title }}
        </span>
      </button>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import VideoPlayer from '@/components/player/VideoPlayer.vue'
import AdOverlay from '@/components/player/AdOverlay.vue'
import EndSuggestions from '@/components/player/EndSuggestions.vue'
import { usePlayerStore } from '@/stores/player'

const router = useRouter()
const player = usePlayerStore()
const vp = ref(null)

const icons = {
  play: 'M8 5.14v13.72a1 1 0 0 0 1.52.85l10.6-6.86a1 1 0 0 0 0-1.7L9.52 4.29A1 1 0 0 0 8 5.14z',
  pause: 'M7 5h3.5v14H7zM13.5 5H17v14h-3.5z',
  next: 'M6 6.5v11l8.5-5.5L6 6.5zM16 6h2v12h-2z',
  expand: 'M19 19H5V5h7V3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z',
  fullscreen: 'M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z',
  close: 'M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z',
}

const mini = computed(() => player.isMini)
// Sin el parámetro ?t: ese lo añade "Copiar URL del video en el tiempo actual"
const shareUrl = computed(() => (player.slug ? new URL(router.resolve(player.watchRoute).href, window.location.origin).href : ''))
const playedPercent = computed(() => (player.videoDuration ? (player.position / player.videoDuration) * 100 : 0))

// Empezó otra fuente de sonido (p. ej. una canción): el video se pausa
watch(
  () => player.pauseRequest,
  () => vp.value?.pause(),
)
// Reanudar desde fuera (la ventana de música con un video musical en pausa)
watch(
  () => player.playRequest,
  () => vp.value?.play(),
)
// Volumen y posición pedidos desde la ventana de música con un video musical
watch(
  () => player.volumeRequest,
  (req) => req && vp.value?.setVolume(req.value),
)
watch(
  () => player.seekRequest,
  (req) => req && vp.value?.seekTo(req.time),
)
// Corte publicitario: el video se pausa mientras dura y sigue donde estaba al terminar
watch(
  () => Boolean(player.ad),
  (onAd) => (onAd ? vp.value?.pause() : vp.value?.play()),
)

function toggleFullscreen() {
  vp.value?.toggleFullscreen()
}

function togglePlay() {
  if (player.playing) vp.value?.pause()
  else vp.value?.play()
}

// Como en YouTube: se vuelve a la página anterior y el video sigue en la ventana flotante
function toMiniplayer() {
  if (document.fullscreenElement) document.exitFullscreen()
  // Pantalla completa abierta desde la ventana flotante: solo se sale de ella
  if (mini.value) return
  if (window.history.state?.back) router.back()
  else router.push({ name: 'Home' })
}

function expand() {
  router.push(player.watchRoute)
}
</script>

<style scoped>
/* Durante el anuncio la capa no tapa sus botones (saltar, sonido): solo los propios */
.gp-overlay-ad {
  pointer-events: none;
  background: transparent;
}

.gp-overlay-ad .gp-btn {
  pointer-events: auto;
}

/* ---- Ventana flotante ---- */
/* La posiciona el contenedor .float-dock de App.vue, junto al popup de la radio */
.gp-mini {
  position: relative;
  width: min(400px, calc(100vw - 2rem));
  border-radius: var(--radius-md);
  overflow: hidden;
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-card);
  animation: gp-in 0.2s ease-out;
}

@keyframes gp-in {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
}

.gp-video {
  position: relative;
}

.gp-overlay {
  position: absolute;
  inset: 0;
  cursor: pointer;
  background: rgba(0, 0, 0, 0.45);
  opacity: 0;
  transition: opacity 0.15s;
}

.gp-mini:hover .gp-overlay,
.gp-paused .gp-overlay {
  opacity: 1;
}

/* En pantallas táctiles no hay hover: los controles quedan siempre visibles */
@media (hover: none) {
  .gp-overlay {
    opacity: 1;
  }
}

.gp-btn {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: #fff;
}

.gp-btn:hover {
  background: rgba(255, 255, 255, 0.15);
}

.gp-btn svg {
  width: 22px;
  height: 22px;
  fill: currentColor;
}

.gp-expand,
.gp-fullscreen,
.gp-close {
  position: absolute;
  top: 6px;
}

.gp-expand {
  left: 6px;
}

.gp-close {
  right: 6px;
}

.gp-fullscreen {
  right: 46px;
}

.gp-center {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1rem;
  pointer-events: none;
}

.gp-center .gp-btn {
  pointer-events: auto;
}

.gp-play {
  width: 52px;
  height: 52px;
}

.gp-play svg {
  width: 32px;
  height: 32px;
}

.gp-progress {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 3px;
  background: rgba(255, 255, 255, 0.25);
  pointer-events: none;
}

.gp-progress div {
  height: 100%;
  background: var(--accent);
}

.gp-info {
  display: flex;
  flex-direction: column;
  width: 100%;
  padding: 0.6rem 0.8rem;
  border: 0;
  background: transparent;
  color: var(--text);
  text-align: left;
}

.gp-title,
.gp-subtitle {
  width: 100%;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.gp-title {
  font-size: 0.9rem;
  font-weight: 700;
}

.gp-subtitle {
  font-size: 0.8rem;
  color: var(--text-dim);
}

@media (max-width: 640px) {
  .gp-mini {
    width: min(320px, calc(100vw - 2rem));
  }
}
</style>
