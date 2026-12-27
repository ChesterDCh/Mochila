import { defineStore } from 'pinia'
import { collections as staticCollections, contentsBySlug, genres, users } from '@/mocks/data'
import { formatFileSize } from '@/utils/content'

// ------------------------------------------------------------------
// Mochila Offline (modo demostración, sin backend): el árbol de carpetas
// del "FTP" con las categorías de la mochila (Aplicaciones, Estanquillo,
// De mi terruño…), las subidas de la cuenta Gestor y la INTELIGENCIA por
// extensión: cada archivo subido aparece en la sección de la plataforma
// que corresponde a su formato (PDF → Estanquillo, MP3 → Música,
// MP4 → Películas/Colecciones/Series, APK → Documentos…).
// Se guarda en localStorage; la Home, los catálogos y el detalle leen
// de aquí a través del store del Panel de Control (stores/admin.js).
// ------------------------------------------------------------------
const STORAGE_KEY = 'mochila_offline'
const ID_BASE = 500000

// ---- Inteligencia por extensión -------------------------------------
const KIND_BY_EXT = {
  apk: 'app',
  pdf: 'book',
  epub: 'book',
  mobi: 'book',
  fb2: 'book',
  djvu: 'book',
  azw3: 'book',
  cbz: 'book',
  cbr: 'book',
  mp3: 'audio',
  flac: 'audio',
  m4a: 'audio',
  ogg: 'audio',
  wav: 'audio',
  aac: 'audio',
  m4b: 'audiobook',
  mp4: 'video',
  mkv: 'video',
  avi: 'video',
  mov: 'video',
  webm: 'video',
  wmv: 'video',
  zip: 'archive',
  rar: 'archive',
  '7z': 'archive',
  tar: 'archive',
  gz: 'archive',
  doc: 'doc',
  docx: 'doc',
  odt: 'doc',
  rtf: 'doc',
  ppt: 'doc',
  pptx: 'doc',
  xls: 'doc',
  xlsx: 'doc',
  txt: 'doc',
  srt: 'subtitle',
  vtt: 'subtitle',
  jpg: 'image',
  jpeg: 'image',
  png: 'image',
  webp: 'image',
  gif: 'image',
  bmp: 'image',
}

// Sección de la plataforma donde se muestra cada tipo de archivo
const SECTION_BY_KIND = {
  app: { label: 'Documentos', type: 'document', route: { name: 'Documents' } },
  doc: { label: 'Documentos', type: 'document', route: { name: 'Documents' } },
  archive: { label: 'Archivos', type: 'archive', route: { name: 'Archives' } },
  video: { label: 'Películas y Colecciones', type: 'movie', route: { name: 'Collections' } },
  audio: { label: 'Música (álbumes y discografías)', type: 'music', route: { name: 'Music' } },
  audiobook: { label: 'Estanquillo · Audiolibros', route: { name: 'Estanquillo' } },
  book: { label: 'Estanquillo · Libros', route: { name: 'Estanquillo' } },
  subtitle: { label: 'Subtítulos', route: null },
  image: { label: 'Imágenes', route: null },
  other: { label: 'Solo en el explorador', route: null },
}

export function extOf(name) {
  const parts = String(name || '').split('.')
  return parts.length > 1 ? parts.pop().toLowerCase() : ''
}

export function kindOf(name) {
  return KIND_BY_EXT[extOf(name)] || 'other'
}

export function sectionOf(name) {
  return SECTION_BY_KIND[kindOf(name)] || SECTION_BY_KIND.other
}

// ---- Utilidades -----------------------------------------------------
function slugify(text) {
  return (
    String(text || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/(^-|-$)/g, '') || 'sin-titulo'
  )
}

// Id estable por nodo: se deriva del id del archivo/carpeta, así las
// altas y bajas no renumeran el contenido ya publicado.
function hashId(str) {
  let h = 2166136261
  for (let i = 0; i < String(str).length; i++) {
    h ^= String(str).charCodeAt(i)
    h = Math.imul(h, 16777619)
  }
  return ID_BASE + (Math.abs(h) % 900000)
}

const stripExt = (name) => String(name).replace(/\.[^.]+$/, '')
const stripTrack = (name) => stripExt(name).replace(/^\d{1,2}\s*[-._)\]]\s*/, '').trim()

