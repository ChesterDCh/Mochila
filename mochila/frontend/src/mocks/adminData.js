// Datos de ejemplo del Panel de Control de Mochila (modo demostración).
// Tienen la misma intención que los datos de admin.picta.cu — indicadores,
// comentarios, suscriptores, sugerencias… — pero con la marca y el catálogo
// de Mochila. Cuando exista el backend se sustituyen por respuestas reales.

const avatar = (n) => `https://i.pravatar.cc/150?img=${n}`

// Indicadores del dashboard (KPIs)
export const kpis = [
  { key: 'downloads', label: 'Descargas', value: 1242, glyph: 'download', tone: '#f472b6' },
  { key: 'publications', label: 'Publicaciones', value: 0, glyph: 'film', tone: '#8b5cf6' }, // se calcula en la vista
  { key: 'visits', label: 'Visitas', value: 5657, glyph: 'eye', tone: '#22d3ee' },
  { key: 'plays', label: 'Reproducciones', value: 2341, glyph: 'play', tone: '#f59e0b' },
]

// Comentarios más recientes (dashboard)
export const recentComments = [
  { id: 1, user: 'NoVa117', avatar: avatar(15), content: 'Distrito Salvaje', text: 'Esta serie no puede tener mejor ritmo, espero la temporada 3.', date: '12/26/26, 2:41 AM' },
  { id: 2, user: 'JaironMora', avatar: avatar(52), content: 'Hijos del Eclipse', text: 'El final me dejó sin palabras, qué película.', date: '12/22/26, 7:12 AM' },
  { id: 3, user: 'LuisAy', avatar: avatar(12), content: 'Constelaciones', text: 'Acaban de arreglar el tema de la descarga, gracias.', date: '12/19/26, 4:59 PM' },
  { id: 4, user: 'Yuni8', avatar: avatar(47), content: 'Cazadores de Auroras', text: 'Un documental precioso, lo vería otra vez.', date: '12/18/26, 10:24 AM' },
  { id: 5, user: 'gamonoso', avatar: avatar(31), content: 'El Último Horizonte', text: 'Buena ciencia ficción con poco presupuesto.', date: '12/17/26, 9:03 PM' },
]

// Últimos usuarios suscritos (dashboard)
export const recentSubscribers = [
  { id: 1, name: 'NoVa117', avatar: avatar(15) },
  { id: 2, name: 'JaironMora', avatar: avatar(52) },
  { id: 3, name: 'LuisAy', avatar: avatar(12) },
  { id: 4, name: 'Yuni8', avatar: avatar(47) },
  { id: 5, name: 'gamonoso', avatar: avatar(31) },
  { id: 6, name: 'MalenaRP', avatar: avatar(26) },
]

// Sugerencias de contenido pedidas por la comunidad
export const suggestions = [
  { id: 1, name: 'Mira quién Baila', kind: 'Cultural', description: 'Show mexicano de baile', date: '12/26/26, 6:16 PM' },
  { id: 2, name: 'El día del chakal ver temporada completa', kind: 'Serie', description: 'Ver serie el día del chakal', date: '12/26/26, 3:33 PM' },
  { id: 3, name: 'WiHistoria 2da temporada', kind: 'Serie', description: 'Un humano sin magia que quiere convertirse en magiabander', date: '12/26/26, 3:17 PM' },
  { id: 4, name: 'Actualizar el contenido', kind: 'Informativo', description: 'Actualicen el contenido, lleva tiempo que no actualizan tres títulos.', date: '12/26/26, 1:45 PM' },
  { id: 5, name: 'Operación sombra', kind: 'Película', description: 'Película Operación Sombra de Jackie Chan año 2025', date: '12/26/26, 9:35 AM' },
  { id: 6, name: 'Beastars', kind: 'Audiovisual', description: 'Me gustaría ver si pueden poner el resto de temporadas de BEASTARS.', date: '12/26/26, 8:29 AM' },
  { id: 7, name: 'Engracia también quiere ser máster', kind: 'Audiovisual', description: 'Una profesora de enseñanza primaria decide hacer una maestría.', date: '12/26/26, 12:47 AM' },
  { id: 8, name: 'Engendro', kind: 'Película', description: 'Película de terror española', date: '12/25/26, 11:32 PM' },
  { id: 9, name: 'Apocalíptico', kind: 'Película', description: 'Muy buen film', date: '12/25/26, 6:46 PM' },
  { id: 10, name: 'Cantinflas: la película', kind: 'Documental', description: 'Documental sobre el gran Cantinflas', date: '12/25/26, 3:10 PM' },
]

// Canales (en Mochila: espacios que publican contenido)
export const channels = ['Mochila Studios', 'Emisora Mochila', 'Educación para todos', 'Estanquillo']

// Fichas complementarias de las series del catálogo (país / canal)
export const seriesExtra = {
  'distrito-salvaje': { country: 'Cuba', channel: 'Mochila Studios' },
  'los-herederos': { country: 'Estados Unidos', channel: 'Mochila Studios' },
  'estacion-cero': { country: 'Canadá', channel: 'Mochila Studios' },
  'almas-de-hierro': { country: 'España', channel: 'Estanquillo' },
  'codigo-nocturno': { country: 'Corea del Sur', channel: 'Mochila Studios' },
  'la-casa-del-faro': { country: 'Cuba', channel: 'Estanquillo' },
  'rutas-perdidas': { country: 'Brasil', channel: 'Educación para todos' },
  'umbral': { country: 'México', channel: 'Mochila Studios' },
}

// Listas de reproducción del panel (fecha de creación para la tabla)
export const listDates = {
  1: { created: '13/05/26', ago: 'Hace 7 meses', scope: 'Pública' },
  2: { created: '13/05/26', ago: 'Hace 7 meses', scope: 'Local' },
  3: { created: '26/02/26', ago: 'Hace 10 meses', scope: 'Local' },
}
