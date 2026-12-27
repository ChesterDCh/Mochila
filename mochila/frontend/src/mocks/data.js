// Datos mocked con la MISMA forma que expone la API real de Mochila
// (ver backend/app/Models/*.php y backend/app/Http/Controllers/*.php).
// Cuando se conecte el backend, estos objetos son sustituidos 1:1 por las
// respuestas reales — por eso los nombres de campo son snake_case y las
// relaciones están anidadas igual que un Eloquent ->load().

const poster = (seed) => `https://picsum.photos/seed/${seed}/400/600`
const backdrop = (seed) => `https://picsum.photos/seed/${seed}-bd/1600/900`
const avatar = (n) => `https://i.pravatar.cc/150?img=${n}`

export const genres = [
  { id: 1, name: 'Acción', slug: 'accion', description: 'Adrenalina, persecuciones y grandes escenas.', icon_url: null },
  { id: 2, name: 'Drama', slug: 'drama', description: 'Historias humanas de gran profundidad.', icon_url: null },
  { id: 3, name: 'Comedia', slug: 'comedia', description: 'Para reír sin parar.', icon_url: null },
  { id: 4, name: 'Ciencia Ficción', slug: 'ciencia-ficcion', description: 'Futuros posibles e imposibles.', icon_url: null },
  { id: 5, name: 'Terror', slug: 'terror', description: 'No apto para todo público.', icon_url: null },
  { id: 6, name: 'Animación', slug: 'animacion', description: 'Para toda la familia.', icon_url: null },
  { id: 7, name: 'Documental', slug: 'documental', description: 'Historias reales.', icon_url: null },
  { id: 8, name: 'Romance', slug: 'romance', description: 'Historias de amor.', icon_url: null },
  { id: 9, name: 'Suspenso', slug: 'suspenso', description: 'Al borde del asiento.', icon_url: null },
  { id: 10, name: 'Fantasía', slug: 'fantasia', description: 'Mundos imaginarios.', icon_url: null },
]

export const users = [
  { id: 1, name: 'Mochila Studios', email: 'studios@mochila.app', avatar_url: avatar(12), roles: [{ name: 'administrador' }] },
  { id: 2, name: 'Jordan Vega', email: 'jordan@mochila.app', avatar_url: avatar(33), roles: [{ name: 'client' }] },
]

// Usuario "logueado" para los mocks de sesión / mi cuenta.
export const currentMockUser = users[1]

const g = (slug) => genres.find((x) => x.slug === slug).id

