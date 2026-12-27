<template>
  <div class="watch" :class="{ theater: player.theater, 'has-sidebar': hasSidebar }">
    <div class="watch-main">
      <!-- Aquí se coloca el reproductor global (GlobalPlayer); al salir de esta
           página sigue sonando en una ventana flotante, como en YouTube -->
      <div ref="playerSlot" class="watch-player" />

      <div v-if="content" class="watch-primary">
        <router-link :to="backTo" class="back-link">← Volver a la ficha</router-link>
        <h1>{{ content.title }}<span v-if="currentEpisode" class="ep-suffix"> — {{ currentEpisode.episode_number }}. {{ currentEpisode.title }}</span></h1>
        <div class="meta-row">
          <p class="meta">
            <span class="plays" title="Reproducciones"><PlayIcon size="20" />{{ formatViews(views) }}</span>
            <span v-if="content.release_year">· {{ content.release_year }}</span>
            <span v-if="content.genre">· {{ content.genre.name }}</span>
          </p>
          <LikeDislike :content-id="content.id" :episode-id="currentEpisode?.id ?? null" @change="onReactions" />
        </div>
        <p class="description">{{ currentEpisode?.description || content.description }}</p>
      </div>
    </div>

    <aside v-if="hasSidebar" class="watch-secondary">
      <h3>{{ content.title }}</h3>
      <SeasonTabs :seasons="content.series.seasons" v-model="activeSeasonId" />
      <ul class="ep-list">
        <li
          v-for="ep in activeSeason?.episodes || []"
          :key="ep.id"
          class="ep-item"
          :class="{ active: ep.id === currentEpisode?.id }"
          @click="player.playEpisode(ep)"
        >
          <div class="ep-thumb">
            <img :src="ep.thumbnail_url" :alt="ep.title" />
            <span v-if="videoSeconds(ep)" class="ep-duration">{{ formatClock(videoSeconds(ep)) }}</span>
            <span v-if="ep.id === currentEpisode?.id" class="ep-now">Reproduciendo</span>
            <!-- Barra roja de lo ya visto, como en YouTube -->
            <div v-if="player.watchedFraction(content.id, ep) > 0" class="ep-progress">
              <span :style="{ width: `${player.watchedFraction(content.id, ep) * 100}%` }" />
            </div>
          </div>
          <div class="ep-text">
            <p class="ep-title">{{ ep.episode_number }}. {{ ep.title }}</p>
            <p class="ep-meta">
              <span class="plays" title="Reproducciones"><PlayIcon size="16" />{{ formatViews(ep.views_count ?? 0) }}</span>
              <span> · {{ formatViews(ep.likes_count ?? 0) }} me gusta</span>
              <span v-if="ep.created_at"> · {{ formatTimeAgo(ep.created_at) }}</span>
            </p>
            <p v-if="ep.description" class="ep-desc">{{ ep.description }}</p>
          </div>
        </li>
      </ul>
    </aside>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import SeasonTabs from '@/components/content/SeasonTabs.vue'
import LikeDislike from '@/components/content/LikeDislike.vue'
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import { usePlayerStore } from '@/stores/player'
import { contentRoute, formatClock, formatTimeAgo, formatViews, videoSeconds, catalogCrumb } from '@/utils/content'
import { useBreadcrumbStore } from '@/stores/breadcrumb'

const props = defineProps({ slug: { type: String, required: true } })
const route = useRoute()
const router = useRouter()
const player = usePlayerStore()

const playerSlot = ref(null)
const activeSeasonId = ref(null)

// Mientras se carga otro contenido, el store aún tiene el anterior (o nada)
const content = computed(() => (player.slug === props.slug ? player.content : null))
const currentEpisode = computed(() => (content.value ? player.currentEpisode : null))
const hasSidebar = computed(() => content.value?.type === 'serie' && Boolean(content.value.series))
const activeSeason = computed(() => content.value?.series?.seasons.find((s) => s.id === activeSeasonId.value))
const views = computed(() => (currentEpisode.value || content.value)?.views_count ?? 0)
// El "Me gusta" del video actual se refleja también en la lista de la derecha
function onReactions({ likes }) {
  const video = currentEpisode.value || content.value
  if (video) video.likes_count = likes
}
const backTo = computed(() => contentRoute(content.value))

// La ruta cambia antes de desmontar esta vista: no reaccionar a la página siguiente
const isOwnRoute = () => route.name === 'Player' && route.params.slug === props.slug

async function load() {
  if (!isOwnRoute()) return
  const t = Number(route.query.t)
  await player.open(props.slug, Number(route.query.episodio) || null, t > 0 ? t : null)
  // Serie abierta sin ?episodio: la URL refleja el episodio elegido (el último visto)
  const ep = player.slug === props.slug && player.currentEpisode
  if (ep && isOwnRoute() && Number(route.query.episodio) !== ep.id) {
    router.replace({ query: { ...route.query, episodio: ep.id } })
  }
}

onMounted(() => {
  player.slotEl = playerSlot.value
  load()
})
onBeforeUnmount(() => {
  player.slotEl = null
  player.saveLocalProgress()
  // Solo pasa a la ventana flotante lo que llegó a reproducirse
  if (!player.started) player.close()
})
watch(() => [props.slug, route.query.episodio], load)
// La pestaña de temporada sigue al episodio en reproducción
watch(currentEpisode, (ep) => {
  const season = content.value?.series?.seasons.find((s) => s.episodes?.some((e) => e.id === ep?.id))
  activeSeasonId.value = season?.id ?? content.value?.series?.seasons?.[0]?.id ?? null
}, { immediate: true })

