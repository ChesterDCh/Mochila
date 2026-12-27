export function contentRoute(content) {
  if (!content) return { name: 'Home' }
  if (content.type === 'serie') return { name: 'SeriesDetail', params: { slug: content.slug } }
  return { name: 'ContentDetail', params: { slug: content.slug } }
}

// Orden y títulos de los grupos por tipo (colecciones y su contenido)
export const CONTENT_GROUPS = [
  { type: 'movie', label: 'Películas' },
  { type: 'serie', label: 'Series' },
  { type: 'music', label: 'Música' },
  { type: 'document', label: 'Documentos' },
  { type: 'archive', label: 'Archivos' },
]

// Miga de pan del catálogo al que pertenece un tipo (los álbumes van en Música)
const CATALOG_ROUTES = { movie: 'Movies', serie: 'SeriesList', music: 'Music', album: 'Music', document: 'Documents', archive: 'Archives' }

export function catalogCrumb(type) {
  const name = CATALOG_ROUTES[type]
  if (!name) return null
  const group = CONTENT_GROUPS.find((g) => g.type === (type === 'album' ? 'music' : type))
  return { label: group.label, to: { name } }
}

export function typeLabel(type) {
  return { movie: 'Película', serie: 'Serie', music: 'Música', album: 'Álbum', document: 'Documento', archive: 'Archivo' }[type] || type
}

// Documentos y compactados: no se reproducen, solo se descargan
export function isFileType(type) {
  return type === 'document' || type === 'archive'
}

export function formatFileSize(bytes) {
  if (!bytes) return null
  const units = ['B', 'KB', 'MB', 'GB']
  let value = Number(bytes)
  let unit = 0
  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024
    unit++
  }
  return `${value.toFixed(unit ? 1 : 0)} ${units[unit]}`
}

// Álbumes de música: el backend los guarda como "album" (los mocks, como "music")
export function isMusicType(type) {
  return type === 'music' || type === 'album'
}

export function formatDuration(minutes) {
  if (!minutes) return null
  const h = Math.floor(minutes / 60)
  const m = minutes % 60
  return h > 0 ? `${h}h ${m}m` : `${m}m`
}

// Duración real en segundos de un video (película o episodio): la mide el backend
// con ffprobe en cada archivo subido; si no hay, se usa duration (minutos)
export function videoSeconds(video) {
  const measured = Math.max(0, ...(video?.media_files || []).map((m) => m.duration || 0))
  return measured || (video?.duration || 0) * 60
}

// Formato de reloj como en YouTube: 14:48, 1:02:05
export function formatClock(seconds) {
  if (!seconds) return null
  const s = Math.round(seconds)
  const h = Math.floor(s / 3600)
  const m = Math.floor((s % 3600) / 60)
  const pad = (n) => String(n).padStart(2, '0')
  return h > 0 ? `${h}:${pad(m)}:${pad(s % 60)}` : `${m}:${pad(s % 60)}`
}

// "hace 4 días", "hace 5 meses", "hace 1 año"… como en YouTube
const TIME_AGO_UNITS = [
  ['año', 'años', 365 * 24 * 3600],
  ['mes', 'meses', 30 * 24 * 3600],
  ['semana', 'semanas', 7 * 24 * 3600],
  ['día', 'días', 24 * 3600],
  ['hora', 'horas', 3600],
  ['minuto', 'minutos', 60],
]

export function formatTimeAgo(date) {
  const seconds = (Date.now() - Date.parse(date)) / 1000
  if (!Number.isFinite(seconds)) return null
  for (const [one, many, size] of TIME_AGO_UNITS) {
    const n = Math.floor(seconds / size)
    if (n >= 1) return `hace ${n} ${n === 1 ? one : many}`
  }
  return 'hace un momento'
}

export function formatViews(n) {
  if (n == null) return '0'
  if (n >= 1000000) return `${(n / 1000000).toFixed(1)}M`
  if (n >= 1000) return `${(n / 1000).toFixed(1)}K`
  return `${n}`
}

// 1 temporada, 3 temporadas, 2 canciones
export const count = (n, word) => `${n} ${n === 1 ? word : word.replace(/ión$/, 'ion') + (/[aeiou]$/.test(word) ? 's' : 'es')}`
