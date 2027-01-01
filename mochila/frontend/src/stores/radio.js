import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { radioService } from '@/services/radioService'
import { usePlayerStore } from '@/stores/player'

// La radio vive aquí y no en la vista: sigue sonando al navegar por el sitio
// (con un popup flotante) y se pausa sola cuando empieza un video.

const POLL_MS = 10000

export const useRadioStore = defineStore('radio', () => {
  const player = usePlayerStore()

  const audio = new Audio()
  audio.preload = 'none'

  const status = ref({ online: false })
  const playing = ref(false)
  const loading = ref(false)
  const volume = ref(0.8)
  const error = ref('')
  // La emisora por defecto es un stream Icecast (mp3/aac) de Radio Mochila;
  // se asume soporte moderno (los navegadores actuales reproducen mp3/aac).
  const supported = true
  const active = ref(false) // se pulsó "Escuchar": muestra el popup fuera de /radio
  const pausedByVideo = ref(false)

  // Hay un video (o su anuncio) sonando: la radio no puede reproducirse a la vez
  const videoBusy = computed(() => player.playing || Boolean(player.ad))

  let timer = null
  let pollers = 0 // vistas que necesitan el estado de la emisora

  async function refreshStatus() {
    try {
      status.value = await radioService.getStatus()
    } catch {
      status.value = { online: false }
    }
  }

  async function play() {
    if (videoBusy.value) return
    error.value = ''
    active.value = true
    pausedByVideo.value = false
    loading.value = true
    audio.src = radioService.streamUrl()
    audio.volume = volume.value
    try {
      await audio.play()
    } catch {
      // stop() durante la conexión (p. ej. empezó un video): no es un error
      if (!audio.getAttribute('src')) return
      loading.value = false
      error.value = 'No se pudo iniciar la reproducción.'
    }
  }

  function stop() {
    audio.pause()
    // load() descarta el evento `pause` ya encolado: el estado se actualiza aquí.
    playing.value = false
    loading.value = false
    // Soltar la conexión: al reanudar se vuelve al directo.
    audio.removeAttribute('src')
    audio.load()
  }

  function toggle() {
    if (playing.value || loading.value) stop()
    else play()
  }

  // Cierra el popup y corta la radio
  function close() {
    stop()
    active.value = false
    pausedByVideo.value = false
    error.value = ''
  }

  function startStatusPolling() {
    pollers += 1
    syncPolling()
  }

  function stopStatusPolling() {
    pollers = Math.max(0, pollers - 1)
    syncPolling()
  }

  function syncPolling() {
    const needed = pollers > 0 || active.value
    if (needed && !timer) {
      refreshStatus()
      timer = setInterval(refreshStatus, POLL_MS)
    } else if (!needed && timer) {
      clearInterval(timer)
      timer = null
    }
  }

  audio.addEventListener('playing', () => {
    loading.value = false
    playing.value = true
  })
  audio.addEventListener('pause', () => (playing.value = false))
  audio.addEventListener('error', () => {
    if (!audio.getAttribute('src')) return
    loading.value = false
    playing.value = false
    error.value = 'Se perdió la conexión con la emisora.'
  })

  watch(volume, (v) => (audio.volume = v))
  watch(active, syncPolling)
  watch(videoBusy, (busy) => {
    if (!busy || !(playing.value || loading.value)) return
    stop()
    pausedByVideo.value = true
  })

  return {
    status,
    playing,
    loading,
    volume,
    error,
    supported,
    active,
    pausedByVideo,
    videoBusy,
    play,
    stop,
    toggle,
    close,
    startStatusPolling,
    stopStatusPolling,
  }
})