// "Autor - Título" → [autor, título] (si no hay separador, sin autor)
function splitArtist(text) {
  const clean = stripExt(String(text || '')).trim()
  const idx = clean.indexOf(' - ')
  if (idx > 0) return [clean.slice(0, idx).trim(), clean.slice(idx + 3).trim()]
  return ['Desconocido', clean]
}

function seasonNumber(name) {
  const m = String(name).match(/(?:temporada|season|temp)\s*[-.]?\s*(\d+)/i)
  return m ? Number(m[1]) : 1
}

// "Callejones T1E02 - Grietas.mp4" → { num: 2, title: 'Grietas' }
function parseEpisode(name) {
  const clean = stripExt(name)
  let m = clean.match(/T\d+E(\d+)\s*[-–:]?\s*(.*)$/i) || clean.match(/(?:episodio|ep)\s*(\d+)\s*[-–:]?\s*(.*)$/i)
  if (m) return { num: Number(m[1]), title: (m[2] || '').trim() || clean }
  m = clean.match(/(\d{1,2})\s*[-._]\s*(.+)$/)
  if (m) return { num: Number(m[1]), title: m[2].trim() }
  return { num: null, title: clean }
}

const poster = (seed) => `https://picsum.photos/seed/${seed}/400/600`
const backdrop = (seed) => `https://picsum.photos/seed/${seed}-bd/1600/900`
const yearOf = (date) => Number(String(date || '').slice(0, 4)) || new Date().getFullYear()
const ratingOf = (id) => 6.4 + (Math.abs(id) % 26) / 10
const viewsOf = (id) => 300 + (Math.abs(id) % 9000)

// ---- Semilla del árbol (las categorías de la mochila) ---------------
function f(id, name, children, date = '2026-01-12') {
  return { id, name, type: 'folder', date, children }
}

function file(id, name, size, date = '2026-01-12', extra = {}) {
  return { id, name, type: 'file', ext: extOf(name), size, date, ...extra }
}

