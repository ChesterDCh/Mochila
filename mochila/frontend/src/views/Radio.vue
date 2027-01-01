<template>
  <div class="radio-page container">
    <div class="page-header">
      <h1>Emisora</h1>
      <p>Radios en vivo. Sintoniza una estación y escucha.</p>
    </div>

    <div class="radio-layout">
      <!-- Radio antigua -->
      <section class="vintage" aria-label="Reproductor de radio">
        <div class="vintage-top">
          <div class="vintage-brand">
            <span class="vintage-brand-mark">MOCHILA</span>
            <span class="vintage-brand-sub">Radio en vivo</span>
          </div>
          <div class="vintage-live" :class="{ on: playing || loading }">
            <span class="dot" />
            {{ playing ? 'EN VIVO' : loading ? 'SINTONIZANDO' : 'EN PAUSA' }}
          </div>
        </div>

        <div class="vintage-body">
          <!-- Portada / dial -->
          <div class="vintage-cover">
            <img v-if="current.cover" :src="current.cover" :alt="current.name" class="vintage-cover-img" />
            <div v-else class="vintage-cover-fallback">
              <div class="dial">
                <div class="dial-ring">
                  <span class="dial-needle" :class="{ on: playing }"></span>
                </div>
                <span class="dial-freq">FM</span>
              </div>
            </div>
            <div class="vintage-cover-glass"></div>
          </div>

          <!-- Pantalla -->
          <div class="vintage-screen">
            <p class="vintage-label">Ahora suena</p>
            <h2 class="vintage-station">{{ current.name }}</h2>
            <p class="vintage-desc">{{ current.description }}</p>
            <p v-if="error" class="vintage-error">{{ error }}</p>
          </div>
        </div>

        <!-- Controles -->
        <div class="vintage-controls">
          <button type="button" class="vr-btn" title="Emisora anterior" aria-label="Emisora anterior" @click="prev">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>
            <span>Anterior</span>
          </button>

          <button type="button" class="vr-btn vr-btn-main" :title="playing ? 'Pausar' : 'Reproducir'" :aria-label="playing ? 'Pausar' : 'Reproducir'" @click="toggle">
            <svg v-if="!playing" viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
            <svg v-else viewBox="0 0 24 24" width="28" height="28" fill="currentColor"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
          </button>

          <button type="button" class="vr-btn" title="Siguiente emisora" aria-label="Siguiente emisora" @click="next">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="m6 18 8.5-6L6 6v12zM16 6v12h2V6h-2z"/></svg>
            <span>Siguiente</span>
          </button>

          <button type="button" class="vr-btn" :class="{ 'is-fav': isFavorite(current.id) }" :title="isFavorite(current.id) ? 'Quitar de favoritos' : 'Agregar a favoritos'" :aria-label="isFavorite(current.id) ? 'Quitar de favoritos' : 'Agregar a favoritos'" @click="toggleFavorite(current.id)">
            <svg viewBox="0 0 24 24" width="22" height="22" :fill="isFavorite(current.id) ? '#ef4444' : 'currentColor'"><path d="m12 21.35-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
            <span>Favorito</span>
          </button>
        </div>

        <div class="vintage-volume">
          <span>Volumen</span>
          <input v-model.number="volume" type="range" min="0" max="1" step="0.01" />
        </div>
      </section>

      <!-- Lista de reproducción -->
      <aside class="station-list" aria-label="Lista de emisoras">
        <div class="station-list-head">
          <h3>Emisoras</h3>
          <span class="station-count">{{ filteredStations.length }}</span>
        </div>
        <div class="station-search">
          <input
            v-model="stationQuery"
            type="search"
            class="station-search-input"
            placeholder="Buscar emisora…"
            aria-label="Buscar emisora"
          />
          <button type="button" class="station-search-btn" aria-label="Buscar">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
          </button>
        </div>
        <p class="station-source">Fuente: <a href="https://teveo.cu/live/audio" target="_blank" rel="noopener">teveo.cu/live/audio</a></p>
        <div
          v-for="(st, index) in filteredStations"
          :key="st.id"
          class="station-item"
          :class="{ active: current.id === st.id }"
          role="button"
          tabindex="0"
          @click="selectStationById(st.id, true)"
          @keydown.enter="selectStationById(st.id, true)"
        >
          <span class="station-num">{{ index + 1 }}</span>
          <span class="station-cover">
            <img v-if="st.cover" :src="st.cover" :alt="st.name" loading="lazy" />
            <span v-else class="station-cover-fallback">{{ st.name.slice(0, 1) }}</span>
          </span>
          <span class="station-body">
            <strong>{{ st.name }}</strong>
            <small>{{ st.description }}</small>
          </span>
          <span v-if="current.id === st.id && (playing || loading)" class="station-live"><span class="dot" />{{ loading ? '...' : 'EN VIVO' }}</span>
          <button
            type="button"
            class="station-fav"
            :class="{ on: isFavorite(st.id) }"
            :title="isFavorite(st.id) ? 'Quitar de favoritos' : 'Agregar a favoritos'"
            :aria-label="isFavorite(st.id) ? 'Quitar de favoritos' : 'Agregar a favoritos'"
            @click.stop="toggleFavorite(st.id)"
          >
            <svg viewBox="0 0 24 24" width="20" height="20" :fill="isFavorite(st.id) ? '#ef4444' : 'currentColor'">
              <path d="m12 21.35-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
            </svg>
          </button>
        </div>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { DEFAULT_STATION_ID, FALLBACK_STATIONS, compareStations, loadStations } from '@/services/radioStations'