export const movies = [
  { id: 1, title: 'El Último Horizonte', slug: 'el-ultimo-horizonte', genre_id: g('ciencia-ficcion'), release_year: 2024, duration: 128, rating: 8.5, views_count: 18420, description: 'La tripulación de una estación orbital debe decidir quién regresa a casa cuando el combustible no alcanza para todos.' },
  { id: 2, title: 'Sombras de Neón', slug: 'sombras-de-neon', genre_id: g('accion'), release_year: 2023, duration: 104, rating: 7.7, views_count: 25310, description: 'Una detective encubierta se infiltra en la red criminal que controla la ciudad desde las sombras.' },
  { id: 3, title: 'Código Fantasma', slug: 'codigo-fantasma', genre_id: g('suspenso'), release_year: 2022, duration: 112, rating: 8.1, views_count: 15022, description: 'Un hacker retirado es forzado a volver al juego cuando su identidad es robada para cometer un crimen imposible.' },
  { id: 4, title: 'Tormenta Escarlata', slug: 'tormenta-escarlata', genre_id: g('accion'), release_year: 2021, duration: 118, rating: 7.1, views_count: 9801, description: 'Un equipo de rescate se enfrenta a la naturaleza y a sí mismos durante el huracán más fuerte de la década.' },
  { id: 5, title: 'El Jardín de Cristal', slug: 'el-jardin-de-cristal', genre_id: g('drama'), release_year: 2024, duration: 96, rating: 8.7, views_count: 12044, description: 'Tres hermanas se reencuentran en la casa familiar para decidir su futuro tras la muerte del padre.' },
  { id: 6, title: 'Fuga Nocturna', slug: 'fuga-nocturna', genre_id: g('suspenso'), release_year: 2020, duration: 101, rating: 7.3, views_count: 20110, description: 'Una noche, un error de identidad convierte a un contador anónimo en el hombre más buscado del país.' },
  { id: 7, title: 'Hijos del Eclipse', slug: 'hijos-del-eclipse', genre_id: g('fantasia'), release_year: 2023, duration: 137, rating: 8.3, views_count: 31220, description: 'En un reino donde el sol se oculta cada siete años, una joven debe reclamar un trono que nadie quiere.' },
  { id: 8, title: 'La Ruta del Silencio', slug: 'la-ruta-del-silencio', genre_id: g('drama'), release_year: 2019, duration: 108, rating: 7.5, views_count: 7620, description: 'Un camionero solitario recorre el país cargando algo más que mercancía.' },
  { id: 9, title: 'Doble Filo', slug: 'doble-filo', genre_id: g('accion'), release_year: 2022, duration: 99, rating: 6.9, views_count: 14033, description: 'Dos agentes rivales deben trabajar juntos cuando su agencia es comprometida desde adentro.' },
  { id: 10, title: 'Reino de Cenizas', slug: 'reino-de-cenizas', genre_id: g('fantasia'), release_year: 2021, duration: 142, rating: 7.9, views_count: 26710, description: 'La última heredera de un imperio caído reúne un ejército de exiliados para recuperar su trono.' },
  { id: 11, title: 'Antártida 7', slug: 'antartida-7', genre_id: g('terror'), release_year: 2020, duration: 93, rating: 6.7, views_count: 11290, description: 'Un equipo científico aislado descubre que no está solo bajo el hielo.' },
  { id: 12, title: 'El Peso del Agua', slug: 'el-peso-del-agua', genre_id: g('drama'), release_year: 2018, duration: 121, rating: 8.1, views_count: 6810, description: 'Un pescador y su hija reconstruyen su relación durante una temporada en altamar.' },
  { id: 13, title: 'Cazadores de Auroras', slug: 'cazadores-de-auroras', genre_id: g('documental'), release_year: 2023, duration: 84, rating: 8.9, views_count: 9012, description: 'Un recorrido por los fenómenos más extraños del cielo nocturno, contado por quienes los persiguen.' },
  { id: 14, title: 'Un Verano Cualquiera', slug: 'un-verano-cualquiera', genre_id: g('comedia'), release_year: 2024, duration: 97, rating: 7.3, views_count: 17650, description: 'Cuatro amigos intentan salvar el negocio familiar en el peor verano posible.' },
  { id: 15, title: 'La Última Función', slug: 'la-ultima-funcion', genre_id: g('romance'), release_year: 2017, duration: 105, rating: 8.3, views_count: 8420, description: 'El dueño de un cine a punto de cerrar encuentra en una desconocida una razón para no bajar la cortina.' },
  { id: 16, title: 'Motores de Papel', slug: 'motores-de-papel', genre_id: g('comedia'), release_year: 2022, duration: 91, rating: 6.5, views_count: 13590, description: 'Dos hermanos construyen un auto de carreras con lo que encuentran en el desguace del pueblo.' },
]

