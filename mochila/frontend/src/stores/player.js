import { defineStore } from 'pinia'
import { ref, shallowRef, computed, watch } from 'vue'
import router from '@/router'
import { contentService } from '@/services/contentService'
import { seriesService } from '@/services/seriesService'
import { playbackService } from '@/services/playbackService'
import { adService } from '@/services/adService'
import { USE_MOCKS } from '@/services/config'
import { useAuthStore } from '@/stores/auth'
import { videoSeconds } from '@/utils/content'

// El video que se está viendo vive aquí y no en la vista: así sigue
// reproduciéndose en la ventana flotante al navegar por el resto del sitio.

// En modo mock no hay archivos subidos: se usan videos de muestra públicos
const DEMO_VIDEOS = [
  'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
  'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4',
  'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/Sintel.mp4',
  'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4',
]
const THEATER_KEY = 'mochila_player_theater'
const PROGRESS_KEY = 'mochila_player_progress' // { 'contentId:episodeId': { t, d, at, done? } }
const PROGRESS_MAX_ENTRIES = 300
const RESUME_MIN_SECONDS = 5
const SAVE_EVERY_SECONDS = 5

// Seguimiento de la reproducción para las estadísticas del panel
const REPORT_EVERY_SECONDS = 15
const COMPLETED_AT_PERCENT = 95

// Anuncios: como en YouTube, no al empezar sino en cortes a mitad del video.
// Solo los tipos con video los llevan. El primer corte llega al azar entre
// AD_FIRST_SECONDS de reproducción (en videos cortos, entre el 15 % y el 60 %
// de su duración) y los siguientes cada AD_GAP_SECONDS, también al azar. Se
// cuenta tiempo reproducido y no la posición: adelantar no fuerza ni salta cortes.
const AD_TYPES = ['movie', 'serie']
const AD_FIRST_SECONDS = [60, 5 * 60]
const AD_GAP_SECONDS = [8 * 60, 15 * 60]
const AD_PREFETCH_SECONDS = 10 // el anuncio se pide antes para que el corte no espere a la red
const AD_END_MARGIN_SECONDS = 20 // no se corta un video que está a punto de terminar

// Sugerencias al final de una película, como la pantalla final de YouTube:
// al azar una o dos
const SUGGESTIONS_MAX = 2
const SUGGESTIONS_POOL = 50 // candidatas del mismo género entre las que se sortean
const SUGGESTIONS_LAST_SECONDS = 10 // si no se elige ninguna, al terminar sigue la primera

function randomBetween(min, max) {
  return Math.round(min + Math.random() * (max - min))
}

function shuffle(list) {
  const out = [...list]
  for (let i = out.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1))
    ;[out[i], out[j]] = [out[j], out[i]]
  }
  return out
}

// Laravel serializa la relación mediaFiles como media_files (cada uno con su `url` pública)
function qualityRank(q) {
  if (!q) return 0
  return /4k/i.test(q) ? 2160 : parseInt(q, 10) || 0
}

function readTheater() {
  try {
    return localStorage.getItem(THEATER_KEY) === '1'
  } catch {
    return false
  }
}

function progressKey(contentId, episodeId) {
  return `${contentId}:${episodeId ?? 0}`
}

function readLocalProgress() {
  try {
    return JSON.parse(localStorage.getItem(PROGRESS_KEY)) || {}
  } catch {
    return {}
  }
}

// Último progreso conocido de un video: { t, at } o null (empezar desde cero)
function latestProgress(local, remote) {
  let best = local || null
  // Una sesión sin posición (p. ej. pestaña cerrada antes del primer reporte) no aporta nada
  if (remote && (remote.completed || remote.last_position >= RESUME_MIN_SECONDS)) {
    const at = Date.parse(remote.watched_at) || 0
    if (!best || at > best.at) best = { t: remote.completed ? 0 : remote.last_position, at, done: remote.completed }
  }
  return best
}

