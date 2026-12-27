<template>
  <ul class="episode-list">
    <li v-for="ep in episodes" :key="ep.id" class="episode" @click.capture="select($event, ep)">
      <router-link :to="{ name: 'Player', params: { slug: seriesSlug }, query: { episodio: ep.id } }" class="thumb">
        <img :src="ep.thumbnail_url" :alt="ep.title" loading="lazy" />
        <span class="play-icon"><PlayIcon size="18" /></span>
        <span class="duration">{{ formatClock(videoSeconds(ep)) }}</span>
      </router-link>
      <div class="body">
        <div class="head">
          <span class="num">{{ ep.episode_number }}.</span>
          <span class="title">{{ ep.title }}</span>
          <!-- Descargar o guardar en la cesta solo este episodio (solo con sesión) -->
          <div v-if="actions" class="episode-actions">
            <button
              type="button"
              class="episode-download"
              :title="downloadingId === ep.id ? 'Preparando…' : 'Descargar episodio'"
              :disabled="!!downloadingId"
              @click.stop="emit('download', ep)"
            >
              <DownloadIcon size="15" />
            </button>
            <AddToBasket compact :target="{ episode_id: ep.id }" @error="emit('error', $event)" />
          </div>
        </div>
        <p class="desc">{{ ep.description }}</p>
      </div>
    </li>
  </ul>
</template>

<script setup>
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import DownloadIcon from '@/components/ui/icons/DownloadIcon.vue'
import AddToBasket from '@/components/content/AddToBasket.vue'
import { formatClock, videoSeconds } from '@/utils/content'

const props = defineProps({
  episodes: { type: Array, required: true },
  seriesSlug: { type: String, required: true },
  // Emite "play" con el episodio en vez de ir a /ver (reproductor flotante)
  inline: { type: Boolean, default: false },
  // Muestra los botones de descargar y agregar a la cesta de cada episodio
  actions: { type: Boolean, default: false },
  // Episodio cuya descarga se está preparando (deshabilita los botones)
  downloadingId: { type: Number, default: null },
})
const emit = defineEmits(['play', 'download', 'error'])

function select(event, ep) {
  if (!props.inline || event.target.closest('.episode-actions')) return
  event.preventDefault()
  emit('play', ep)
}
</script>

<style scoped>
/* Rejilla de tarjetas: tantas columnas como quepan (mín. 220px cada una) */
.episode-list {
  list-style: none;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 1rem;
}

.episode {
  display: flex;
  flex-direction: column;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  overflow: hidden;
  transition: transform 0.15s ease, border-color 0.15s ease;
}

.episode:hover {
  transform: translateY(-2px);
  border-color: var(--text-faint);
}

.thumb {
  position: relative;
  aspect-ratio: 16 / 9;
  overflow: hidden;
  display: block;
}

.body {
  padding: 0.6rem 0.75rem 0.8rem;
}

.thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.play-icon {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.25);
  color: #fff;
  opacity: 0;
  transition: opacity 0.15s ease;
}

.thumb:hover .play-icon {
  opacity: 1;
}

.duration {
  position: absolute;
  bottom: 0.3rem;
  right: 0.4rem;
  background: rgba(0, 0, 0, 0.75);
  color: var(--text);
  font-size: 0.68rem;
  font-weight: 700;
  padding: 0.1rem 0.35rem;
  border-radius: 4px;
}

.head {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-weight: 700;
  font-size: 0.92rem;
}

.num {
  color: var(--text-faint);
}

.title {
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.episode-actions {
  display: flex;
  gap: 0.3rem;
  margin-left: auto;
  flex-shrink: 0;
}

.episode-download {
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  border: 1px solid var(--border);
  border-radius: 50%;
  background: transparent;
  color: var(--text-dim);
}

.episode-download:hover:not(:disabled) {
  color: var(--text);
  border-color: var(--text-dim);
}

.episode-download:disabled {
  opacity: 0.5;
}

.desc {
  margin-top: 0.3rem;
  font-size: 0.83rem;
  color: var(--text-dim);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

/* En móvil, dos tarjetas por fila */
@media (max-width: 560px) {
  .episode-list {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.7rem;
  }

  .head {
    font-size: 0.85rem;
  }

  .desc {
    font-size: 0.78rem;
  }
}
</style>