const seriesMeta = [
  { id: 17, title: 'Distrito Salvaje', slug: 'distrito-salvaje', genre_id: g('accion'), release_year: 2023, rating: 8.5, views_count: 44210, description: 'En los límites de la ciudad, una brigada especial enfrenta al crimen organizado que nadie más quiere tocar.', seasons: 2, episodesPerSeason: 6 },
  { id: 18, title: 'Los Herederos', slug: 'los-herederos', genre_id: g('drama'), release_year: 2022, rating: 8.7, views_count: 51890, description: 'La muerte del patriarca desata una guerra silenciosa por el control del imperio familiar.', seasons: 3, episodesPerSeason: 8 },
  { id: 19, title: 'Estación Cero', slug: 'estacion-cero', genre_id: g('ciencia-ficcion'), release_year: 2024, rating: 8.3, views_count: 38210, description: 'Una colonia espacial pierde contacto con la Tierra justo cuando algo empieza a cambiar entre sus habitantes.', seasons: 1, episodesPerSeason: 8 },
  { id: 20, title: 'Almas de Hierro', slug: 'almas-de-hierro', genre_id: g('drama'), release_year: 2021, rating: 7.7, views_count: 22040, description: 'Un gimnasio de barrio se convierte en el último refugio de un grupo de boxeadores en decadencia.', seasons: 2, episodesPerSeason: 6 },
  { id: 21, title: 'Código Nocturno', slug: 'codigo-nocturno', genre_id: g('suspenso'), release_year: 2023, rating: 7.9, views_count: 29870, description: 'Cada medianoche, un mensaje anónimo obliga a un grupo de extraños a tomar decisiones imposibles.', seasons: 1, episodesPerSeason: 10 },
  { id: 22, title: 'La Casa del Faro', slug: 'la-casa-del-faro', genre_id: g('terror'), release_year: 2020, rating: 7.1, views_count: 16330, description: 'Una familia hereda un faro abandonado con un historial de desapariciones sin resolver.', seasons: 1, episodesPerSeason: 6 },
  { id: 23, title: 'Rutas Perdidas', slug: 'rutas-perdidas', genre_id: g('documental'), release_year: 2022, rating: 8.5, views_count: 12980, description: 'Caminos, pueblos y personas que casi desaparecen del mapa.', seasons: 1, episodesPerSeason: 5 },
  { id: 24, title: 'Umbral', slug: 'umbral', genre_id: g('fantasia'), release_year: 2024, rating: 8.1, views_count: 33990, description: 'Una puerta encontrada en el sótano de una escuela conecta con un mundo que recuerda a todos los que la cruzan.', seasons: 2, episodesPerSeason: 7 },
]

const episodeNames = ['El comienzo', 'Grietas', 'Punto de quiebre', 'El plan', 'Sin retorno', 'La señal', 'Fuego cruzado', 'Lo que queda', 'La espera', 'El último día']

function buildSeries(meta) {
  let seasonId = meta.id * 100
  let episodeId = meta.id * 1000
  const seasons = []
  for (let s = 1; s <= meta.seasons; s++) {
    seasonId++
    const episodes = []
    for (let e = 1; e <= meta.episodesPerSeason; e++) {
      episodeId++
      episodes.push({
        id: episodeId,
        season_id: seasonId,
        episode_number: e,
        title: episodeNames[(e - 1) % episodeNames.length],
        description: `Temporada ${s}, episodio ${e} de ${meta.title}.`,
        thumbnail_url: backdrop(`${meta.slug}-s${s}e${e}`),
        duration: 38 + ((s + e) % 5) * 4,
        views_count: Math.floor(meta.views_count / (s + e)),
      })
    }
    seasons.push({
      id: seasonId,
      series_id: meta.id,
      season_number: s,
      title: `Temporada ${s}`,
      description: `Temporada ${s} de ${meta.title}.`,
      poster_url: poster(`${meta.slug}-s${s}`),
      episodes,
    })
  }
  return {
    id: meta.id,
    content_id: meta.id,
    total_seasons: meta.seasons,
    total_episodes: meta.seasons * meta.episodesPerSeason,
    seasons,
  }
}

export const seriesContents = seriesMeta.map((meta) => ({
  id: meta.id,
  title: meta.title,
  slug: meta.slug,
  genre_id: meta.genre_id,
  release_year: meta.release_year,
  duration: null,
  rating: meta.rating,
  views_count: meta.views_count,
  description: meta.description,
}))

export const seriesBySlug = Object.fromEntries(seriesMeta.map((meta) => [meta.slug, buildSeries(meta)]))
export const seriesByContentId = Object.fromEntries(seriesMeta.map((meta) => [meta.id, buildSeries(meta)]))

