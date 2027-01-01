// Emisora en vivo. Por defecto apunta a Radio Mochila (Icecast de mochilaradio.cubava.cu);
// se puede sobreescribir con VITE_RADIO_URL (stream directo) y VITE_RADIO_STATUS_URL.
const STREAM_URL = import.meta.env.VITE_RADIO_URL || 'http://mochilaradio.cubava.cu/radio.ogg'
const STATUS_URL = import.meta.env.VITE_RADIO_STATUS_URL || ''

const DEFAULT_STATUS = {
  online: true,
  name: 'Radio Mochila',
  title: 'Radio Mochila en Vivo',
  artist: 'Cuba',
  listeners: 0,
}

export const radioService = {
  streamUrl() {
    const sep = STREAM_URL.includes('?') ? '&' : '?'
    return `${STREAM_URL}${sep}t=${Date.now()}`
  },

  async getStatus() {
    if (!STATUS_URL) return { ...DEFAULT_STATUS }
    try {
      const res = await fetch(STATUS_URL, { cache: 'no-store' })
      if (!res.ok) return { ...DEFAULT_STATUS }
      const data = await res.json()
      const icestats = data?.icestats
      if (!icestats) return { ...DEFAULT_STATUS }
      const sources = [].concat(icestats.source ?? [])
      const source = sources[0]
      if (!source) return { ...DEFAULT_STATUS, online: false }
      return {
        online: true,
        name: source.server_name || DEFAULT_STATUS.name,
        title: source.title || DEFAULT_STATUS.title,
        artist: source.artist || DEFAULT_STATUS.artist,
        listeners: source.listeners ?? 0,
      }
    } catch {
      return { ...DEFAULT_STATUS }
    }
  },
}