const sortedFallback = [...FALLBACK_STATIONS].sort(compareStations)
const stations = ref(sortedFallback)
const startIndex = Math.max(0, sortedFallback.findIndex((s) => s.id === DEFAULT_STATION_ID))
const currentIndex = ref(startIndex)
const current = ref(sortedFallback[startIndex])
const playing = ref(false)
const loading = ref(false)
const volume = ref(0.85)
const error = ref('')
const stationQuery = ref('')
const favoriteIds = ref(loadFavorites())

const audio = new Audio()
audio.preload = 'none'

function loadFavorites() {
  try {
    const raw = JSON.parse(localStorage.getItem('mochila_radio_favs') || '[]')
    return Array.isArray(raw) ? raw : []
  } catch {
    return []
  }
}
function saveFavorites() {
  try { localStorage.setItem('mochila_radio_favs', JSON.stringify(favoriteIds.value)) } catch { /* */ }
}
function isFavorite(id) {
  return favoriteIds.value.includes(id)
}
function toggleFavorite(id) {
  favoriteIds.value = isFavorite(id) ? favoriteIds.value.filter((x) => x !== id) : [...favoriteIds.value, id]
  saveFavorites()
}

const filteredStations = computed(() => {
  const q = stationQuery.value.trim().toLowerCase()
  const list = q
    ? stations.value.filter((s) => s.name.toLowerCase().includes(q) || (s.description || '').toLowerCase().includes(q))
    : stations.value
  return [...list].sort((a, b) => {
    // La emisora por defecto (Radio Mochila) va primero; el resto:
    // favoritos primero, luego alfabético.
    const ad = a.id === DEFAULT_STATION_ID ? 0 : 1
    const bd = b.id === DEFAULT_STATION_ID ? 0 : 1
    if (ad !== bd) return ad - bd
    const af = isFavorite(a.id) ? 0 : 1
    const bf = isFavorite(b.id) ? 0 : 1
    if (af !== bf) return af - bf
    return a.name.localeCompare(b.name, 'es')
  })
})

function syncVolume() {
  audio.volume = volume.value
}
watch(volume, syncVolume)

function selectStation(index, autoplay = false) {
  const st = stations.value[index]
  if (!st) return
  currentIndex.value = index
  current.value = st
  error.value = ''
  if (autoplay) play()
}

function selectStationById(id, autoplay = false) {
  const idx = stations.value.findIndex((s) => s.id === id)
  if (idx >= 0) selectStation(idx, autoplay)
}

async function play() {
  error.value = ''
  loading.value = true
  audio.src = `${current.value.stream}${current.value.stream.includes('?') ? '&' : '?'}t=${Date.now()}`
  syncVolume()
  try {
    await audio.play()
  } catch {
    if (!audio.getAttribute('src')) return
    loading.value = false
    error.value = 'No se pudo conectar con esta emisora.'
  }
}

function stop() {
  audio.pause()
  playing.value = false
  loading.value = false
  audio.removeAttribute('src')
  audio.load()
}

function toggle() {
  if (playing.value || loading.value) stop()
  else play()
}



function prev() {
  const nextIndex = (currentIndex.value - 1 + stations.value.length) % stations.value.length
  selectStation(nextIndex, playing.value || loading.value)
}

function next() {
  const nextIndex = (currentIndex.value + 1) % stations.value.length
  selectStation(nextIndex, playing.value || loading.value)
}

