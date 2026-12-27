<template>
  <div class="tv-page container">
    <div class="page-header tv-head">
      <div>
        <h1>Televisión en vivo</h1>
        <p>Canales en directo desde <a href="https://teveo.cu/live/video" target="_blank" rel="noopener">teveo.cu</a>.</p>
      </div>
      <span class="tv-live-pill"><span class="dot" /> EN VIVO</span>
    </div>

    <div class="tv-layout">
      <!-- Reproductor tipo televisor -->
      <section class="tv-screen">
        <div class="tv-frame">
          <div class="tv-frame-top">
            <span class="tv-brand">MOCHILA TV</span>
            <span class="tv-channel-name">{{ current?.name || 'Selecciona un canal' }}</span>
          </div>

          <div class="tv-video">
            <iframe
              v-if="current"
              :key="current.id"
              :src="current.embed"
              :title="current.name"
              class="tv-iframe"
              allow="autoplay; fullscreen; picture-in-picture"
              allowfullscreen
              referrerpolicy="no-referrer-when-downgrade"
            />
            <div v-else class="tv-empty">
              <GlyphIcon name="tv" :size="56" />
              <p>Elige un canal para comenzar</p>
            </div>
          </div>

          <div class="tv-frame-bottom">
            <span class="tv-now">Ahora: {{ current?.name || '—' }}</span>
            <span class="tv-hint">Usa la lista para cambiar de canal</span>
          </div>
        </div>

        <div v-if="current" class="tv-info">
          <h2>{{ current.name }}</h2>
          <p>{{ current.description }}</p>
          <a class="tv-open" :href="current.page" target="_blank" rel="noopener">Abrir en teveo.cu ↗</a>
        </div>
      </section>

      <!-- Lista de canales (playlist) -->
      <aside class="tv-list" aria-label="Canales">
        <div class="tv-list-head">
          <h3>Canales</h3>
          <span class="tv-count">{{ channels.length }}</span>
        </div>

        <p v-if="loading" class="tv-note">Cargando canales…</p>
        <p v-else-if="feedError" class="tv-note">{{ feedError }}</p>

        <button
          v-for="(ch, index) in channels"
          :key="ch.id"
          type="button"
          class="tv-channel"
          :class="{ active: current?.id === ch.id }"
          @click="select(index)"
        >
          <span class="tv-num">{{ index + 1 }}</span>
          <span class="tv-ch-body">
            <strong>{{ ch.name }}</strong>
            <small>{{ ch.description }}</small>
          </span>
          <span class="tv-ch-live"><span class="dot" />EN VIVO</span>
        </button>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'

// Canales conocidos del feed https://teveo.cu/live/video (respaldo offline/CORS).
const FALLBACK = [
  {
    id: 'd8wmFxA7rPfyctms',
    name: 'Canal Caribe',
    description: 'Canal informativo de la Televisión Cubana.',
    page: 'https://teveo.cu/live/video/d8wmFxA7rPfyctms',
    embed: 'https://teveo.cu/live/video/d8wmFxA7rPfyctms',
  },
  {
    id: 'G9bkUAyaJDwyJh5S',
    name: 'Cubavisión',
    description: 'Canal matriz de la Televisión Cubana con alcance nacional.',
    page: 'https://teveo.cu/live/video/G9bkUAyaJDwyJh5S',
    embed: 'https://teveo.cu/live/video/G9bkUAyaJDwyJh5S',
  },
  {
    id: 'AKDdWvMTYzfsfnNJ',
    name: 'Cubavisión Internacional',
    description: 'Se transmite vía satélite hacia el mundo desde La Habana, 24 horas.',
    page: 'https://teveo.cu/live/video/AKDdWvMTYzfsfnNJ',
    embed: 'https://teveo.cu/live/video/AKDdWvMTYzfsfnNJ',
  },
  {
    id: 'ubXyE5z29hgjJHSH',
    name: 'Multivisión',
    description: 'Canal Multivisión.',
    page: 'https://teveo.cu/live/video/ubXyE5z29hgjJHSH',
    embed: 'https://teveo.cu/live/video/ubXyE5z29hgjJHSH',
  },
  {
    id: 'zeZmyVqvdkR4GWRu',
    name: 'Tele Rebelde',
    description: 'Canal de los deportes en Cuba.',
    page: 'https://teveo.cu/live/video/zeZmyVqvdkR4GWRu',
    embed: 'https://teveo.cu/live/video/zeZmyVqvdkR4GWRu',
  },
]

const channels = ref([...FALLBACK])
const current = ref(channels.value[0] || null)
const loading = ref(false)
const feedError = ref('')

function select(index) {
  current.value = channels.value[index] || null
}

