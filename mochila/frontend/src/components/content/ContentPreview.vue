<!-- @author yoandev -->
<template>
  <article v-if="content" class="preview">
    <div class="hero">
      <img v-if="image" :src="image" :alt="content.title" />
      <span class="badge badge-accent hero-type">{{ typeLabel(content.type) }}</span>
    </div>

    <h2>{{ content.title }}</h2>
    <p class="meta-line">{{ meta }}</p>
    <RatingStars :value="content.rating" />

    <div class="actions">
      <button v-if="isMusic" type="button" class="btn btn-primary" :disabled="!hasTracks" @click="playAlbum">
        <PlayIcon size="18" /> Reproducir álbum
      </button>
      <button
        v-else-if="isFile && auth.isAuthenticated"
        type="button"
        class="btn btn-primary"
        :disabled="!!downloadStage"
        @click="download"
      >
        <DownloadIcon size="18" /> {{ downloadLabel }}
      </button>
      <button v-else-if="!isFile" type="button" class="btn btn-primary" :disabled="starting" @click="playVideo(episode?.id)">
        <PlayIcon size="18" /> {{ playLabel }}
      </button>
      <button
        v-if="auth.isAuthenticated"
        type="button"
        class="btn btn-outline"
        :aria-pressed="isFavorite"
        :disabled="savingFavorite"
        @click="toggleFavorite"
      >
        <HeartIcon :filled="isFavorite" size="18" /> {{ isFavorite ? 'En favoritos' : 'Agregar a favoritos' }}
      </button>
    </div>
    <p v-if="actionError" class="action-error" role="alert">{{ actionError }}</p>
    <p v-if="isMusic && !hasTracks" class="hint">Este álbum aún no tiene canciones para reproducir.</p>
    <p v-if="content.type === 'archive' && content.archive_password" class="hint">
      Contraseña del archivo: <code>{{ content.archive_password }}</code>
    </p>

    <p v-if="content.description" class="description">{{ content.description }}</p>

    <section v-if="seasons.length" class="episodes">
      <SeasonTabs v-model="activeSeasonId" :seasons="seasons" />
      <EpisodeList
        v-if="activeSeason"
        :episodes="activeSeason.episodes"
        :series-slug="content.slug"
        inline
        @play="(ep) => playVideo(ep.id)"
      />
    </section>
  </article>

  <div v-else-if="loading" class="loading" role="status" aria-label="Cargando el título">
    <Skeleton height="clamp(160px, 32vw, 300px)" radius="var(--radius-md)" />
    <Skeleton width="55%" height="1.8rem" />
    <Skeleton width="35%" />
    <Skeleton height="4rem" />
  </div>

  <div v-else class="empty-state">
    <h3>No pudimos cargar este título</h3>
    <button type="button" class="btn btn-outline retry" @click="load">Reintentar</button>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import HeartIcon from '@/components/ui/icons/HeartIcon.vue'
import DownloadIcon from '@/components/ui/icons/DownloadIcon.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import RatingStars from '@/components/content/RatingStars.vue'
import SeasonTabs from '@/components/content/SeasonTabs.vue'
import EpisodeList from '@/components/content/EpisodeList.vue'
import { contentService } from '@/services/contentService'
import { seriesService } from '@/services/seriesService'
import { songService } from '@/services/songService'
import { userService } from '@/services/userService'
import { downloadErrorMessage, openDownloadUrl } from '@/services/downloadService'
import { useAuthStore } from '@/stores/auth'
import { useMusicStore, isPlayableTrack } from '@/stores/music'
import { usePlayerStore } from '@/stores/player'
import { count, typeLabel, formatDuration, formatFileSize, isMusicType, isFileType } from '@/utils/content'

const props = defineProps({
  slug: { type: String, required: true },
  type: { type: String, required: true },
  // Episodio del historial: abre su temporada y es el que reproduce el botón principal
  episode: { type: Object, default: null },
})
const emit = defineEmits(['favorite-changed', 'play'])

const auth = useAuthStore()
const music = useMusicStore()
const player = usePlayerStore()

const content = ref(null)
const songs = ref([])
const loading = ref(true)
const activeSeasonId = ref(null)
const isFavorite = ref(false)
const savingFavorite = ref(false)
const starting = ref(false)
// '' | 'verifying' (prueba anti-robot) | 'preparing' (pidiendo el enlace)
const downloadStage = ref('')
const actionError = ref('')

