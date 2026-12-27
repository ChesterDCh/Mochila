<template>
  <div v-if="content">
    <section class="backdrop">
      <img :src="content.backdrop_url" :alt="content.title" />
      <div class="fade" />
    </section>

    <div class="container detail-grid">
      <img :src="content.poster_url" :alt="content.title" class="poster" />

      <div class="info">
        <span class="badge badge-accent">Serie</span>
        <h1>{{ content.title }}</h1>
        <p class="meta-line">
          <span>{{ content.release_year }}</span>
          <span v-if="content.series">· {{ content.series.total_seasons }} temporadas</span>
          <span v-if="content.series">· {{ content.series.total_episodes }} episodios</span>
          <span v-if="content.genre">· {{ content.genre.name }}</span>
        </p>
        <RatingStars :value="content.rating" />

        <!-- Valorar, marcar favoritos y descargar son solo para usuarios con sesión:
             al invitado ni se le muestran, para no confundirlo -->
        <div v-if="auth.isAuthenticated" class="user-rating">
          <span class="label">Tu valoración:</span>
          <RatingStars :value="myRating || 0" interactive :show-value="false" @rate="rate" />
          <button v-if="myRating" type="button" class="link-btn" @click="clearRating">Quitar</button>
        </div>

        <p class="description">{{ content.description }}</p>

        <div class="actions">
          <router-link
            v-if="firstEpisode"
            :to="{ name: 'Player', params: { slug: content.slug }, query: { episodio: firstEpisode.id } }"
            class="btn btn-primary"
          >
            <PlayIcon size="18" /> Ver primer episodio
          </router-link>
          <button v-if="auth.isAuthenticated" type="button" class="btn btn-outline" @click="toggleFavorite">
            <HeartIcon :filled="isFavorite" size="18" /> {{ isFavorite ? 'En favoritos' : 'Agregar a favoritos' }}
          </button>
          <button
            v-if="auth.isAuthenticated && activeSeason"
            type="button"
            class="btn btn-outline"
            :disabled="!!downloadStage"
            @click="download"
          >
            <DownloadIcon size="18" />
            {{ downloadStage === 'verifying' ? 'Verificando que no eres un robot…' : downloadStage ? 'Preparando…' : `Descargar T${activeSeason.season_number}` }}
          </button>
          <AddToBasket
            v-if="auth.isAuthenticated && activeSeason"
            :key="activeSeason.id"
            :target="{ season_id: activeSeason.id }"
            @error="downloadError = $event"
          />
        </div>
        <p v-if="downloadError" class="download-error">{{ downloadError }}</p>
      </div>
    </div>

    <div class="container episodes-section" v-if="content.series">
      <div class="section-title">
        <h2>Temporadas</h2>
      </div>
      <SeasonTabs :seasons="content.series.seasons" v-model="activeSeasonId" />
      <div v-if="activeSeason" class="season-heading">
        <span class="season-series">{{ content.title }}</span>
        <h3>
          Temporada {{ activeSeason.season_number }}
          <template v-if="activeSeason.title && activeSeason.title !== `Temporada ${activeSeason.season_number}`">
            · {{ activeSeason.title }}
          </template>
        </h3>
      </div>
      <p v-if="episodeError" class="download-error episode-error">{{ episodeError }}</p>
      <EpisodeList
        v-if="activeSeason"
        :episodes="activeSeason.episodes"
        :series-slug="content.slug"
        :actions="auth.isAuthenticated"
        :downloading-id="downloadingEpisodeId"
        @download="downloadEpisode"
        @error="episodeError = $event"
      />
    </div>

    <div class="container" style="padding-top: 1rem">
      <ContentRow v-if="related.length" title="Más como esto" :items="related" />
    </div>

    <div class="container comments-wrap">
      <CommentSection
        :comments="comments"
        :total="commentsTotal"
        v-model:current-page="commentsPage"
        :last-page="commentsLastPage"
        @add="addComment"
      />
    </div>
  </div>
  <div v-else-if="!loading" class="container empty-state">
    <h3>No encontramos esta serie</h3>
    <router-link to="/" class="btn btn-outline" style="margin-top: 1rem">Volver al inicio</router-link>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import HeartIcon from '@/components/ui/icons/HeartIcon.vue'
import DownloadIcon from '@/components/ui/icons/DownloadIcon.vue'
import RatingStars from '@/components/content/RatingStars.vue'
import SeasonTabs from '@/components/content/SeasonTabs.vue'
import EpisodeList from '@/components/content/EpisodeList.vue'
import ContentRow from '@/components/content/ContentRow.vue'
import CommentSection from '@/components/content/CommentSection.vue'
import AddToBasket from '@/components/content/AddToBasket.vue'
import { seriesService } from '@/services/seriesService'
import { downloadErrorMessage, openDownloadUrl } from '@/services/downloadService'
import { contentService } from '@/services/contentService'
import { userService } from '@/services/userService'
import { ratingService } from '@/services/ratingService'
import { useAuthStore } from '@/stores/auth'
import { notifyCommentPendingApproval } from '@/utils/alerts'
import { useRoute } from 'vue-router'
import { useBreadcrumbStore } from '@/stores/breadcrumb'
import { catalogCrumb } from '@/utils/content'

const props = defineProps({ slug: { type: String, required: true } })

const auth = useAuthStore()
const content = ref(null)
const loading = ref(true)
const activeSeasonId = ref(null)
const comments = ref([])
const commentsTotal = ref(0)
const commentsPage = ref(1)
const commentsLastPage = ref(1)
const related = ref([])
const isFavorite = ref(false)
const myRating = ref(null)
// '' | 'verifying' (prueba anti-robot) | 'preparing' (pidiendo el enlace)
const downloadStage = ref('')
const downloadError = ref('')
// Descarga de un episodio suelto (el error se muestra junto a la lista)
const downloadingEpisodeId = ref(null)
const episodeError = ref('')