function seedTree() {
  return [
    f('root', 'mochila', [
      f('aplicaciones', 'Aplicaciones', [
        file('app-1', 'Reproductor Mochila 2.1.apk', 12400000, '2026-02-02'),
        file('app-2', 'Lodox Retro Arcade.apk', 48200000, '2026-01-18'),
        file('app-3', 'Calculadora Escolar.apk', 3100000, '2025-11-30'),
      ]),
      f('terruno', 'De mi terruño', [
        f('album-1', 'Voces del Campo - Parranda y Son', [
          file('a1-1', '01 - La Cuajada.mp3', 7800000, '2025-09-14'),
          file('a1-2', '02 - Parranda Vieja.mp3', 8100000, '2025-09-14'),
          file('a1-3', '03 - El Solar.mp3', 6900000, '2025-09-15'),
          file('a1-4', '04 - Nostalgia.mp3', 9200000, '2025-09-15'),
        ]),
        f('album-2', 'Los Paisanos - Discografía 1998', [
          file('a2-1', '01 - Camino de Luna.mp3', 7100000, '2025-10-02'),
          file('a2-2', '02 - Fiesta Grande.mp3', 8600000, '2025-10-02'),
        ]),
      ]),
      f('educacion', 'Educación para Todos', [
        file('ed-1', 'Matemática Secundaria - Lección 1.mp4', 184000000, '2026-01-08'),
        file('ed-2', 'Física - Movimiento Rectilíneo.mp4', 156000000, '2026-01-09'),
        file('ed-3', 'Programación Básica.pdf', 4300000, '2025-12-20'),
        file('ed-4', 'Algebra - Formulario.pdf', 1200000, '2025-12-21'),
      ]),
      f('estanquillo', 'Estanquillo', [
        f('estan-libros', 'Libros', [
          file('bk-1', 'Juan Carlos Díaz - El Flamboyán Rojo.pdf', 3800000, '2026-01-05'),
          file('bk-2', 'María Lilia García - Casa Vieja.epub', 2600000, '2026-01-06'),
          file('bk-3', 'Pedro Pérez Sarduy - Los Palenques.pdf', 5100000, '2026-01-07'),
        ]),
        f('estan-audio', 'Audiolibros', [
          file('ab-1', 'Juan René Betancourt - Orígenes.m4b', 42000000, '2026-01-10', { duration: 3180 }),
          file('ab-2', 'Estanquillo - La Vida de Celia.m4b', 36500000, '2026-01-11', { duration: 2715 }),
        ]),
      ]),
      f('lodox', 'Ludox', [
        file('lx-1', 'Lodox Kart.apk', 52000000, '2026-02-14'),
        file('lx-2', 'Damas Cubanas.apk', 6400000, '2026-02-14'),
      ]),
      f('cuba', 'Me Dicen Cuba', [
        f('novelas', 'Novelas Finalizadas', [
          file('nv-1', 'La Rosa de Pantaleón EP01.mp4', 210000000, '2026-02-20'),
          file('nv-2', 'La Rosa de Pantaleón EP02.mp4', 205000000, '2026-02-21'),
          file('nv-3', 'La Rosa de Pantaleón EP03.mp4', 212000000, '2026-02-22'),
        ]),
        f('cortos', 'Cortometrajes', [
          file('ct-1', 'El Son del Río.mp4', 96000000, '2026-02-25'),
          file('ct-2', 'Bicicleta Amarilla.mp4', 84000000, '2026-02-26'),
        ]),
      ]),
      f('mundo', 'Somos el Mundo', [
        f('callejones', 'Callejones', [
          f('cj-t1', 'Temporada 1', [
            file('cj-1-1', 'Callejones T1E01 - El umbral.mp4', 170000000, '2026-03-01'),
            file('cj-1-2', 'Callejones T1E02 - Grietas.mp4', 168000000, '2026-03-02'),
            file('cj-1-3', 'Callejones T1E03 - Punto de quiebre.mp4', 172000000, '2026-03-03'),
            file('cj-1-4', 'Callejones T1E04 - Sin retorno.mp4', 165000000, '2026-03-04'),
          ]),
          f('cj-t2', 'Temporada 2', [
            file('cj-2-1', 'Callejones T2E01 - La señal.mp4', 175000000, '2026-03-10'),
            file('cj-2-2', 'Callejones T2E02 - Fuego cruzado.mp4', 171000000, '2026-03-11'),
          ]),
        ]),
      ]),
      f('utilisimo', 'Utilísimo', [
        file('ut-1', 'Herramientas Mochila.zip', 24800000, '2026-01-30'),
        file('ut-2', 'Guía del Usuario.pdf', 2100000, '2026-01-30'),
        file('ut-3', 'Manual de Instalación.docx', 860000, '2026-01-31'),
      ]),
    ]),
  ]
}

function findNode(nodes, id) {
  for (const node of nodes) {
    if (node.id === id) return node
    if (node.children) {
      const hit = findNode(node.children, id)
      if (hit) return hit
    }
  }
  return null
}

function removeFrom(nodes, id) {
  const idx = nodes.findIndex((n) => n.id === id)
  if (idx >= 0) {
    const [removed] = nodes.splice(idx, 1)
    return removed || true
  }
  for (const n of nodes) {
    if (n.children) {
      const got = removeFrom(n.children, id)
      if (got) return got
    }
  }
  return null
}

const ROOT_IMMUTABLE = new Set(['root', 'aplicaciones', 'terruno', 'educacion', 'estanquillo', 'lodox', 'cuba', 'mundo', 'utilisimo'])
function isProtected(id) {
  return ROOT_IMMUTABLE.has(id)
}

function loadState() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) return { tree: seedTree(), revision: 0 }
    const saved = JSON.parse(raw)
    if (!Array.isArray(saved.tree) || !saved.tree.length) return { tree: seedTree(), revision: 0 }
    return { tree: saved.tree, revision: 0 }
  } catch {
    return { tree: seedTree(), revision: 0 }
  }
}

