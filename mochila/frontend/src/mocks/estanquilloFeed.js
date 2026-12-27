// Feed del Estanquillo (estanquillo.cubava.cu) simulado para el modo demo:
// en producción aquí se leería el RSS/JSON del sitio real (libros en PDF y
// EPUB con sus portadas). El sitio no es accesible desde el entorno de
// desarrollo, así que se replican sus títulos con sinopsis y portadas
// generadas (la vista /estanquillo las pinta con el estilo de portada del
// feed). Los libros subidos por el Panel de Control y por el explorador
// Mochila Offline se suman a esta lista en la vista.

export const estanquilloFeed = [
  {
    id: 'feed-1',
    title: 'Versos Sencillos',
    author: 'José Martí',
    format: 'PDF',
    size: 1840000,
    year: 1891,
    pages: 96,
    cover: null,
    synopsis: 'La poesía más conocida de José Martí: versos breves, claros y profundamente humanos, escritos durante su exilio en Nueva York.',
    excerpt:
      'Yo sueño con los ojos abiertos; / yo he visto, sin creerlo aún, / a un rayo de sol tendido / sobre un jardín de jazmín…\n\nLos versos de Versos Sencillos nacen de la sencillez: poemas que caben en una mano y viajan de generación en generación.',
    source: 'feed',
    added_at: '2026-01-04',
  },
  {
    id: 'feed-2',
    title: 'El Flamboyán Rojo',
    author: 'Juan Carlos Díaz',
    format: 'PDF',
    size: 3800000,
    year: 2019,
    pages: 214,
    cover: null,
    synopsis: 'Novela coral ambientada en un pueblo del oriente cubano donde el flamboyán de la plaza central guarda todos los secretos de la familia Valdés.',
    excerpt:
      'Cada junio el flamboyán encendía la plaza y con él volvían las historias que el abuelo había jurado olvidar. Este año, sin embargo, llegó una carta sin remitente.\n\nUna novela sobre la memoria, el pueblo y las cosas que se dicen en voz baja bajo el árbol más grande.',
    source: 'feed',
    added_at: '2026-01-05',
  },
  {
    id: 'feed-3',
    title: 'Casa Vieja',
    author: 'María Lilia García',
    format: 'EPUB',
    size: 2600000,
    year: 2021,
    pages: 180,
    cover: null,
    synopsis: 'Tres generaciones de mujeres regresan a la casa de la calle Trocadero para venderla y descubren que la casa se resiste a ser vendida.',
    excerpt:
      'La casa tenía llaves para todo menos para el olvido. Cuando Ampara cruzó por última vez el umbral, entendió que quien se va siempre deja una parte de sí colgada del pasillo.\n\nRetrato familiar lleno de humor y de silencios.',
    source: 'feed',
    added_at: '2026-01-06',
  },
  {
    id: 'feed-4',
    title: 'Los Palenques',
    author: 'Pedro Pérez Sarduy',
    format: 'PDF',
    size: 5100000,
    year: 2017,
    pages: 246,
    cover: null,
    synopsis: 'Crónica novelada de las comunidades cimarronas del siglo XVII en el Camagüey: resistencia, libertad y fundación de nuevos pueblos.',
    excerpt:
      'Más allá del río empezaba otro mundo, uno que los mapas no se atrevían a dibujar. Allí los antiguos esclavos levantaron casas, siembras y una libertad que nadie podía reclamar en su nombre.\n\nUna historia de resistencia contada con rigor y emoción.',
    source: 'feed',
    added_at: '2026-01-07',
  },
  {
    id: 'feed-5',
    title: 'Sóngoro Cosongo',
    author: 'Nicolás Guillén',
    format: 'PDF',
    size: 1450000,
    year: 1931,
    pages: 72,
    cover: null,
    synopsis: 'Poema-sinónimo y poemas negros, la obra que hizo de Guillén el gran cantor de la identidad afrocubana.',
    excerpt:
      'Sóngoro cosongo, / bembé en lengua Congo…\n\nLa música del bembé entra en el verso y lo transforma: ritmo, ironía y orgullo en una sola voz.',
    source: 'feed',
    added_at: '2026-01-08',
  },
  {
    id: 'feed-6',
    title: 'El siglo de las luces',
    author: 'Alejo Carpentier',
    format: 'EPUB',
    size: 4200000,
    year: 1962,
    pages: 320,
    cover: null,
    synopsis: 'La Revolución francesa vista desde La Habana: José Francisco, Victoire y Gertrudis viven el tumulto de una época que promete el mundo entero.',
    excerpt:
      'La hoguera de la Concordia iluminó por primera vez la bahía, y con la luz llegó el rumor de que en París ya no había reyes.\n\nCarpentier narra el «estruendo» de una época con la prosa magnífica que lo consagró.',
    source: 'feed',
    added_at: '2026-01-09',
  },
  {
    id: 'feed-7',
    title: 'La ciudad bajo la luna',
    author: 'Dora Elida Fernández',
    format: 'EPUB',
    size: 2900000,
    year: 2020,
    pages: 198,
    cover: null,
    synopsis: 'Relatos breves sobre la vida nocturna de una ciudad costera: taxistas, músicos y guardias que se encuentran cuando todos duermen.',
    excerpt:
      'A las tres de la mañana la ciudad cambia de manos. Los que quedan despiertos saben que la calle entonces les pertenece.\n\nDoce relatos para leer de madrugada.',
    source: 'feed',
    added_at: '2026-01-10',
  },
  {
    id: 'feed-8',
    title: 'Biografía de un cimarrón',
    author: 'Miguel Barnet',
    format: 'PDF',
    size: 3300000,
    year: 1966,
    pages: 154,
    cover: null,
    synopsis: 'La autobiografía de Esteban Montejo, esclavo huido y veterano de la Guerra de Independencia, reconstruida en testimonio directo.',
    excerpt:
      'Yo me escapé a los dieciséis años, que fue cuando me di cuenta de que la libertad no te la daban: te la quitaban.\n\nUna novela-testimonio imprescindible de la literatura cubana.',
    source: 'feed',
    added_at: '2026-01-11',
  },
]

// Audiolibros del feed (el reproductor propio vive en /estanquillo)
export const estanquilloAudiobooks = [
  {
    id: 'feed-ab-1',
    title: 'Versos Sencillos (audiolibro)',
    author: 'José Martí',
    format: 'M4B',
    size: 24800000,
    duration: 1450,
    cover: null,
    synopsis: 'Lectura íntegra de Versos Sencillos narrada para el Estanquillo.',
    source: 'feed',
    added_at: '2026-01-12',
  },
  {
    id: 'feed-ab-2',
    title: 'Cartas desde el Oriente',
    author: 'Raquel Camargo',
    format: 'MP3',
    size: 51200000,
    duration: 3620,
    cover: null,
    synopsis: 'Audiolibro original del Estanquillo: cartas imaginarias entre dos hermanas separadas por la emigración.',
    source: 'feed',
    added_at: '2026-01-13',
  },
]