const albumMeta = [
  { id: 25, title: 'Voces del Sur - En Vivo', slug: 'voces-del-sur-en-vivo', artist: 'Voces del Sur', genre_id: g('drama'), release_year: 2023, rating: 8.3, tracks: ['Andén 3', 'Río Abajo', 'Sin Miedo', 'La Espera', 'Horizonte', 'Vuelta a Casa'] },
  { id: 26, title: 'Ecos de Medianoche', slug: 'ecos-de-medianoche', artist: 'Nadia Cruz', genre_id: g('romance'), release_year: 2022, rating: 7.9, tracks: ['Medianoche', 'Piel', 'Sombra Azul', 'Caminos', 'Después de Ti'] },
  { id: 27, title: 'Ritmo Salvaje', slug: 'ritmo-salvaje', artist: 'Los Foráneos', genre_id: g('accion'), release_year: 2021, rating: 7.5, tracks: ['Motor', 'Calle Brava', 'Sin Freno', 'Ritmo Salvaje', 'Última Vuelta', 'Polvo'] },
  { id: 28, title: 'Constelaciones', slug: 'constelaciones', artist: 'Mar Abierto', genre_id: g('ciencia-ficcion'), release_year: 2024, rating: 8.7, tracks: ['Orión', 'Gravedad Cero', 'Satélite', 'Constelaciones', 'Aterrizaje'] },
  { id: 29, title: 'Bajo Fuego', slug: 'bajo-fuego', artist: 'Kilo 9', genre_id: g('suspenso'), release_year: 2020, rating: 7.3, tracks: ['Alerta', 'Bajo Fuego', 'Cuenta Regresiva', 'Retirada'] },
  { id: 30, title: 'Andén 12', slug: 'anden-12', artist: 'Andén 12', genre_id: g('comedia'), release_year: 2019, rating: 7.1, tracks: ['Tren de las 6', 'Boleto Doble', 'Andén 12', 'Última Parada', 'Vagón Vacío'] },
]

export const musicContents = albumMeta.map((meta) => ({
  id: meta.id,
  title: meta.title,
  slug: meta.slug,
  genre_id: meta.genre_id,
  release_year: meta.release_year,
  duration: null,
  rating: meta.rating,
  views_count: 4000 + meta.id * 137,
  description: `${meta.artist} — álbum completo.`,
}))

export const songsByContentId = Object.fromEntries(
  albumMeta.map((meta) => [
    meta.id,
    meta.tracks.map((title, i) => ({
      id: meta.id * 100 + i + 1,
      content_id: meta.id,
      title,
      artist: meta.artist,
      track_number: i + 1,
      duration: 150 + ((i * 37) % 120),
      views_count: Math.floor(Math.random() * 5000) + 500,
    })),
  ])
)

// ------------------------------------------------------------------
// Content unificado — misma forma que devolvería ContentController,
// con .genre y .series/.songs cargados como relaciones.
// ------------------------------------------------------------------
function toContent(base, type) {
  return {
    id: base.id,
    title: base.title,
    slug: base.slug,
    type,
    description: base.description,
    poster_url: poster(base.slug),
    backdrop_url: backdrop(base.slug),
    genre_id: base.genre_id,
    genre: genres.find((x) => x.id === base.genre_id),
    release_year: base.release_year,
    duration: base.duration,
    rating: base.rating,
    views_count: base.views_count,
    user_id: 1,
    creator: users[0],
    is_active: true,
    created_at: `${base.release_year}-01-15T00:00:00Z`,
    ...(type === 'serie' ? { series: seriesByContentId[base.id] } : {}),
    ...(type === 'music' ? { songs: songsByContentId[base.id] } : {}),
  }
}

export const contents = [
  ...movies.map((m) => toContent(m, 'movie')),
  ...seriesContents.map((s) => toContent(s, 'serie')),
  ...musicContents.map((m) => toContent(m, 'music')),
]

export const contentsBySlug = Object.fromEntries(contents.map((c) => [c.slug, c]))