// ---- Derivación: del árbol a las secciones de la plataforma ----------
function buildDerived(root, stamp) {
  const contents = []
  const collections = []
  const books = []
  const audiobooks = []
  const usedSlugs = new Set(Object.keys(contentsBySlug))
  const usedColSlugs = new Set(staticCollections.map((c) => c.slug))
  const drama = genres.find((g) => g.slug === 'drama') || genres[0]
  const romance = genres.find((g) => g.slug === 'romance') || genres[0]
  const documentary = genres.find((g) => g.slug === 'documental') || genres[0]

  function uniqueSlug(base, used) {
    let slug = base
    let n = 0
    while (used.has(slug)) slug = `${base}-${++n}`
    used.add(slug)
    return slug
  }

  function baseFields(id, title, slug, type, genre, node, extra = {}) {
    return {
      id,
      title,
      slug,
      type,
      description: extra.description || '',
      poster_url: poster(slug),
      backdrop_url: backdrop(slug),
      genre_id: genre.id,
      genre,
      release_year: yearOf(node?.date),
      duration: null,
      rating: ratingOf(id),
      views_count: viewsOf(id),
      downloads_count: 0,
      user_id: users[0].id,
      creator: users[0],
      is_active: true,
      created_at: `${yearOf(node?.date)}-06-15T00:00:00Z`,
      source: 'offline',
      ...extra,
    }
  }

  const isSeasonFolder = (name) => /^(temporada|season|temp)\s*[-.]?\s*\d+/i.test(String(name).trim())
  const videoOf = (n) => kindOf(n.name) === 'video'

  function visit(folder, path) {
    const kids = folder.children || []
    const dirs = kids.filter((n) => n.type === 'folder')
    const files = kids.filter((n) => n.type === 'file')
    const here = [...path, folder.name]
    const inAudioBookDir = here.some((p) => /audiolibro/i.test(p))

    // -- Audiolibros --------------------------------------------------
    const abFiles = files.filter((n) => kindOf(n.name) === 'audiobook' || (kindOf(n.name) === 'audio' && inAudioBookDir))
    for (const n of abFiles) {
      const [author, title] = splitArtist(n.name)
      audiobooks.push({
        id: hashId(n.id),
        title,
        author,
        format: extOf(n.name).toUpperCase(),
        duration: n.duration || Math.max(300, Math.round((n.size || 3e7) / 16000)),
        size: n.size || 0,
        date: n.date,
        source: 'offline',
        path: here.join(' / '),
        node_id: n.id,
      })
    }

    // -- Álbumes y discografías (MP3/FLAC agrupados por carpeta) -------
    const audioFiles = files.filter((n) => kindOf(n.name) === 'audio' && !inAudioBookDir)
    if (audioFiles.length) {
      const [artist, albumTitle] = splitArtist(folder.name)
      const cid = hashId(`${folder.id}:album`)
      const slug = uniqueSlug(slugify(albumTitle), usedSlugs)
      const songs = audioFiles.map((n, i) => ({
        id: hashId(`${n.id}:song`),
        content_id: cid,
        title: stripTrack(n.name),
        artist,
        track_number: i + 1,
        duration: Math.max(60, Math.round((n.size || 5e6) / 16000)),
        views_count: viewsOf(hashId(`${n.id}:v`)),
      }))
      contents.push(
        baseFields(cid, albumTitle, slug, 'music', romance, folder, {
          description: `${songs.length} canciones de ${artist} — subido desde Mochila Offline (${here.join(' / ')}).`,
          songs,
          artist,
        }),
      )
    }

    // -- Libros (PDF, EPUB…) → sección Estanquillo --------------------
    for (const n of files.filter((x) => kindOf(x.name) === 'book')) {
      const [author, title] = splitArtist(n.name)
      books.push({
        id: hashId(n.id),
        title,
        author,
        format: extOf(n.name).toUpperCase(),
        size: n.size || 0,
        date: n.date,
        source: 'offline',
        path: here.join(' / '),
        node_id: n.id,
        synopsis: '',
      })
    }

    // -- Video: series por temporadas o colecciones -------------------
    // Una carpeta "Temporada N" no genera su propia colección: sus
    // episodios cuelgan de la serie que se crea en la carpeta padre.
    const isSeason = isSeasonFolder(folder.name)
    const videoFiles = files.filter(videoOf)
    const seasonDirs = dirs.filter((d) => isSeasonFolder(d.name) && (d.children || []).some(videoOf))
    if (seasonDirs.length && !isSeason && folder.id !== 'root') {
      const cid = hashId(`${folder.id}:serie`)
      const title = folder.name
      const slug = uniqueSlug(slugify(title), usedSlugs)
      const seasons = seasonDirs
        .map((d) => ({ dir: d, num: seasonNumber(d.name) }))
        .sort((a, b) => a.num - b.num)
        .map(({ dir, num }) => {
          const seasonId = hashId(`${dir.id}:season`)
          const episodes = (dir.children || [])
            .filter(videoOf)
            .map((v) => ({ node: v, ep: parseEpisode(v.name) }))
            .sort((a, b) => (a.ep.num ?? 99) - (b.ep.num ?? 99) || a.node.name.localeCompare(b.node.name))
            .map(({ node, ep }, i) => ({
              id: hashId(`${node.id}:ep`),
              season_id: seasonId,
              episode_number: ep.num ?? i + 1,
              title: ep.title,
              description: `${title} — episodio subido desde Mochila Offline.`,
              thumbnail_url: backdrop(`${slug}-e${ep.num ?? i + 1}`),
              duration: 40 + (i % 4) * 3,
              views_count: viewsOf(hashId(`${node.id}:ev`)),
            }))
          return {
            id: seasonId,
            series_id: cid,
            season_number: num,
            title: `Temporada ${num}`,
            description: `Temporada ${num} de ${title}.`,
            poster_url: poster(`${slug}-s${num}`),
            episodes,
          }
        })
      const totalEpisodes = seasons.reduce((n, s) => n + s.episodes.length, 0)
      const serie = baseFields(cid, title, slug, 'serie', drama, folder, {
        description: `${totalEpisodes} episodios en ${seasons.length} temporada(s) subidos desde Mochila Offline.`,
        series: { id: cid, content_id: cid, total_seasons: seasons.length, total_episodes: totalEpisodes, seasons },
      })
      contents.push(serie)
      collections.push({
        id: hashId(`${folder.id}:col`),
        name: title,
        slug: uniqueSlug(slugify(title), usedColSlugs),
        content_types: ['serie'],
        description: `Los capítulos de ${title} subidos desde Mochila Offline.`,
        image_url: serie.poster_url,
        banner_url: serie.backdrop_url,
        creator: users[0],
        contents: [serie],
        source: 'offline',
      })
    } else if (videoFiles.length && !isSeason) {
      const movies = videoFiles.map((n) => {
        const title = stripExt(n.name)
        const slug = uniqueSlug(slugify(title), usedSlugs)
        return baseFields(hashId(n.id), title, slug, 'movie', drama, n, {
          description: `Video subido desde Mochila Offline (${here.join(' / ')}).`,
        })
      })
      contents.push(...movies)
      collections.push({
        id: hashId(`${folder.id}:col`),
        name: folder.name,
        slug: uniqueSlug(slugify(folder.name), usedColSlugs),
        content_types: ['movie'],
        description: `${movies.length} video(s) subidos desde Mochila Offline (${here.join(' / ')}).`,
        image_url: movies[0].poster_url,
        banner_url: movies[0].backdrop_url,
        creator: users[0],
        contents: movies,
        source: 'offline',
      })
    }

    // -- APK, documentos y compactados -------------------------------
    for (const n of files) {
      const kind = kindOf(n.name)
      if (kind !== 'app' && kind !== 'doc' && kind !== 'archive') continue
      const title = stripExt(n.name)
      const slug = uniqueSlug(slugify(title), usedSlugs)
      contents.push(
        baseFields(hashId(n.id), title, slug, kind === 'archive' ? 'archive' : 'document', documentary, n, {
          description: `${extOf(n.name).toUpperCase()} · ${formatFileSize(n.size)} — subido desde Mochila Offline (${folder.name}).`,
        }),
      )
    }

    for (const d of dirs) visit(d, here)
  }

  visit(root, [])
  return { stamp, contents, collections, books, audiobooks }
}