function parseChannelsFromHtml(html) {
  const doc = new DOMParser().parseFromString(html, 'text/html')
  const links = [...doc.querySelectorAll('a[href*="/live/video/"]')]
  const seen = new Set()
  const out = []
  for (const a of links) {
    const href = a.getAttribute('href') || ''
    const m = href.match(/\/live\/video\/([A-Za-z0-9_-]+)/)
    if (!m) continue
    const id = m[1]
    if (seen.has(id)) continue
    // El nombre suele ir en el h5 cercano o en el texto del enlace
    const card = a.closest('div') || a.parentElement
    const name = card?.querySelector('h5, h4, h3')?.textContent?.trim() || a.textContent?.trim()
    if (!name || name.length < 2) continue
    seen.add(id)
    const page = `https://teveo.cu/live/video/${id}`
    const desc = card?.querySelector('p')?.textContent?.trim() || 'Canal en vivo en teveo.cu'
    out.push({ id, name, description: desc, page, embed: page })
  }
  return out
}

async function loadFeed() {
  loading.value = true
  feedError.value = ''
  try {
    // CORS puede bloquear la lectura directa desde el navegador; en ese caso
    // se mantiene la lista de respaldo (los mismos canales del feed).
    const res = await fetch('https://teveo.cu/live/video', { mode: 'cors' })
    if (!res.ok) throw new Error('feed no disponible')
    const html = await res.text()
    const parsed = parseChannelsFromHtml(html)
    if (parsed.length) {
      channels.value = parsed
      current.value = parsed[0]
    }
  } catch {
    // Respaldo local: la lista ya está cargada.
    feedError.value = 'Mostrando la lista de canales disponible.'
  } finally {
    loading.value = false
  }
}

onMounted(loadFeed)
</script>

<style scoped>
.tv-page {
  padding-bottom: 3rem;
}

.tv-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.tv-head a { color: var(--accent); }

.tv-live-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.45rem 0.9rem;
  border-radius: 999px;
  background: rgba(239, 68, 68, 0.14);
  color: #ef4444;
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.06em;
}

.tv-live-pill .dot,
.tv-ch-live .dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #ef4444;
  animation: tvpulse 1.4s ease-in-out infinite;
}

@keyframes tvpulse { 50% { opacity: 0.25; } }

.tv-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.7fr) minmax(280px, 0.9fr);
  gap: 1.4rem;
  align-items: start;
}

.tv-frame {
  background: #0a0a0f;
  border: 1px solid #2a2a35;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 18px 40px rgba(0,0,0,0.35);
}

.tv-frame-top,
.tv-frame-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.7rem 1rem;
  background: linear-gradient(180deg, #1a1a22, #111118);
  color: #d4d4dc;
  font-size: 0.78rem;
  font-weight: 700;
}

.tv-brand { color: #a78bfa; letter-spacing: 0.12em; }
.tv-channel-name { color: #fff; font-size: 0.86rem; }
.tv-now { color: #f3f4f6; }
.tv-hint { color: #8b8b98; font-weight: 600; }

.tv-video {
  aspect-ratio: 16 / 9;
  background: #000;
}

.tv-iframe {
  width: 100%;
  height: 100%;
  border: 0;
  display: block;
  background: #000;
}

.tv-empty {
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.8rem;
  color: #8b8b98;
}

.tv-info {
  padding: 1rem 0.2rem 0;
}

.tv-info h2 { font-size: 1.25rem; margin-bottom: 0.25rem; }
.tv-info p { color: var(--text-dim); font-size: 0.92rem; }
.tv-open { display: inline-block; margin-top: 0.6rem; color: var(--accent); font-weight: 700; font-size: 0.86rem; }

/* Lista */
.tv-list {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  overflow: hidden;
}

.tv-list-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.9rem 1rem;
  border-bottom: 1px solid var(--border);
}

.tv-list-head h3 { font-size: 1rem; }

.tv-count {
  min-width: 28px;
  padding: 0.15rem 0.55rem;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 0.78rem;
  font-weight: 800;
  text-align: center;
}

.tv-note { padding: 0.75rem 1rem; color: var(--text-faint); font-size: 0.82rem; }

.tv-channel {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  width: 100%;
  padding: 0.85rem 1rem;
  border: 0;
  border-bottom: 1px solid var(--border);
  background: transparent;
  color: var(--text);
  text-align: left;
  cursor: pointer;
}

.tv-channel:last-child { border-bottom: 0; }

.tv-channel:hover { background: var(--surface-hover); }

.tv-channel.active {
  background: var(--accent-soft);
  box-shadow: inset 3px 0 0 var(--accent);
}

.tv-num {
  width: 28px;
  height: 28px;
  display: grid;
  place-items: center;
  border-radius: 8px;
  background: var(--bg);
  color: var(--text-dim);
  font-size: 0.76rem;
  font-weight: 800;
  flex-shrink: 0;
}

.tv-channel.active .tv-num { background: var(--accent); color: #fff; }

.tv-ch-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 0.15rem; }
.tv-ch-body strong { font-size: 0.9rem; }
.tv-ch-body small { font-size: 0.74rem; color: var(--text-faint); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.tv-ch-live {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.64rem;
  font-weight: 800;
  color: #ef4444;
  flex-shrink: 0;
}

@media (max-width: 980px) {
  .tv-layout { grid-template-columns: 1fr; }
}
</style>