// Migas de pan: Inicio › catálogo › título (enlace a la ficha) › episodio
const breadcrumb = useBreadcrumbStore()
watch(
  [content, currentEpisode],
  ([c, ep]) => {
    if (!c) return
    breadcrumb.set(route.path, [
      catalogCrumb(c.type),
      { label: c.title, to: contentRoute(c) },
      ep ? { label: `${ep.episode_number}. ${ep.title}` } : { label: 'Reproduciendo' },
    ])
  },
  { immediate: true },
)
</script>

<style scoped>
.watch {
  --pad: var(--container-pad);
  --side-width: 400px;
  /* Ancho máximo para que el video quepa entero en pantalla sin hacer scroll */
  --player-max: max(640px, calc((100vh - var(--header-height) - 140px) * 16 / 9));
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 1.25rem 1.5rem;
  /* Mismo ancho y márgenes que el header (.container) */
  max-width: var(--container-max);
  margin: 0 auto;
  padding: 1.25rem var(--pad) 0;
}

/* Columna principal: video + información, centrados */
.watch-main {
  flex: 1 1 0;
  min-width: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1.25rem;
}

.watch-player,
.watch-primary {
  width: 100%;
  max-width: var(--player-max);
}

.watch-player:empty {
  aspect-ratio: 16 / 9;
  border-radius: 12px;
  background: #000;
}

.watch-player :deep(.vp) {
  border-radius: 12px;
}

.watch-secondary {
  flex: 0 0 var(--side-width);
  min-width: 0;
}

/* ---- Modo cine: el video ocupa todo el ancho sobre fondo negro ----
   .watch-main desaparece del layout y sus hijos pasan a ser elementos del
   flex padre: el video ocupa una fila entera y debajo van info + episodios.
   Es solo CSS, así que el reproductor no se vuelve a montar al alternar. */
.watch.theater {
  max-width: none;
  padding: 0;
}

.watch.theater .watch-main {
  display: contents;
}

.watch.theater .watch-player {
  flex: 0 0 100%;
  max-width: none;
  background: #000;
}

.watch.theater .watch-player :deep(.vp) {
  border-radius: 0;
}

.watch.theater .watch-primary {
  flex: 1 1 0;
  min-width: 0;
  /* Centrada en el espacio libre a la izquierda de los episodios */
  margin-inline: auto;
  padding-left: var(--pad);
  max-width: calc(var(--player-max) + var(--pad));
}

.watch.theater .watch-secondary {
  padding-right: var(--pad);
}

.watch.theater:not(.has-sidebar) .watch-primary {
  padding-right: var(--pad);
}

/* ---- Información ---- */
.back-link {
  display: inline-block;
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text-dim);
  margin-bottom: 0.5rem;
}

.back-link:hover {
  color: var(--accent);
}

.watch-primary h1 {
  font-size: clamp(1.1rem, 2vw, 1.4rem);
  line-height: 1.3;
}

.ep-suffix {
  color: var(--text-dim);
  font-weight: 600;
}

.meta-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem 1rem;
  margin-top: 0.6rem;
}

.meta {
  display: flex;
  gap: 0.4rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text-faint);
}

.description {
  margin-top: 0.8rem;
  padding: 0.9rem 1rem;
  background: var(--surface);
  border-radius: var(--radius-md);
  color: var(--text-dim);
  line-height: 1.6;
  white-space: pre-line;
}

/* ---- Lista de episodios ---- */
.watch-secondary h3 {
  font-size: 1rem;
  margin-bottom: 0.8rem;
}

.ep-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  margin-top: 0.8rem;
}

.ep-item {
  display: grid;
  grid-template-columns: 168px 1fr;
  gap: 0.6rem;
  padding: 0.3rem;
  border-radius: var(--radius-sm);
  cursor: pointer;
}

.ep-item:hover {
  background: var(--surface-hover);
}

.ep-item.active {
  background: var(--surface);
}

.ep-thumb {
  position: relative;
  border-radius: 8px;
  overflow: hidden;
}

.ep-thumb img {
  width: 100%;
  aspect-ratio: 16 / 9;
  object-fit: cover;
  border-radius: 8px;
  display: block;
}

.ep-duration,
.ep-now {
  position: absolute;
  bottom: 4px;
  font-size: 0.7rem;
  font-weight: 700;
  padding: 1px 5px;
  border-radius: 4px;
  background: rgba(0, 0, 0, 0.8);
  color: #fff;
}

.ep-duration {
  right: 4px;
}

.ep-now {
  left: 4px;
  background: var(--accent);
  color: #000;
}

.ep-progress {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 4px;
  background: rgba(255, 255, 255, 0.35);
}

.ep-progress span {
  display: block;
  height: 100%;
  background: #f03;
}

/* Las etiquetas suben para no tapar la barra */
.ep-thumb:has(.ep-progress) .ep-duration,
.ep-thumb:has(.ep-progress) .ep-now {
  bottom: 8px;
}

.plays {
  display: inline-flex;
  align-items: center;
  gap: 0.15rem;
  vertical-align: middle;
}

.ep-meta {
  font-size: 0.75rem;
  color: var(--text-faint);
  margin-top: 0.2rem;
}

.ep-title {
  font-size: 0.85rem;
  font-weight: 700;
  line-height: 1.3;
}

.ep-desc {
  font-size: 0.75rem;
  color: var(--text-faint);
  margin-top: 0.25rem;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

@media (max-width: 1100px) {
  .watch {
    flex-direction: column;
    align-items: stretch;
  }

  .watch.theater .watch-primary,
  .watch.theater .watch-secondary {
    flex: 0 0 auto;
    margin-inline: 0;
    max-width: none;
    padding-inline: var(--pad);
  }

  .watch-main,
  .watch-secondary,
  .watch.theater .watch-player {
    flex: 0 0 auto;
  }
}
</style>