const activeSeason = computed(() => content.value?.series?.seasons.find((s) => s.id === activeSeasonId.value))
const firstEpisode = computed(() => content.value?.series?.seasons?.[0]?.episodes?.[0])

async function loadComments() {
  const { data } = await contentService.getComments(content.value.id, { page: commentsPage.value })
  comments.value = data.data
  commentsTotal.value = data.total
  commentsLastPage.value = data.last_page
}

async function load() {
  loading.value = true
  content.value = null
  downloadError.value = ''
  episodeError.value = ''
  try {
    const { data } = await seriesService.getBySlug(props.slug)
    content.value = data
    activeSeasonId.value = data.series?.seasons?.[0]?.id ?? null

    commentsPage.value = 1
    await loadComments()

    const { data: browseData } = await contentService.browse({ type: 'serie', genreSlug: data.genre?.slug })
    related.value = browseData.data.filter((c) => c.id !== data.id).slice(0, 12)

    const favSlugs = await userService.listFavoriteSlugs()
    isFavorite.value = favSlugs.includes(data.slug)

    myRating.value = auth.isAuthenticated ? (await ratingService.getMyRating(data.id)).data : null
  } finally {
    loading.value = false
  }
}

async function toggleFavorite() {
  const { isFavorite: fav } = await userService.toggleFavorite(props.slug)
  isFavorite.value = fav
}

// Descarga la temporada seleccionada en las pestañas como un ZIP. Igual que
// en ContentDetail: el backend devuelve una URL firmada y relativa; en la app
// móvil se completa con el origen del API y se abre en el navegador del sistema.
async function download() {
  downloadError.value = ''
  try {
    const { data } = await seriesService.getSeasonDownloadLink(activeSeasonId.value, {
      onStage: (stage) => (downloadStage.value = stage),
    })
    await openDownloadUrl(data.url)
  } catch (err) {
    downloadError.value = downloadErrorMessage(err)
  } finally {
    downloadStage.value = ''
  }
}

async function downloadEpisode(episode) {
  episodeError.value = ''
  downloadingEpisodeId.value = episode.id
  try {
    const { data } = await seriesService.getEpisodeDownloadLink(episode.id)
    await openDownloadUrl(data.url)
  } catch (err) {
    episodeError.value = downloadErrorMessage(err)
  } finally {
    downloadingEpisodeId.value = null
  }
}

async function rate(value) {
  const { data } = await ratingService.rate(content.value.id, value)
  myRating.value = data.rating
  content.value.rating = data.content_rating
}

async function clearRating() {
  const { data } = await ratingService.removeRating(content.value.id)
  myRating.value = null
  content.value.rating = data.content_rating
}

async function addComment(text) {
  await contentService.addComment(content.value.id, text)
  notifyCommentPendingApproval()
  commentsPage.value = 1
  await loadComments()
}

onMounted(load)
watch(() => props.slug, load)
watch(commentsPage, loadComments)
watch(activeSeasonId, () => {
  downloadError.value = ''
  episodeError.value = ''
})

// Migas de pan: Inicio › Series › título
const route = useRoute()
const breadcrumb = useBreadcrumbStore()
watch(content, (c) => {
  if (c) breadcrumb.set(route.path, [catalogCrumb('serie'), { label: c.title }])
})
</script>

<style scoped>
.backdrop {
  position: relative;
  height: 42vh;
  min-height: 260px;
  overflow: hidden;
}

.backdrop img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.fade {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, var(--bg) 5%, rgba(10, 12, 16, 0.4) 60%, rgba(10, 12, 16, 0.65));
}

.detail-grid {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 2rem;
  margin-top: -110px;
  position: relative;
}

.poster {
  width: 100%;
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-card);
  border: 3px solid var(--bg);
}

.info h1 {
  font-size: clamp(1.5rem, 3vw, 2.2rem);
  margin: 0.6rem 0 0.4rem;
}

.meta-line {
  display: flex;
  gap: 0.4rem;
  color: var(--text-dim);
  font-size: 0.9rem;
  font-weight: 600;
  margin-bottom: 0.6rem;
}

.user-rating {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  margin-top: 0.6rem;
}

.user-rating .label {
  font-size: 0.85rem;
  color: var(--text-faint);
}

.user-rating .link-btn {
  background: none;
  border: none;
  color: var(--text-faint);
  font-size: 0.8rem;
  cursor: pointer;
  text-decoration: underline;
}

.description {
  margin: 1rem 0 1.4rem;
  color: var(--text-dim);
  max-width: 70ch;
  line-height: 1.65;
}

.actions {
  display: flex;
  gap: 0.8rem;
  flex-wrap: wrap;
}

.download-error {
  margin-top: 0.6rem;
  font-size: 0.85rem;
  color: var(--danger);
}

.episodes-section {
  margin-top: 2.5rem;
}

.episode-error {
  margin: 0 0 0.8rem;
}

.season-heading {
  margin: 1.2rem 0 0.8rem;
}

.season-series {
  display: block;
  font-size: 0.8rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-faint);
}

.season-heading h3 {
  margin: 0.2rem 0 0;
  font-size: 1.2rem;
}

.comments-wrap {
  margin-top: 2.5rem;
  max-width: 760px;
}

@media (max-width: 640px) {
  .detail-grid {
    grid-template-columns: 120px 1fr;
    margin-top: -60px;
  }
}
</style>
