<template>
  <div v-if="content">
    <section class="backdrop">
      <img v-if="content.backdrop_url || content.poster_url" :src="content.backdrop_url || content.poster_url" :alt="content.title" />
      <div class="fade" />
    </section>

    <div class="container detail-grid">
      <img v-if="content.poster_url" :src="content.poster_url" :alt="content.title" class="poster" />
      <div v-else class="poster poster-placeholder">
        <span>{{ fileFormat || typeLabel(content.type) }}</span>
      </div>

      <div class="info">
        <span class="badge badge-accent">{{ typeLabel(content.type) }}</span>
        <h1>{{ content.title }}</h1>
        <p class="meta-line">
          <span v-if="content.release_year">{{ content.release_year }}</span>
          <span v-if="isFile && fileFormat">· {{ fileFormat }}</span>
          <span v-if="isFile && fileSize">· {{ fileSize }}</span>
          <span v-if="content.duration">· {{ formatDuration(content.duration) }}</span>
          <span v-if="content.genre">· {{ content.genre.name }}</span>
          <span>· {{ formatViews(content.views_count) }} vistas</span>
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
          <button v-if="isMusic" type="button" class="btn btn-primary" :disabled="!songs.length" @click="playAlbum(0)">
            <PlayIcon size="18" /> Reproducir álbum
          </button>
          <router-link v-else-if="!isFile" :to="{ name: 'Player', params: { slug: content.slug } }" class="btn btn-primary">
            <PlayIcon size="18" /> Ver ahora
          </router-link>
          <button v-if="auth.isAuthenticated" type="button" class="btn btn-outline" @click="toggleFavorite">
            <HeartIcon :filled="isFavorite" size="18" /> {{ isFavorite ? 'En favoritos' : 'Agregar a favoritos' }}
          </button>
          <button
            v-if="(content.type === 'movie' || isFile || (isMusic && songs.length)) && auth.isAuthenticated"
            type="button"
            :class="['btn', isFile ? 'btn-primary' : 'btn-outline']"
            :disabled="!!downloadStage"
            @click="download"
          >
            <DownloadIcon size="18" /> {{ isMusic && !downloadStage ? 'Descargar álbum' : downloadLabel }}
          </button>
          <AddToBasket
            v-if="(content.type === 'movie' || isFile || isMusic) && auth.isAuthenticated"
            :target="{ content_id: content.id }"
            @error="downloadError = $event"
          />
          <router-link v-if="isFile && !auth.isAuthenticated" :to="{ name: 'Login', query: { redirect: $route.fullPath } }" class="btn btn-primary">
            <DownloadIcon size="18" /> Inicia sesión para descargar
          </router-link>
        </div>
        <p v-if="downloadError" class="download-error">{{ downloadError }}</p>

        <!-- Archivos comprimidos: se suben ya protegidos, el usuario necesita la contraseña para abrirlos -->
        <div v-if="content.type === 'archive' && content.archive_password" class="archive-password">
          <span class="label">Contraseña del archivo:</span>
          <code>{{ content.archive_password }}</code>
          <button type="button" class="link-btn" @click="copyPassword">{{ copied ? 'Copiada' : 'Copiar' }}</button>
        </div>

        <div v-if="content.creator" class="creator">
          Publicado por <strong>{{ content.creator.name }}</strong>
        </div>

        <div v-if="subtitles.length" class="subtitles">
          <span class="label">Subtítulos:</span>
          <span v-for="s in subtitles" :key="s.id" class="badge">{{ s.language }}</span>
        </div>
      </div>
    </div>

    <div v-if="isMusic" class="container">
      <h3 class="tracklist-title">Canciones</h3>
      <ol v-if="songs.length" class="tracklist">
        <li
          v-for="(song, i) in songs"
          :key="song.id"
          :class="{ current: music.current?.song.id === song.id, disabled: !isPlayableTrack(song) }"
          @click="playAlbum(i)"
        >
          <button type="button" class="song-play" :title="isVideoTrack(song) ? 'Ver video' : 'Reproducir'" @click.stop="playAlbum(i)">
            <span class="num">{{ song.track_number }}</span>
            <PlayIcon size="14" class="play-icon" />
          </button>
          <span class="song-title">
            {{ song.title }}
            <span v-if="isVideoTrack(song)" class="badge song-video">video</span>
          </span>
          <span class="song-artist">{{ song.artist }}</span>
          <span class="song-duration">{{ formatClock(song.duration) || '—' }}</span>
          <div v-if="auth.isAuthenticated" class="song-actions">
            <template v-if="isPlayableTrack(song)">
              <button
                type="button"
                class="song-download"
                :title="downloadingSongId === song.id ? 'Preparando…' : 'Descargar canción'"
                :disabled="!!downloadingSongId"
                @click.stop="downloadSong(song)"
              >
                <DownloadIcon size="16" />
              </button>
              <AddToBasket compact :target="{ song_id: song.id }" @error="downloadError = $event" />
            </template>
            <AddToMusicPlaylist :song="song" />
          </div>
        </li>
      </ol>
      <p v-else class="tracklist-empty">Este álbum aún no tiene canciones.</p>
      <p v-if="music.error" class="download-error">{{ music.error }}</p>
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
    <h3>No encontramos este título</h3>
    <router-link to="/" class="btn btn-outline" style="margin-top: 1rem">Volver al inicio</router-link>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import HeartIcon from '@/components/ui/icons/HeartIcon.vue'
