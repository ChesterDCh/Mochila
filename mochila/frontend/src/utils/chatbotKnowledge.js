// Base de conocimiento del chatbot de ayuda. Cada entrada se elige si el
// mensaje del visitante contiene suficientes palabras clave (ver findAnswer);
// si ninguna alcanza el umbral, el widget ofrece escribir a soporte por correo.
// Las palabras clave van en minúsculas y sin tildes, igual que normalize().
export const FAQ = [
  {
    keywords: ['registr', 'crear cuenta', 'cuenta nueva', 'darme de alta', 'suscrib'],
    answer: 'Puedes crear una cuenta gratis desde "Registrarse" en la parte superior, o entrando a /registro. Solo necesitas tu nombre, correo y una contraseña.',
    link: { to: '/registro', label: 'Ir al registro' },
  },
  {
    keywords: ['iniciar sesion', 'login', 'entrar', 'acceder', 'loguear', 'no puedo entrar'],
    answer: 'Para iniciar sesión usa el botón "Iniciar sesión" del encabezado con tu correo y contraseña.',
    link: { to: '/login', label: 'Iniciar sesión' },
  },
  {
    keywords: ['contrasena', 'password', 'clave', 'olvide'],
    answer: 'Si recuerdas tu contraseña actual, puedes cambiarla en "Mi cuenta". Si la olvidaste, un administrador puede restablecerla y te llegará una contraseña temporal por correo: escríbenos desde aquí mismo.',
    link: { to: '/mi-cuenta', label: 'Mi cuenta' },
  },
  {
    keywords: ['eliminar cuenta', 'borrar cuenta', 'darme de baja', 'cerrar cuenta'],
    answer: 'Puedes eliminar tu cuenta desde "Mi cuenta". Ten en cuenta que esta acción no se puede deshacer.',
    link: { to: '/mi-cuenta', label: 'Mi cuenta' },
  },
  {
    keywords: ['perfil', 'mi cuenta', 'cambiar nombre', 'cambiar correo', 'datos'],
    answer: 'En "Mi cuenta" puedes editar tu nombre, correo y contraseña.',
    link: { to: '/mi-cuenta', label: 'Mi cuenta' },
  },
  {
    general: true,
    keywords: ['pelicula', 'cine', 'film'],
    answer: 'Todas las películas están en la sección "Películas". Puedes filtrarlas por género o usar el buscador del encabezado.',
    link: { to: '/peliculas', label: 'Ver películas' },
  },
  {
    general: true,
    keywords: ['serie', 'temporada', 'episodio', 'capitulo'],
    answer: 'Las series están en la sección "Series". Al abrir una serie verás sus temporadas y episodios para reproducirlos.',
    link: { to: '/series', label: 'Ver series' },
  },
  {
    general: true,
    keywords: ['musica', 'cancion', 'album', 'artista', 'mp3', 'video musical'],
    answer: 'La música está en la sección "Música": abre un álbum y pulsa "Reproducir álbum" o cualquier canción. La música sigue sonando mientras navegas; los videos musicales se abren en el reproductor de video.',
    link: { to: '/musica', label: 'Ver música' },
  },
  {
    keywords: ['radio', 'en vivo', 'emisora'],
    answer: 'Tenemos una radio en vivo que emite música las 24 horas. Entra a la sección "Radio" y pulsa reproducir.',
    link: { to: '/radio', label: 'Escuchar la radio' },
  },
  {
    keywords: ['buscar', 'busqueda', 'encontrar', 'no encuentro'],
    answer: 'Usa la lupa del encabezado para buscar por título. También puedes navegar por géneros desde el pie de página.',
    link: { to: '/buscar', label: 'Buscar' },
  },
  {
    general: true,
    keywords: ['genero', 'categoria', 'accion', 'comedia', 'drama', 'terror'],
    answer: 'Puedes explorar el catálogo por género desde los enlaces del pie de página o desde el filtro de cada sección.',
  },
  {
    keywords: ['coleccion'],
    answer: 'Las colecciones son selecciones de contenido preparadas por nuestro equipo. Las verás en "Colecciones".',
    link: { to: '/colecciones', label: 'Ver colecciones' },
  },
  {
    keywords: ['favorito', 'mi lista', 'corazon', 'guardado'],
    answer: 'Al pulsar "Agregar a favoritos" (♡) en una película, serie o álbum, el título se guarda en tu perfil, en la pestaña "Favoritos". Para armar listas propias usa "Mis listas".',
    link: { to: '/mi-cuenta', label: 'Ir a mi perfil' },
  },
  {
    keywords: ['playlist', 'lista de reproduccion', 'mis listas', 'guardar', 'lista de musica'],
    answer: 'Con tu cuenta puedes crear listas de películas y series, y listas de música propias: en un álbum pulsa "+" junto a una canción para guardarla. Las ves y reordenas en "Mis listas".',
    link: { to: '/mis-playlists', label: 'Mis listas' },
  },
  {
    keywords: ['descarg', 'offline', 'bajar'],
    answer: 'Las películas se pueden descargar estando con la sesión iniciada: abre la ficha de la película y pulsa "Descargar". En las series se descarga en un ZIP la temporada seleccionada. El enlace de descarga es temporal.',
  },
  {
    keywords: ['subtitulo', 'idioma', 'audio'],
    answer: 'Si el contenido tiene subtítulos, puedes activarlos y cambiar de idioma desde el reproductor, en el botón de subtítulos (CC).',
  },
  {
    keywords: ['no carga', 'no reproduce', 'error', 'se traba', 'lento', 'buffer', 'no funciona'],
    answer: 'Si un video no carga, prueba a recargar la página, revisar tu conexión o usar otro navegador. Si el problema sigue, escríbenos indicando qué contenido intentabas ver.',
  },
  {
    keywords: ['valorar', 'valoracion', 'estrellas', 'puntuar', 'calificar'],
    answer: 'Con la sesión iniciada puedes valorar cualquier contenido con estrellas desde su ficha. Puedes cambiar o quitar tu valoración cuando quieras.',
  },
  {
    keywords: ['comentar', 'comentario', 'opinion'],
    answer: 'Puedes comentar desde la ficha de cada contenido con la sesión iniciada. Los comentarios se publican después de ser revisados por un moderador.',
  },
  {
    keywords: ['precio', 'pagar', 'pago', 'cuesta', 'gratis', 'costo', 'plan'],
    answer: 'Mochila es gratuito: solo necesitas crear una cuenta para acceder a funciones como tus listas, valoraciones o descargas.',
  },
]