export const collections = [
  {
    id: 1,
    name: 'Estrenos de la Semana',
    slug: 'estrenos-de-la-semana',
    content_types: null, // mixta
    description: 'Lo más nuevo del catálogo.',
    image_url: poster('col-estrenos'),
    banner_url: backdrop('col-estrenos'),
    creator: users[0],
    contents: ['el-ultimo-horizonte', 'estacion-cero', 'umbral', 'el-jardin-de-cristal', 'voces-del-sur-en-vivo'].map((s) => contentsBySlug[s]),
  },
  {
    id: 2,
    name: 'Clásicos Imprescindibles',
    slug: 'clasicos-imprescindibles',
    content_types: ['movie'],
    description: 'Historias que hay que ver al menos una vez.',
    image_url: poster('col-clasicos'),
    banner_url: backdrop('col-clasicos'),
    creator: users[0],
    contents: ['la-ultima-funcion', 'el-peso-del-agua', 'la-ruta-del-silencio', 'los-herederos'].map((s) => contentsBySlug[s]),
  },
  {
    id: 3,
    name: 'Maratón de Suspenso',
    slug: 'maraton-de-suspenso',
    content_types: ['movie'],
    description: 'Para ver con las luces apagadas.',
    image_url: poster('col-suspenso'),
    banner_url: backdrop('col-suspenso'),
    creator: users[0],
    contents: ['codigo-fantasma', 'fuga-nocturna', 'codigo-nocturno', 'la-casa-del-faro', 'antartida-7'].map((s) => contentsBySlug[s]),
  },
  {
    id: 4,
    name: 'Fantasía y Ciencia Ficción',
    slug: 'fantasia-y-ciencia-ficcion',
    content_types: ['movie'],
    description: 'Otros mundos, otras reglas.',
    image_url: poster('col-fantasia'),
    banner_url: backdrop('col-fantasia'),
    creator: users[0],
    contents: ['hijos-del-eclipse', 'reino-de-cenizas', 'estacion-cero', 'umbral', 'constelaciones'].map((s) => contentsBySlug[s]),
  },
  {
    id: 5,
    name: 'Lo Más Visto',
    slug: 'lo-mas-visto',
    content_types: null, // mixta
    description: 'Lo que toda la comunidad está viendo.',
    image_url: poster('col-top'),
    banner_url: backdrop('col-top'),
    creator: users[0],
    contents: [...contents].sort((a, b) => b.views_count - a.views_count).slice(0, 8),
  },
  {
    id: 6,
    name: 'Somos el mundo',
    slug: 'somos-el-mundo',
    content_types: ['movie'],
    description: 'Las mejores películas clásicas de todos los tiempos.',
    image_url: poster('col-somos-el-mundo'),
    banner_url: backdrop('col-somos-el-mundo'),
    creator: users[0],
    contents: ['la-ultima-funcion', 'el-peso-del-agua', 'la-ruta-del-silencio'].map((s) => contentsBySlug[s]),
  },
  {
    id: 7,
    name: 'Infantiles',
    slug: 'infantiles',
    content_types: ['movie'],
    description: 'Películas para disfrutar en familia.',
    image_url: poster('col-infantiles'),
    banner_url: backdrop('col-infantiles'),
    creator: users[0],
    contents: ['un-verano-cualquiera', 'motores-de-papel'].map((s) => contentsBySlug[s]),
  },
]

export const collectionsBySlug = Object.fromEntries(collections.map((c) => [c.slug, c]))

// ------------------------------------------------------------------
// Comentarios / ratings — mock ligero por content_id
// ------------------------------------------------------------------
const sampleComments = [
  'Excelente, la volvería a ver.',
  'El final me sorprendió totalmente.',
  'Buena, aunque el ritmo decae a la mitad.',
  'La fotografía es impresionante.',
  'Uno de los mejores estrenos del año.',
]

export const commentsByContentId = Object.fromEntries(
  contents.map((c, idx) => [
    c.id,
    sampleComments.slice(0, (idx % 3) + 1).map((text, i) => ({
      id: c.id * 10 + i,
      content_id: c.id,
      user: users[i % users.length],
      comment_text: text,
      is_approved: true,
      created_at: '2024-05-0' + ((i % 9) + 1) + 'T12:00:00Z',
      replies: [],
    })),
  ])
)