const isMusic = computed(() => isMusicType(content.value?.type))
const isFile = computed(() => isFileType(content.value?.type))
const hasTracks = computed(() => songs.value.some(isPlayableTrack))
const image = computed(() => content.value?.backdrop_url || content.value?.poster_url)
const seasons = computed(() => content.value?.series?.seasons || [])
const activeSeason = computed(() => seasons.value.find((s) => s.id === activeSeasonId.value))
const episodeSeason = computed(() => seasons.value.find((s) => s.episodes?.some((e) => e.id === props.episode?.id)))

const meta = computed(() => {
  const c = content.value
  const file = c.media_files?.[0]
  return [
    c.release_year,
    c.genre?.name,
    formatDuration(c.duration),
    c.series && count(c.series.total_seasons, 'temporada'),
    c.series && count(c.series.total_episodes, 'episodio'),
    isMusic.value && `${songs.value.length} canción(es)`,
    isFile.value && file?.file_format?.toUpperCase(),
    isFile.value && formatFileSize(file?.file_size),
  ]
    .filter(Boolean)
    .join(' · ')
})

const playLabel = computed(() => {
  if (starting.value) return 'Abriendo…'
  if (!episodeSeason.value) return 'Ver ahora'
  return `Ver T${episodeSeason.value.season_number}, episodio ${props.episode.episode_number}`
})

const downloadLabel = computed(
  () => ({ verifying: 'Verificando que no eres un robot…', preparing: 'Preparando…' })[downloadStage.value] || 'Descargar',
)

async function load() {
  loading.value = true
  try {
    const service = props.type === 'serie' ? seriesService : contentService
    const { data } = await service.getBySlug(props.slug)
    // Álbum: las canciones (con sus archivos) vienen de /songs/{slug}
    if (isMusicType(data.type)) songs.value = (await songService.getBySlug(props.slug)).data.songs || []
    content.value = data
    activeSeasonId.value = (episodeSeason.value || seasons.value[0])?.id ?? null
    // Sin la lista de favoritos la ficha sigue siendo útil
    isFavorite.value = (await userService.listFavoriteSlugs().catch(() => [])).includes(data.slug)
  } catch {
    content.value = null
  } finally {
    loading.value = false
  }
}

// El video se abre en la ventana flotante: al emitir "play" el popup se cierra
async function playVideo(episodeId) {
  actionError.value = ''
  starting.value = true
  try {
    await player.open(props.slug, episodeId ?? null)
    player.requestPlay()
    emit('play')
  } catch {
    actionError.value = 'No se pudo abrir el video. Inténtalo de nuevo.'
  } finally {
    starting.value = false
  }
}

function playAlbum() {
  music.playQueue(
    songs.value.map((song) => ({ song, album: content.value })),
    0,
  )
  emit('play')
}

async function toggleFavorite() {
  actionError.value = ''
  savingFavorite.value = true
  try {
    isFavorite.value = (await userService.toggleFavorite(props.slug)).isFavorite
    emit('favorite-changed')
  } catch {
    actionError.value = 'No se pudo actualizar tus favoritos.'
  } finally {
    savingFavorite.value = false
  }
}

async function download() {
  actionError.value = ''
  try {
    const { data } = await contentService.getDownloadLink(content.value.id, {
      onStage: (stage) => (downloadStage.value = stage),
    })
    await openDownloadUrl(data.url)
  } catch (err) {
    actionError.value = downloadErrorMessage(err)
  } finally {
    downloadStage.value = ''
  }
}

onMounted(load)
</script>

<style scoped>
.hero {
  position: relative;
  height: clamp(160px, 32vw, 300px);
  border-radius: var(--radius-md);
  overflow: hidden;
  background: var(--surface);
  margin-bottom: 1rem;
}

.hero img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.hero-type {
  position: absolute;
  left: 0.7rem;
  bottom: 0.7rem;
}

h2 {
  font-size: clamp(1.4rem, 3vw, 1.9rem);
  line-height: 1.2;
  text-wrap: balance;
  overflow-wrap: anywhere;
}

.meta-line {
  color: var(--text-dim);
  font-size: 0.9rem;
  font-weight: 600;
  margin: 0.4rem 0 0.5rem;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8rem;
  margin-top: 1.1rem;
}

.action-error {
  margin-top: 0.6rem;
  font-size: 0.85rem;
  color: var(--danger);
}

.hint {
  margin-top: 0.8rem;
  font-size: 0.85rem;
  color: var(--text-dim);
}

.hint code {
  font-weight: 700;
  color: var(--text);
  user-select: all;
}

.description {
  margin-top: 1.2rem;
  max-width: 70ch;
  line-height: 1.65;
  color: var(--text-dim);
}

.episodes {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  margin-top: 1.8rem;
}

.loading {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
}

.retry {
  margin-top: 1rem;
}

@media (max-width: 480px) {
  .actions .btn {
    flex: 1 1 100%;
  }
}
</style>
