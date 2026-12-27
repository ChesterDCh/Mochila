import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { USE_MOCKS } from '@/services/config'
import { usePlayerStore } from '@/stores/player'
import { useRadioStore } from '@/stores/radio'

// Reproductor de música: como la radio, vive aquí y no en la vista para que
// la cola siga sonando al navegar. Las pistas mp3 suenan en este <audio>; los
// videos musicales se abren en el reproductor de video (GlobalPlayer).
// Solo suena una fuente a la vez: radio, video o música.

const VIDEO_FORMATS = ['mp4', 'webm', 'mkv', 'mov', 'm4v']

// En modo mock no hay archivos subidos: se usan pistas de muestra públicas
const DEMO_TRACKS = [
  'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
  'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
  'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
]

function playableFile(song) {
  return (song?.media_files || []).find((m) => m.url && (!m.status || m.status === 'completed')) || null
}

export function isVideoTrack(song) {
  return VIDEO_FORMATS.includes((playableFile(song)?.file_format || '').toLowerCase())
}

export function isPlayableTrack(song) {
  return Boolean(playableFile(song)) || USE_MOCKS
}

export const useMusicStore = defineStore('music', () => {
  const player = usePlayerStore()
  const radio = useRadioStore()

  const audio = new Audio()
  audio.preload = 'metadata'

  // Cada elemento: { song, album } — album aporta portada, título y slug
  const queue = ref([])
  const index = ref(-1)
  const playing = ref(false)
  const loading = ref(false)
  const position = ref(0)
  const duration = ref(0)
  const volume = ref(0.8)
  const shuffle = ref(false)
  const repeat = ref(false) // repetir la cola al terminar
  const error = ref('')

  const current = computed(() => queue.value[index.value] || null)
  const active = computed(() => Boolean(current.value))
  const currentIsVideo = computed(() => isVideoTrack(current.value?.song))
  const hasNext = computed(() => queue.value.length > 1 || repeat.value)

  function audioUrl(song) {
    const file = playableFile(song)
    if (file) return file.url
    return USE_MOCKS ? DEMO_TRACKS[song.id % DEMO_TRACKS.length] : null
  }

  // Reproduce una lista de canciones desde la posición `start`.
  // items: [{ song, album }] (en un álbum, album es el mismo para todas)
  function playQueue(items, start = 0) {
    const playable = items.filter((i) => isPlayableTrack(i.song))
    if (!playable.length) {
      error.value = 'Estas canciones aún no tienen archivo para reproducir.'
      return
    }
    const startSong = items[start]?.song
    queue.value = playable
    index.value = Math.max(0, playable.findIndex((i) => i.song.id === startSong?.id))
    playCurrent()
  }

  async function playCurrent() {
    const item = current.value
    if (!item) return
    error.value = ''
    position.value = 0
    duration.value = item.song.duration || 0
    // Otra fuente sonando: se corta (la radio) o se pausa (el video)
    if (radio.playing || radio.loading) radio.stop()

    if (isVideoTrack(item.song)) {
      audio.pause()
      await player.openTrack(item.album, item.song, { onEnded: next })
      return
    }

    // Si el reproductor de video tenía un video musical de esta cola, se cierra
    if (player.isTrack) player.close()
    else player.requestPause()

    const url = audioUrl(item.song)
    if (!url) return next()
    loading.value = true
    audio.src = url
    audio.volume = volume.value
    try {
      await audio.play()
    } catch {
      loading.value = false
      if (audio.getAttribute('src')) error.value = 'No se pudo reproducir la canción.'
    }
  }

  function pause() {
    if (currentIsVideo.value) player.requestPause()
    else audio.pause()
  }

  function resume() {
    if (!current.value) return
    if (radio.playing || radio.loading) radio.stop()
    // Video musical aún abierto: se reanuda donde quedó; si se cerró, se vuelve a abrir
    if (currentIsVideo.value) {
      if (player.isTrack && player.content?.song_id === current.value.song.id) return player.requestPlay()
      return playCurrent()
    }
    if (!audio.getAttribute('src')) return playCurrent()
    player.requestPause()
    audio.play().catch(() => (error.value = 'No se pudo reproducir la canción.'))
  }

  function toggle() {
    if (isPlaying.value) pause()
    else resume()
  }

  function next() {
    if (!queue.value.length) return
    let i
    if (shuffle.value && queue.value.length > 1) {
      do i = Math.floor(Math.random() * queue.value.length)
      while (i === index.value)
    } else {
      i = index.value + 1
    }
    if (i >= queue.value.length) {
      if (!repeat.value) {
        playing.value = false
        return
      }
      i = 0
    }
    index.value = i
    playCurrent()
  }

  function previous() {
    // Como en cualquier reproductor: pasados unos segundos, vuelve al inicio del tema
    if (!currentIsVideo.value && audio.currentTime > 3) {
      audio.currentTime = 0
      return
    }
    index.value = index.value > 0 ? index.value - 1 : queue.value.length - 1
    playCurrent()
  }

  function playAt(i) {
    if (!queue.value[i]) return
    index.value = i
    playCurrent()
  }

  function seek(seconds) {
    if (!Number.isFinite(seconds)) return
    if (!currentIsVideo.value) audio.currentTime = seconds
    else if (player.isTrack) player.requestSeek(seconds)
  }

  function close() {
    audio.pause()
    audio.removeAttribute('src')
    audio.load()
    if (player.isTrack) player.close()
    playing.value = false
    loading.value = false
    queue.value = []
    index.value = -1
    error.value = ''
  }

  // Sonando de verdad: el audio, o el video musical en el reproductor de video
  const isPlaying = computed(() => (currentIsVideo.value ? player.isTrack && player.playing : playing.value))

  audio.addEventListener('playing', () => {
    loading.value = false
    playing.value = true
  })
  audio.addEventListener('pause', () => (playing.value = false))
  audio.addEventListener('timeupdate', () => (position.value = audio.currentTime))
  audio.addEventListener('loadedmetadata', () => {
    if (Number.isFinite(audio.duration)) duration.value = audio.duration
  })
  audio.addEventListener('ended', next)
  audio.addEventListener('error', () => {
    if (!audio.getAttribute('src')) return
    loading.value = false
    playing.value = false
    error.value = 'No se pudo cargar la canción.'
  })

  // Con un video musical, el volumen de la ventana de música es el del video
  watch(volume, (v) => {
    audio.volume = v
    if (currentIsVideo.value && player.isTrack && v !== (player.muted ? 0 : player.volume)) player.requestVolume(v)
  })
  watch(
    () => [player.isTrack, player.volume, player.muted],
    () => {
      if (currentIsVideo.value && player.isTrack) volume.value = player.muted ? 0 : player.volume
    },
  )
  // Empezó la radio o un video (que no es de esta cola): la canción se pausa
  watch(
    () => radio.playing || radio.loading,
    (on) => on && audio.pause(),
  )
  watch(
    () => player.playing || Boolean(player.ad),
    (busy) => busy && !player.isTrack && audio.pause(),
  )
  // Se cerró el video musical desde la ventana flotante: la cola queda en pausa
  watch(
    () => player.isTrack,
    (isTrack) => {
      if (!isTrack && currentIsVideo.value) playing.value = false
    },
  )
  watch(
    () => [player.isTrack, player.position, player.videoDuration],
    () => {
      if (!currentIsVideo.value || !player.isTrack) return
      position.value = player.position
      duration.value = player.videoDuration || duration.value
    },
  )

  return {
    queue,
    index,
    current,
    active,
    currentIsVideo,
    isPlaying,
    loading,
    position,
    duration,
    volume,
    shuffle,
    repeat,
    error,
    hasNext,
    playQueue,
    toggle,
    pause,
    resume,
    next,
    previous,
    playAt,
    seek,
    close,
  }
})