// Comentario pendiente de moderación, para verificar que la UI solo muestra
// los aprobados (contentService.getComments filtra por is_approved).
commentsByContentId[1].push({
  id: 19,
  content_id: 1,
  user: users[1],
  comment_text: 'Este comentario está pendiente de aprobación y no debería verse.',
  is_approved: false,
  created_at: '2024-05-09T12:00:00Z',
  replies: [],
})

// ------------------------------------------------------------------
// Valoraciones (ratings) — cantidad de votos simulada por content_id y
// la(s) valoración(es) que el usuario actual ya emitió (mutado en runtime
// por ratingService cuando USE_MOCKS = true).
// ------------------------------------------------------------------
export const mockRatingsCountByContentId = Object.fromEntries(contents.map((c) => [c.id, 20 + ((c.id * 7) % 180)]))
export const mockUserRatings = {}

// ------------------------------------------------------------------
// Estado "de sesión" mock para el usuario actual (favoritos / historial)
// ------------------------------------------------------------------
export const mockFavoriteSlugs = ['el-ultimo-horizonte', 'distrito-salvaje', 'hijos-del-eclipse', 'constelaciones']

export const mockWatchHistory = [
  { content_id: contentsBySlug['los-herederos'].id, content: contentsBySlug['los-herederos'], episode_id: seriesByContentId[18].seasons[0].episodes[2].id, episode: seriesByContentId[18].seasons[0].episodes[2], last_position: 1240, duration_watched: 1240, completed: false },
  { content_id: contentsBySlug['el-ultimo-horizonte'].id, content: contentsBySlug['el-ultimo-horizonte'], episode_id: null, episode: null, last_position: 4210, duration_watched: 4210, completed: false },
  { content_id: contentsBySlug['codigo-nocturno'].id, content: contentsBySlug['codigo-nocturno'], episode_id: seriesByContentId[21].seasons[0].episodes[0].id, episode: seriesByContentId[21].seasons[0].episodes[0], last_position: 2300, duration_watched: 2300, completed: true },
]

export const mockPlaylists = [
  {
    id: 1,
    user_id: 2,
    title: 'Para la noche',
    description: 'Suspenso y terror para maratonear.',
    is_public: true,
    items: ['codigo-fantasma', 'fuga-nocturna', 'la-casa-del-faro'].map((slug, i) => ({ id: i + 1, position: i, content: contentsBySlug[slug] })),
  },
  {
    id: 2,
    user_id: 2,
    title: 'Favoritas de siempre',
    description: '',
    is_public: false,
    items: ['la-ultima-funcion', 'el-jardin-de-cristal'].map((slug, i) => ({ id: i + 10, position: i, content: contentsBySlug[slug] })),
  },
  {
    id: 3,
    user_id: 2,
    kind: 'music',
    title: 'Para correr',
    description: '',
    is_public: false,
    items: [],
    songs: [songsByContentId[27][0], songsByContentId[27][3], songsByContentId[28][1]].map((song) => ({
      ...song,
      content: contentsBySlug[song.content_id === 27 ? 'ritmo-salvaje' : 'constelaciones'],
    })),
  },
]

export const mockSubtitles = [
  { id: 1, language: 'Español', format: 'srt', is_default: true },
  { id: 2, language: 'English', format: 'srt', is_default: false },
]

export const mockQualities = ['1080p', '720p', '480p']

// Anuncio de corte publicitario que devuelve GET /content/{slug}/ad en modo mock
export const mockAd = {
  id: 1,
  title: 'Mochila Premium',
  description: 'Mira todo el catálogo sin anuncios y en la máxima calidad.',
  media_type: 'video',
  media_url: 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4',
  target_url: 'https://example.com',
  cta_label: 'Más información',
  display_seconds: 8,
  skip_after_seconds: 5,
}