export const usePlayerStore = defineStore('player', () => {
  const auth = useAuthStore()

  const slug = ref(null)
  const content = ref(null)
  const episodeId = ref(null)
  const playing = ref(false)
  const started = ref(false) // se pulsó play al menos una vez
  const position = ref(0)
  const videoDuration = ref(0)
  const theater = ref(readTheater())
  const startTime = ref(0) // posición guardada desde la que continuar
  // Copia reactiva del progreso guardado (barra roja de las miniaturas) e historial del backend
  const localProgress = ref(readLocalProgress())
  const history = shallowRef([])
  // Hueco de la página /ver donde se coloca el video; sin él, ventana flotante
  const slotEl = shallowRef(null)
  // Anuncio del corte en curso: mientras se muestra, el video queda en pausa debajo
  const ad = shallowRef(null)
  // Películas sugeridas para el final del video, y si se pulsó "Ocultar"
  const suggestions = shallowRef([])
  const suggestionsHidden = ref(false)
  // Pedido de pausa desde fuera (p. ej. al empezar una canción): GlobalPlayer lo observa
  const pauseRequest = ref(0)
  // Pedido de reanudar (p. ej. el play de la ventana de música con un video musical)
  const playRequest = ref(0)
  // Volumen del video ({ volume, muted }) y pedidos de cambiarlo o de saltar a un
  // segundo desde fuera (la ventana de música con un video musical)
  const volume = ref(1)
  const muted = ref(false)
  const volumeRequest = ref(null) // { value, n }
  const seekRequest = ref(null) // { time, n }

  let historyRequest = null
  let playedTicks = 0
  let loadToken = 0
  let session = null // { id, contentId, episodeId, secondsWatched, sinceReport }
  let requestedStart = null // ?t= de un enlace compartido: manda sobre el progreso guardado
  let trackEnded = null // video musical: el reproductor de música pasa a la siguiente pista
  let adClock = 0 // segundos reproducidos desde el último corte (o desde que se abrió el video)
  let adDue = null // segundos de reproducción a los que toca el próximo corte
  let adRequest = null // anuncio del próximo corte, pedido por adelantado

  // Video musical (canción de un álbum): no guarda progreso ni abre sesión de estadísticas
  const isTrack = computed(() => Boolean(content.value?.song_id))

  const allEpisodes = computed(() => content.value?.series?.seasons.flatMap((s) => s.episodes || []) || [])
  const currentEpisode = computed(() => {
    if (!content.value?.series) return null
    return allEpisodes.value.find((e) => e.id === episodeId.value) || allEpisodes.value[0] || null
  })
  const nextEpisode = computed(() => {
    if (!currentEpisode.value) return null
    const i = allEpisodes.value.findIndex((e) => e.id === currentEpisode.value.id)
    return allEpisodes.value[i + 1] || null
  })
  const poster = computed(() => currentEpisode.value?.thumbnail_url || content.value?.backdrop_url || '')
  // Casi al final (o terminada) se muestran las sugerencias, salvo en la ventana flotante
  // (al terminar se pasa a la primera aunque se hayan ocultado)
  const suggestionsActive = computed(() => {
    if (!suggestions.value.length || !slotEl.value || ad.value || !videoDuration.value) return false
    return videoDuration.value - position.value <= SUGGESTIONS_LAST_SECONDS
  })
  const showSuggestions = computed(() => suggestionsActive.value && !suggestionsHidden.value)
  const isMini = computed(() => Boolean(content.value) && !slotEl.value)
  const watchRoute = computed(() => ({
    name: 'Player',
    params: { slug: slug.value },
    query: currentEpisode.value ? { episodio: currentEpisode.value.id } : {},
  }))

  const sources = computed(() => {
    if (!content.value) return []
    const owner = currentEpisode.value || content.value
    // web_playable === false: original que el navegador no reproduce (AVI, MKV…); solo sirve su HLS
    const list = (owner.media_files || [])
      .filter((m) => m.url && (!m.status || m.status === 'completed') && m.web_playable !== false)
      .map((m) => ({ url: m.url, quality: m.quality }))
      .sort((a, b) => qualityRank(b.quality) - qualityRank(a.quality))
    // hls_url solo existe cuando terminó la conversión a HLS: calidad adaptativa
    // según la conexión. Los MP4 quedan detrás como respaldo si HLS falla.
    const hls = (owner.media_files || []).find((m) => m.hls_url)
    if (hls) list.unshift({ url: hls.hls_url, quality: 'Auto', type: 'hls' })
    if (list.length || !USE_MOCKS) return list
    return [{ url: DEMO_VIDEOS[owner.id % DEMO_VIDEOS.length], quality: 'Auto' }]
  })

  // Por qué no hay nada que reproducir (lo muestra el reproductor cuando sources está vacío)
  const unavailableMessage = computed(() => {
    const owner = currentEpisode.value || content.value
    const files = owner?.media_files || []
    if (files.some((m) => m.hls_status === 'pending' || m.hls_status === 'processing')) {
      return 'El video se está procesando. Vuelve a intentarlo en unos minutos.'
    }
    if (files.some((m) => m.hls_status === 'failed')) return 'Este video no está disponible en este momento.'
    return ''
  })

  // <track> solo admite WebVTT; los .srt no se pueden mostrar sin convertir
  const subtitles = computed(() => {
    const owner = currentEpisode.value || content.value
    return (owner?.subtitles || []).filter((s) => s.url && (s.format === 'vtt' || /\.vtt($|\?)/i.test(s.url)))
  })

  watch(theater, (on) => {
    try {
      localStorage.setItem(THEATER_KEY, on ? '1' : '0')
    } catch {
      // Sin almacenamiento: el modo cine no se recuerda entre visitas
    }
  })

  // ---- Continuar donde se dejó -------------------------------------------
  // Se guarda en localStorage (inmediato, sobrevive a cerrar la pestaña) y el
  // backend guarda last_position en cada reporte; al cargar gana el más reciente.

  function saveLocalProgress() {
    if (!content.value || !videoDuration.value || isTrack.value) return
    const all = readLocalProgress()
    const key = progressKey(content.value.id, currentEpisode.value?.id)
    const percent = (position.value / videoDuration.value) * 100
    const d = Math.round(videoDuration.value)
    // Los vistos se conservan (sin posición) para mostrar la barra completa en la miniatura
    if (percent >= COMPLETED_AT_PERCENT) all[key] = { t: 0, d, at: Date.now(), done: true }
    else if (position.value >= RESUME_MIN_SECONDS) all[key] = { t: Math.round(position.value), d, at: Date.now() }
    else return
    const kept = Object.fromEntries(
      Object.entries(all)
        .sort((a, b) => b[1].at - a[1].at)
        .slice(0, PROGRESS_MAX_ENTRIES),
    )
    localProgress.value = kept
    try {
      localStorage.setItem(PROGRESS_KEY, JSON.stringify(kept))
    } catch {
      // Sin almacenamiento: queda solo el progreso guardado en el backend
    }
  }

  // Historial del backend (last_position de la última sesión de cada contenido)
  function getHistory() {
    if (USE_MOCKS || !auth.isAuthenticated) return Promise.resolve([])
    historyRequest ||= contentService
      .getWatchHistory()
      .then((res) => res.data || [])
      .catch(() => [])
      .then((list) => (history.value = list))
    return historyRequest
  }

  async function loadResumePosition() {
    startTime.value = 0
    if (!content.value || isTrack.value) return
    if (requestedStart !== null) {
      startTime.value = requestedStart
      requestedStart = null
      return
    }
    const contentId = content.value.id
    const epId = currentEpisode.value?.id ?? null
    const local = readLocalProgress()[progressKey(contentId, epId)]
    const remote = (await getHistory()).find((h) => h.content_id === contentId && (h.episode_id ?? null) === epId)
    // Si mientras tanto se cambió de video, esta posición ya no aplica
    if (content.value?.id !== contentId || (currentEpisode.value?.id ?? null) !== epId) return
    startTime.value = latestProgress(local, remote)?.t || 0
  }

  // Serie abierta sin episodio: el último episodio visto
  async function lastWatchedEpisodeId(contentId) {
    const prefix = `${contentId}:`
    const candidates = Object.entries(readLocalProgress())
      .filter(([key, p]) => key.startsWith(prefix) && !p.done)
      .map(([key, p]) => ({ episodeId: Number(key.slice(prefix.length)), at: p.at }))
    const remote = (await getHistory()).find((h) => h.content_id === contentId && h.episode_id)
    if (remote) candidates.push({ episodeId: remote.episode_id, at: Date.parse(remote.watched_at) || 0 })
    return candidates.sort((a, b) => b.at - a.at)[0]?.episodeId ?? null
  }

  // Fracción vista (0–1) de un video, para la barra de progreso de su miniatura.
  // episode: el episodio (con duration en minutos) o null si es una película
  function watchedFraction(contentId, episode = null) {
    const epId = episode?.id ?? null
    const isCurrent = content.value?.id === contentId && (currentEpisode.value?.id ?? null) === epId
    if (isCurrent && position.value > 0 && videoDuration.value) {
      return Math.min(position.value / videoDuration.value, 1)
    }
    const local = localProgress.value[progressKey(contentId, epId)]
    const remote = history.value.find((h) => h.content_id === contentId && (h.episode_id ?? null) === epId)
    const p = latestProgress(local, remote)
    if (!p) return 0
    if (p.done) return 1
    const duration = p.d || videoSeconds(episode)
    return duration ? Math.min(p.t / duration, 1) : 0
  }

  // ---- Sugerencias --------------------------------------------------------

  // Una o dos películas al azar del mismo género (principal o secundarios); si
  // no alcanzan, se completa con otras películas cualquiera
  async function loadSuggestions() {
    suggestions.value = []
    suggestionsHidden.value = false
    const current = content.value
    if (current?.type !== 'movie') return
    const genreSlugs = [current.genre?.slug, ...(current.genres || []).map((g) => g.slug)].filter(Boolean)
    const fetchMovies = (genreSlug) =>
      contentService
        .browse({ type: 'movie', genreSlug, sort: 'populares', perPage: SUGGESTIONS_POOL })
        .then((res) => res.data?.data || [])
        .catch(() => [])

    const count = 1 + Math.floor(Math.random() * SUGGESTIONS_MAX)
    const byGenre = (await Promise.all([...new Set(genreSlugs)].map(fetchMovies))).flat()
    const isCandidate = (c, picked) => c.id !== current.id && !picked.some((p) => p.id === c.id)
    let picked = []
    for (const c of shuffle(byGenre)) if (picked.length < count && isCandidate(c, picked)) picked.push(c)
    if (picked.length < count) {
      for (const c of shuffle(await fetchMovies())) if (picked.length < count && isCandidate(c, picked)) picked.push(c)
    }
    if (content.value?.id === current.id) suggestions.value = picked
  }

  function hideSuggestions() {
    suggestionsHidden.value = true
  }

  function playSuggestion(item) {
    if (item) router.push({ name: 'Player', params: { slug: item.slug } })
  }

  // ---- Estadísticas -------------------------------------------------------

  // Una sesión por contenido/episodio: se abre al primer play, no al cargar la página
  async function ensureSession() {
    if (!auth.isAuthenticated || !content.value || isTrack.value) return
    const contentId = content.value.id
    const epId = currentEpisode.value?.id ?? null
    if (session && session.contentId === contentId && session.episodeId === epId) return

    await reportProgress()
    session = { id: null, contentId, episodeId: epId, secondsWatched: 0, sinceReport: 0 }
    const current = session
    const video = content.value
    const episode = currentEpisode.value
    try {
      current.id = await playbackService.start({ contentId, episodeId: epId })
      // El backend suma una reproducción al abrir la sesión: reflejarla sin recargar
      if (current.id) {
        video.views_count = (video.views_count ?? 0) + 1
        if (episode) episode.views_count = (episode.views_count ?? 0) + 1
      }
    } catch {
      // Las estadísticas nunca deben interrumpir la reproducción
    }
  }

  async function reportProgress() {
    if (!session?.id) return
    session.sinceReport = 0
    const percent = videoDuration.value ? (position.value / videoDuration.value) * 100 : 0
    try {
      await playbackService.progress(session.id, {
        secondsWatched: session.secondsWatched,
        position: Math.round(position.value),
        completed: percent >= COMPLETED_AT_PERCENT,
      })
    } catch {
      // Ídem: se reintentará en el siguiente reporte
    }
  }

  // ---- Anuncios -----------------------------------------------------------

  function resetAds() {
    ad.value = null
    adClock = 0
    adDue = null
    adRequest = null
  }

  function adTick() {
    if (ad.value || isTrack.value || !AD_TYPES.includes(content.value?.type)) return
    if (adDue === null) {
      // El primer corte depende de la duración: hasta conocerla no se cuenta
      const d = videoDuration.value
      if (!d) return
      adDue = randomBetween(Math.min(AD_FIRST_SECONDS[0], d * 0.15), Math.min(AD_FIRST_SECONDS[1], d * 0.6))
    }
    adClock += 1
    if (!adRequest && adClock >= adDue - AD_PREFETCH_SECONDS) {
      adRequest = adService
        .getForContent(slug.value)
        .then((res) => res.data || null)
        .catch(() => null)
    }
    if (adClock < adDue) return

    const request = adRequest
    const owner = content.value
    adClock = 0
    adDue = randomBetween(...AD_GAP_SECONDS)
    adRequest = null
    if (videoDuration.value - position.value < AD_END_MARGIN_SECONDS) return
    // Sin anuncio disponible (desactivados, ninguno vigente) el corte se salta
    request.then((next) => {
      if (next && content.value === owner && playing.value && !ad.value) ad.value = next
    })
  }

  function trackTick() {
    adTick()
    playedTicks += 1
    if (playedTicks % SAVE_EVERY_SECONDS === 0) saveLocalProgress()
    if (!session) return
    session.secondsWatched += 1
    session.sinceReport += 1
    if (session.sinceReport >= REPORT_EVERY_SECONDS) reportProgress()
  }

  // Guarda y cierra la sesión del video actual antes de cambiar a otro
  async function finishCurrent() {
    saveLocalProgress()
    await reportProgress()
    session = null
    position.value = 0
    videoDuration.value = 0
  }

  // ---- Acciones -----------------------------------------------------------

  // Abre un contenido (o cambia de episodio si ya es el que se está viendo).
  // startAt: segundo desde el que empezar (enlace con ?t=), en lugar del progreso guardado
  async function open(newSlug, requestedEpisodeId = null, startAt = null) {
    if (newSlug === slug.value && content.value) {
      if (requestedEpisodeId && requestedEpisodeId !== currentEpisode.value?.id) {
        requestedStart = startAt
        await setEpisode(requestedEpisodeId)
      }
      return
    }

    const token = ++loadToken
    if (content.value) await finishCurrent()
    trackEnded = null
    historyRequest = null // incluye lo que se acaba de ver
    content.value = null
    slug.value = newSlug
    episodeId.value = null
    playing.value = false
    started.value = false
    resetAds()

    let data
    try {
      data = (await seriesService.getBySlug(newSlug)).data
    } catch {
      data = (await contentService.getBySlug(newSlug)).data
    }
    if (token !== loadToken) return // se abrió otro video mientras cargaba

    let epId = requestedEpisodeId
    if (data.series && !epId) epId = await lastWatchedEpisodeId(data.id)
    if (token !== loadToken) return
    requestedStart = startAt
    content.value = data
    episodeId.value = epId
  }

  // Video musical de un álbum: se muestra como el contenido del álbum con los
  // archivos de esa canción (en /ver/:slug el álbum ya cargado se reutiliza)
  async function openTrack(album, song, { onEnded: ended = null } = {}) {
    loadToken++
    if (content.value) await finishCurrent()
    slug.value = album.slug
    episodeId.value = null
    playing.value = false
    started.value = false
    resetAds()
    startTime.value = 0
    trackEnded = ended
    content.value = {
      ...album,
      title: [song.title, song.artist].filter(Boolean).join(' · '),
      series: null,
      song_id: song.id,
      media_files: song.media_files || [],
      subtitles: [],
    }
  }

  function requestPause() {
    if (playing.value) pauseRequest.value++
  }

  function requestPlay() {
    if (content.value && !playing.value && !ad.value) playRequest.value++
  }

  function requestVolume(value) {
    if (content.value) volumeRequest.value = { value, n: (volumeRequest.value?.n || 0) + 1 }
  }

  function requestSeek(time) {
    if (content.value && !ad.value) seekRequest.value = { time, n: (seekRequest.value?.n || 0) + 1 }
  }

  function onVolumeChange(state) {
    volume.value = state.volume
    muted.value = state.muted
  }

  // El anuncio terminó, se saltó o no pudo cargarse: el video sigue donde estaba
  function finishAd() {
    ad.value = null
  }

  async function setEpisode(id) {
    if (id === currentEpisode.value?.id) return
    await finishCurrent()
    episodeId.value = id
  }

  // En la página /ver se cambia la URL (y la vista llama a open); en la ventana flotante, directo
  function playEpisode(ep) {
    if (!ep || ep.id === currentEpisode.value?.id) return
    if (slotEl.value) router.push({ query: { ...router.currentRoute.value.query, episodio: ep.id } })
    else setEpisode(ep.id)
  }

  function onTimeUpdate({ currentTime, duration }) {
    position.value = currentTime
    videoDuration.value = duration
  }

  function onPlay() {
    playing.value = true
    started.value = true
  }

  async function onEnded() {
    if (isTrack.value) return trackEnded?.()
    saveLocalProgress()
    await reportProgress()
    // Reproducción automática del siguiente episodio, como en YouTube
    if (nextEpisode.value) playEpisode(nextEpisode.value)
    // Película terminada sin elegir sugerencia: sigue la primera
    else if (suggestionsActive.value) playSuggestion(suggestions.value[0])
  }

  // Cierra la ventana flotante (o abandona un video que nunca se reprodujo)
  async function close() {
    loadToken++
    const closing = content.value
    playing.value = false
    if (closing) await finishCurrent()
    if (content.value !== closing) return // se abrió otro mientras se guardaba
    content.value = null
    slug.value = null
    episodeId.value = null
    started.value = false
    resetAds()
    startTime.value = 0
    trackEnded = null
  }

  // ---- Ciclo de vida ------------------------------------------------------

  watch(() => [content.value?.id, currentEpisode.value?.id], loadResumePosition)
  watch(() => content.value?.id, loadSuggestions)
  watch(() => currentEpisode.value?.id, () => {
    if (playing.value) ensureSession()
  })
  watch(playing, (isPlaying) => {
    if (isPlaying) return ensureSession()
    saveLocalProgress()
    reportProgress()
  })

  window.addEventListener('pagehide', saveLocalProgress)
  setInterval(() => {
    if (playing.value) trackTick()
  }, 1000)

  return {
    slug,
    content,
    playing,
    started,
    position,
    videoDuration,
    theater,
    startTime,
    slotEl,
    ad,
    suggestions,
    showSuggestions,
    pauseRequest,
    playRequest,
    volume,
    muted,
    volumeRequest,
    seekRequest,
    isTrack,
    allEpisodes,
    currentEpisode,
    nextEpisode,
    poster,
    isMini,
    watchRoute,
    sources,
    unavailableMessage,
    subtitles,
    open,
    openTrack,
    requestPause,
    requestPlay,
    requestVolume,
    requestSeek,
    onVolumeChange,
    finishAd,
    playEpisode,
    onTimeUpdate,
    onPlay,
    onEnded,
    saveLocalProgress,
    watchedFraction,
    playSuggestion,
    hideSuggestions,
    close,
  }
})