audio.addEventListener('playing', () => {
  loading.value = false
  playing.value = true
})
audio.addEventListener('pause', () => {
  playing.value = false
})
audio.addEventListener('error', () => {
  if (!audio.getAttribute('src')) return
  loading.value = false
  playing.value = false
  error.value = 'No se pudo conectar con esta emisora.'
})

onMounted(async () => {
  const list = await loadStations()
  if (list.length) {
    stations.value = list
    // mantener Radio Mochila seleccionada
    const idx = list.findIndex((s) => s.id === current.value.id)
    currentIndex.value = idx >= 0 ? idx : 0
    current.value = list[currentIndex.value]
  }
})

onBeforeUnmount(() => {
  stop()
})
</script>

<style scoped>
.radio-page { padding-bottom: 3rem; }
.radio-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(300px, 0.9fr);
  gap: 1.4rem;
  align-items: start;
}

/* ---- Radio antigua ---- */
.vintage {
  background: linear-gradient(180deg, #6b4a2f 0%, #4a2f1b 100%);
  border: 1px solid #8b6a4f;
  border-radius: 28px;
  padding: 1.2rem;
  box-shadow: 0 18px 40px rgba(0,0,0,0.35), inset 0 1px 0 rgba(255,255,255,0.18);
  color: #f7efe6;
}
.vintage-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}
.vintage-brand-mark {
  display: block;
  font-size: 1.4rem;
  font-weight: 900;
  letter-spacing: 0.18em;
  color: #f6e7c8;
}
.vintage-brand-sub { font-size: 0.72rem; color: #e7d6bf; text-transform: uppercase; letter-spacing: 0.12em; }
.vintage-live {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.35rem 0.75rem;
  border-radius: 999px;
  background: rgba(0,0,0,0.25);
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  color: #e7d6bf;
}
.dot { width: 8px; height: 8px; border-radius: 50%; background: #b8a99a; flex-shrink: 0; }
.vintage-live.on { color: #ffb4a8; }
.vintage-live.on .dot { background: #ef4444; animation: pulse 1.4s ease-in-out infinite; }
@keyframes pulse { 50% { opacity: .25; } }

.vintage-body {
  display: grid;
  grid-template-columns: minmax(160px, 260px) minmax(0, 1fr);
  gap: 1rem;
  align-items: stretch;
}
.vintage-cover {
  position: relative;
  aspect-ratio: 1 / 1;
  border-radius: 18px;
  overflow: hidden;
  background: radial-gradient(circle at 30% 30%, #f3d7a6, #c89a5b 45%, #6a4327 100%);
  border: 4px solid #d8c2a4;
  box-shadow: inset 0 0 0 2px rgba(0,0,0,0.2);
}
.vintage-cover-img { width: 100%; height: 100%; object-fit: cover; display: block; }
.vintage-cover-fallback { width: 100%; height: 100%; display: grid; place-items: center; }
.dial { text-align: center; }
.dial-ring {
  width: 120px; height: 120px; border-radius: 50%;
  border: 6px solid rgba(74,47,27,0.45);
  background: radial-gradient(circle at 35% 35%, #fff3d6, #e2bf84 60%, #b07a43 100%);
  display: grid; place-items: center; margin: 0 auto 0.6rem;
  box-shadow: inset 0 4px 10px rgba(255,255,255,0.45);
}
.dial-needle {
  width: 4px; height: 54px; background: #7a2e1b; border-radius: 4px; transform-origin: bottom center;
  transform: rotate(-35deg); transition: transform .4s ease;
}
.dial-needle.on { animation: sweep 2.4s ease-in-out infinite; }
@keyframes sweep { 0%,100%{ transform: rotate(-35deg);} 50%{ transform: rotate(35deg);} }
.dial-freq { font-size: 1.1rem; font-weight: 900; letter-spacing: .2em; color: #5a351c; }
.vintage-cover-glass { position:absolute; inset:0; background: linear-gradient(135deg, rgba(255,255,255,.25), transparent 45%); pointer-events:none; }

.vintage-screen {
  background: linear-gradient(180deg, #f2e3b6, #d8c07a);
  color: #3b2a16;
  border-radius: 16px;
  padding: 1.1rem 1.1rem;
  border: 3px solid #bda06a;
  box-shadow: inset 0 2px 10px rgba(0,0,0,0.12);
  display: flex; flex-direction: column; justify-content: center;
  min-width: 0;
}
.vintage-label { font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .12em; color: #6b542f; }
.vintage-station { font-size: 1.7rem; line-height: 1.15; margin: .35rem 0; word-break: break-word; }
.vintage-desc { font-size: .9rem; color: #5a4525; }
.vintage-error { margin-top: .7rem; color: #9f1d1d; font-weight: 700; font-size: .86rem; }

.vintage-controls {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: .8rem;
  margin-top: 1.1rem;
}
.vr-btn {
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem;
  padding: .85rem .5rem;
  border-radius: 16px;
  border: 1px solid #b58d62;
  background: linear-gradient(180deg, #f0d8b6, #c89a6a);
  color: #3e2414;
  font-weight: 800; font-size: .78rem;
  cursor: pointer;
  box-shadow: 0 4px 0 #8a5e3a;
}
.vr-btn:hover { filter: brightness(1.03); }
.vr-btn:active { transform: translateY(2px); box-shadow: 0 2px 0 #8a5e3a; }
.vr-btn-main {
  background: linear-gradient(180deg, #ffd9a8, #f0a24a);
  border-color: #f2bf7a;
}

.vintage-volume {
  margin-top: 1rem;
  display: flex; align-items: center; gap: .8rem;
  color: #f0dfc8; font-size: .82rem; font-weight: 700;
}
.vintage-volume input { flex: 1; accent-color: #f0a24a; }

/* ---- Lista ---- */
.station-list {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  overflow: hidden;
  max-height: 720px;
  display: flex;
  flex-direction: column;
}
.station-list-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: .9rem 1rem; border-bottom: 1px solid var(--border);
}
.station-list-head h3 { font-size: 1rem; }
.station-count {
  min-width: 28px; padding: .15rem .55rem; border-radius: 999px;
  background: var(--accent-soft); color: var(--accent); font-size: .78rem; font-weight: 800; text-align: center;
}
.station-search {
  display: flex;
  gap: .5rem;
  padding: .75rem 1rem;
  border-bottom: 1px solid var(--border);
}
.station-search-input {
  flex: 1;
  min-width: 0;
  padding: .65rem .85rem;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text);
  font: inherit;
  font-size: .86rem;
}
.station-search-input:focus { outline: 2px solid var(--accent-soft); border-color: var(--accent); }
.station-search-btn {
  display: grid;
  place-items: center;
  width: 42px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface);
  color: var(--text-dim);
  cursor: pointer;
}
.station-search-btn:hover { color: var(--accent); border-color: var(--accent); }
.station-source { padding: .55rem 1rem; font-size: .76rem; color: var(--text-faint); border-bottom: 1px solid var(--border); }
.station-source a { color: var(--accent); }
.station-list { overflow-y: auto; }
.station-item {
  display: flex; align-items: center; gap: .75rem; width: 100%;
  padding: .75rem 1rem; border: 0; border-bottom: 1px solid var(--border);
  background: transparent; color: var(--text); text-align: left; cursor: pointer;
}
.station-item:hover { background: var(--surface-hover); }
.station-item.active { background: var(--accent-soft); box-shadow: inset 3px 0 0 var(--accent); }
.station-num { width: 24px; font-size: .72rem; font-weight: 800; color: var(--text-faint); text-align: center; flex-shrink: 0; }
.station-cover { width: 44px; height: 44px; border-radius: 10px; overflow: hidden; background: var(--bg); flex-shrink: 0; display: grid; place-items: center; }
.station-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
.station-cover-fallback { font-weight: 900; color: var(--accent); }
.station-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: .1rem; }
.station-body strong { font-size: .88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.station-body small { font-size: .72rem; color: var(--text-faint); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.station-live { display: inline-flex; align-items: center; gap: .35rem; color: #ef4444; font-size: .64rem; font-weight: 800; flex-shrink: 0; }
.station-fav {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 0;
  border-radius: 10px;
  background: transparent;
  color: var(--text-faint);
  cursor: pointer;
  flex-shrink: 0;
}
.station-fav:hover { background: rgba(239,68,68,0.08); color: #ef4444; }
.station-fav.on { color: #ef4444; }
.vr-btn.is-fav { color: #ef4444; }

@media (max-width: 980px) {
  .radio-layout { grid-template-columns: 1fr; }
  .station-list { max-height: none; }
}
@media (max-width: 640px) {
  .vintage-body { grid-template-columns: 1fr; }
  .vintage-controls { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .vintage-station { font-size: 1.35rem; }
}
</style>