import DownloadIcon from '@/components/ui/icons/DownloadIcon.vue'
import RatingStars from '@/components/content/RatingStars.vue'
import ContentRow from '@/components/content/ContentRow.vue'
import CommentSection from '@/components/content/CommentSection.vue'
import AddToMusicPlaylist from '@/components/content/AddToMusicPlaylist.vue'
import AddToBasket from '@/components/content/AddToBasket.vue'
import { songService } from '@/services/songService'
import { useMusicStore, isPlayableTrack, isVideoTrack } from '@/stores/music'
import { contentService } from '@/services/contentService'
import { userService } from '@/services/userService'
import { ratingService } from '@/services/ratingService'
import { useAuthStore } from '@/stores/auth'
import { notifyCommentPendingApproval } from '@/utils/alerts'
import { typeLabel, formatDuration, formatViews, formatClock, isMusicType, isFileType, formatFileSize, catalogCrumb } from '@/utils/content'
import { downloadErrorMessage, openDownloadUrl } from '@/services/downloadService'
import { useRoute } from 'vue-router'
import { useBreadcrumbStore } from '@/stores/breadcrumb'

const props = defineProps({ slug: { type: String, required: true } })

const auth = useAuthStore()
const music = useMusicStore()
const content = ref(null)
const comments = ref([])
const commentsTotal = ref(0)
const commentsPage = ref(1)
const commentsLastPage = ref(1)
const related = ref([])
const loading = ref(true)
const isFavorite = ref(false)
const subtitles = ref([])
const myRating = ref(null)
// '' | 'verifying' (prueba anti-robot) | 'preparing' (pidiendo el enlace)
const downloadStage = ref('')
const downloadError = ref('')
const copied = ref(false)
// Canción cuya descarga se está preparando (una a la vez)
const downloadingSongId = ref(null)
const songs = ref([])

const isMusic = computed(() => isMusicType(content.value?.type))
const isFile = computed(() => isFileType(content.value?.type))
const mainFile = computed(() => content.value?.media_files?.[0] || null)
const fileFormat = computed(() => mainFile.value?.file_format?.toUpperCase() || null)
const fileSize = computed(() => formatFileSize(mainFile.value?.file_size))
const downloadLabel = computed(
  () => ({ verifying: 'Verificando que no eres un robot…', preparing: 'Preparando…' })[downloadStage.value] || 'Descargar',
)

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
  try {
    const { data } = await contentService.getBySlug(props.slug)
    content.value = data
    subtitles.value = data.subtitles || []
    songs.value = []
    // Álbum: las canciones (con sus archivos) vienen de /songs/{slug}
    if (isMusicType(data.type)) {
      const { data: album } = await songService.getBySlug(props.slug)
      songs.value = album.songs || []
    }

    commentsPage.value = 1
    await loadComments()

    const { data: browseData } = await contentService.browse({ genreSlug: data.genre?.slug })
    related.value = browseData.data.filter((c) => c.id !== data.id).slice(0, 12)

    const favSlugs = await userService.listFavoriteSlugs()
    isFavorite.value = favSlugs.includes(data.slug)

    myRating.value = auth.isAuthenticated ? (await ratingService.getMyRating(data.id)).data : null
  } finally {
    loading.value = false
  }
}

function playAlbum(start) {
  music.playQueue(
    songs.value.map((song) => ({ song, album: content.value })),
    start,
  )
}

async function toggleFavorite() {
  const { isFavorite: fav } = await userService.toggleFavorite(props.slug)
  isFavorite.value = fav
}