export const GREETING_KEYWORDS = ['hola', 'buenas', 'buenos dias', 'buenas tardes', 'buenas noches', 'hey', 'saludos']
export const THANKS_KEYWORDS = ['gracias', 'genial', 'perfecto', 'listo', 'ok']
export const CONTACT_KEYWORDS = ['soporte', 'humano', 'persona real', 'agente', 'contactar', 'contacto', 'hablar con']

export function normalize(text) {
  return text
    .toLowerCase()
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/[^a-z0-9ñ\s]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

const includesAny = (text, keywords) => keywords.some((k) => text.includes(k))

// Devuelve { type: 'greeting' | 'thanks' | 'contact' | 'answer' | 'unknown', entry? }
export function findAnswer(message) {
  const text = normalize(message)
  if (!text) return { type: 'unknown' }

  if (includesAny(text, CONTACT_KEYWORDS)) return { type: 'contact' }

  let best = null
  let bestScore = 0
  for (const entry of FAQ) {
    // Las frases de varias palabras pesan más que una sola raíz suelta, y las
    // secciones generales (películas, series...) pierden los empates frente a
    // dudas concretas: "¿cómo descargo una película?" es sobre descargas.
    const matched = entry.keywords.reduce((acc, k) => (text.includes(k) ? acc + k.split(' ').length : acc), 0)
    const score = matched && entry.general ? matched - 0.5 : matched
    if (score > bestScore) {
      best = entry
      bestScore = score
    }
  }
  if (best) return { type: 'answer', entry: best }

  const words = text.split(' ')
  if (words.length <= 4 && includesAny(text, GREETING_KEYWORDS)) return { type: 'greeting' }
  if (words.length <= 4 && includesAny(text, THANKS_KEYWORDS)) return { type: 'thanks' }

  return { type: 'unknown' }
}