export const useOfflineStore = defineStore('offline', {
  state: () => loadState(),

  getters: {
    root(state) {
      return state.tree[0] || null
    },

    // Contenido derivado: lo que se sube por el FTP aparece en las
    // secciones de la plataforma acorde a su extensión.
    derived(state) {
      const stamp = state.revision
      if (!state.tree.length) return { stamp, contents: [], collections: [], books: [], audiobooks: [] }
      return buildDerived(state.tree[0], stamp)
    },

    derivedContents(state) {
      void state.revision
      return this.derived.contents
    },

    derivedCollections(state) {
      void state.revision
      return this.derived.collections
    },

    books(state) {
      void state.revision
      return this.derived.books
    },

    audiobooks(state) {
      void state.revision
      return this.derived.audiobooks
    },
  },

  actions: {
    persist() {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ tree: this.tree }))
      } catch {
        /* almacenamiento no disponible */
      }
    },

    find(id) {
      return findNode(this.tree, id)
    },

    // Ruta (breadcrumb) hasta un nodo: [{ id, name }]
    pathOf(id) {
      const path = []
      const walk = (nodes) => {
        for (const node of nodes) {
          path.push({ id: node.id, name: node.name })
          if (node.id === id) return true
          if (node.children && walk(node.children)) return true
          path.pop()
        }
        return false
      }
      walk(this.tree)
      return path
    },

    // Subida desde el explorador: registra los archivos en la carpeta
    // actual y devuelve el resumen (nombre → sección de destino).
    uploadFiles(folderId, fileList) {
      const folder = findNode(this.tree, folderId) || this.tree[0]
      if (!folder || folder.type !== 'folder') return []
      if (!Array.isArray(folder.children)) folder.children = []
      const added = []
      const taken = new Set(folder.children.map((n) => n.name))
      let n = 0
      for (const raw of fileList) {
        const original = raw.name || `archivo-${++n}`
        let name = original
        let dup = 1
        while (taken.has(name)) {
          const dot = original.lastIndexOf('.')
          name = dot > 0 ? `${original.slice(0, dot)} (${++dup})${original.slice(dot)}` : `${original} (${++dup})`
        }
        taken.add(name)
        const node = file(`up-${Date.now()}-${n++}`, name, raw.size || 0, new Date().toISOString().slice(0, 10))
        folder.children.push(node)
        added.push({ id: node.id, name, kind: kindOf(name), section: sectionOf(name) })
      }
      this.revision++
      this.persist()
      return added
    },

    createFolder(parentId, name) {
      const parent = findNode(this.tree, parentId) || this.tree[0]
      if (!parent || parent.type !== 'folder') return null
      if (!Array.isArray(parent.children)) parent.children = []
      const clean = String(name || '').trim() || 'Nueva carpeta'
      let final = clean
      let dup = 1
      while (parent.children.some((c) => c.name === final)) final = `${clean} (${++dup})`
      const node = { id: `dir-${Date.now()}`, name: final, type: 'folder', date: new Date().toISOString().slice(0, 10), children: [] }
      parent.children.push(node)
      this.revision++
      this.persist()
      return node
    },

    removeNode(id) {
      if (isProtected(id)) return false
      const removed = removeFrom(this.tree, id)
      if (removed) {
        this.revision++
        this.persist()
      }
      return !!removed
    },

    renameNode(id, name) {
      const node = findNode(this.tree, id)
      const clean = String(name || '').trim()
      if (!node || !clean || isProtected(id)) return false
      node.name = clean
      node.ext = node.type === 'file' ? extOf(clean) : node.ext
      this.revision++
      this.persist()
      return true
    },

    moveNode(id, targetFolderId) {
      if (isProtected(id)) return false
      const target = findNode(this.tree, targetFolderId)
      if (!target || target.type !== 'folder') return false
      if (id === targetFolderId) return false
      const node = findNode(this.tree, id)
      if (!node) return false
      // No mover una carpeta dentro de sí misma
      const isDescendant = (parent, needleId) => {
        for (const c of parent.children || []) {
          if (c.id === needleId) return true
          if (c.type === 'folder' && isDescendant(c, needleId)) return true
        }
        return false
      }
      if (node.type === 'folder' && isDescendant(node, targetFolderId)) return false
      const removed = removeFrom(this.tree, id)
      if (!removed || removed === true) return false
      if (!Array.isArray(target.children)) target.children = []
      // evitar nombres duplicados en destino
      let finalName = removed.name
      let dup = 1
      while (target.children.some((c) => c.name === finalName)) {
        const base = removed.name
        const dot = base.lastIndexOf('.')
        finalName = dot > 0 ? `${base.slice(0, dot)} (${++dup})${base.slice(dot)}` : `${base} (${++dup})`
      }
      removed.name = finalName
      target.children.push(removed)
      this.revision++
      this.persist()
      return true
    },

    // Restaura el árbol de fábrica (borra las subidas de la demo)
    resetTree() {
      this.tree = seedTree()
      this.revision++
      this.persist()
    },
  },
})