// El backend devuelve una URL firmada y temporal (openDownloadUrl la abre).
// Álbumes: el ZIP con todas las canciones sale de su propio endpoint.
async function download() {
  downloadError.value = ''
  try {
    const options = { onStage: (stage) => (downloadStage.value = stage) }
    const { data } = isMusic.value
      ? await songService.getAlbumDownloadLink(content.value.id, options)
      : await contentService.getDownloadLink(content.value.id, options)
    await openDownloadUrl(data.url)
  } catch (err) {
    downloadError.value = downloadErrorMessage(err)
  } finally {
    downloadStage.value = ''
  }
}

async function downloadSong(song) {
  downloadError.value = ''
  downloadingSongId.value = song.id
  try {
    const { data } = await songService.getSongDownloadLink(song.id)
    await openDownloadUrl(data.url)
  } catch (err) {
    downloadError.value = downloadErrorMessage(err)
  } finally {
    downloadingSongId.value = null
  }
}

async function copyPassword() {
  try {
    await navigator.clipboard.writeText(content.value.archive_password)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    copied.value = false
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

// Migas de pan: Inicio › Películas/Música/... › título
const route = useRoute()
const breadcrumb = useBreadcrumbStore()
watch(content, (c) => {
  if (c) breadcrumb.set(route.path, [catalogCrumb(c.type), { label: c.title }])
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

.archive-password {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
  margin-top: 1rem;
  padding: 0.7rem 0.9rem;
  border: 1px dashed var(--accent);
  border-radius: var(--radius-sm);
}

.archive-password code {
  font-size: 1rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  user-select: all;
}

.poster-placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 2 / 3;
  background: var(--surface);
  color: var(--text-dim);
  font-size: 1.6rem;
  font-weight: 700;
}

.download-error {
  margin-top: 0.6rem;
  font-size: 0.85rem;
  color: var(--danger);
}

.creator {
  margin-top: 1.2rem;
  font-size: 0.85rem;
  color: var(--text-faint);
}

.subtitles {
  margin-top: 0.8rem;
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.subtitles .label {
  font-size: 0.8rem;
  color: var(--text-faint);
  margin-right: 0.2rem;
}

.tracklist-title {
  margin-top: 2.5rem;
  margin-bottom: 0.8rem;
}

.tracklist {
  list-style: none;
  display: flex;
  flex-direction: column;
}

.tracklist li {
  display: grid;
  grid-template-columns: 2rem 1fr auto auto auto;
  align-items: center;
  gap: 0.8rem;
  padding: 0.6rem 0.4rem;
  border-bottom: 1px solid var(--border);
  font-size: 0.9rem;
}

.num {
  color: var(--text-faint);
}

.tracklist li {
  cursor: pointer;
  border-radius: var(--radius-sm);
  transition: background 0.15s;
}

.song-play {
  display: grid;
  place-items: center;
  width: 2rem;
  height: 2rem;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--text);
  transition: background 0.15s, transform 0.15s, box-shadow 0.15s;
}

.song-play .play-icon,
.tracklist li:hover .song-play .num,
.song-play:focus-visible .num {
  display: none;
}

/* Al pasar el mouse: botón redondo claro con el ícono en el morado del logo */
.tracklist li:hover .song-play,
.song-play:focus-visible {
  background: #fff;
  color: var(--brand-purple);
  box-shadow: 0 0 0 3px rgba(116, 58, 146, 0.45);
}

.tracklist li:hover .song-play .play-icon,
.song-play:focus-visible .play-icon {
  display: block;
}

.song-play:active {
  transform: scale(0.92);
}

.tracklist li:hover {
  background: rgba(116, 58, 146, 0.12);
}

.tracklist li:hover .song-title {
  color: var(--text);
}

.tracklist li.current .song-title,
.tracklist li.current .num {
  color: var(--accent);
  font-weight: 700;
}

.tracklist li.disabled {
  opacity: 0.5;
}

.song-actions {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.song-download {
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  border: 1px solid var(--border);
  border-radius: 50%;
  background: transparent;
  color: var(--text-dim);
}

.song-download:hover:not(:disabled) {
  color: var(--text);
  border-color: var(--text-dim);
}

.song-download:disabled {
  opacity: 0.5;
}

.song-video {
  margin-left: 0.4rem;
  font-size: 0.65rem;
  vertical-align: middle;
}

.tracklist-empty {
  color: var(--text-faint);
}

@media (max-width: 640px) {
  .tracklist li {
    grid-template-columns: 2rem 1fr auto auto;
  }

  .song-artist {
    display: none;
  }
}

.song-artist {
  color: var(--text-dim);
}

.song-duration {
  color: var(--text-faint);
  font-variant-numeric: tabular-nums;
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
