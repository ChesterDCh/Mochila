<!-- Rediseño: yoandev -->
<template>
  <div v-if="playlist" :class="embedded ? 'embedded' : 'container'">
    <div class="page-header">
      <component :is="embedded ? 'h2' : 'h1'">{{ playlist.title }}</component>
      <p v-if="playlist.description">{{ playlist.description }}</p>
      <p class="sub">
        {{ isMusic ? count(songs.length, 'canción') : count(items.length, 'título') }} ·
        {{ isOwner ? (playlist.is_public ? 'Pública' : 'Privada') : `De ${playlist.user?.name || 'otro usuario'}` }}
      </p>
      <div v-if="(isMusic && songs.length) || !embedded" class="tools">
        <button v-if="isMusic && songs.length" type="button" class="btn btn-primary" @click="play(0)"><PlayIcon size="18" /> Reproducir lista</button>
        <button v-if="isOwner && !embedded" type="button" class="btn btn-outline" @click="editing = true"><EditIcon size="18" /> Editar</button>
        <ShareButton v-if="playlist.is_public && !embedded" :title="playlist.title" :to="{ name: 'PlaylistDetail', params: { id: playlist.id } }" />
      </div>
      <p v-if="embedded && music.error" class="play-error" role="alert">{{ music.error }}</p>
    </div>

    <template v-if="isMusic">
      <ol v-if="songs.length" class="tracklist">
        <li v-for="(song, i) in songs" :key="song.id" :class="{ current: music.current?.song.id === song.id }">
          <button type="button" class="song-play" :title="isVideoTrack(song) ? 'Ver video' : 'Reproducir'" @click="play(i)">
            <PlayIcon size="14" />
          </button>
          <img v-if="song.content?.poster_url" :src="song.content.poster_url" alt="" class="song-cover" />
          <span v-else class="song-cover" />
          <div class="song-main">
            <span class="song-title">
              {{ song.title }}
              <span v-if="isVideoTrack(song)" class="badge song-video">video</span>
            </span>
            <template v-if="song.content">
              <button v-if="embedded" type="button" class="song-album" @click="emit('open-content', song.content)">
                {{ song.artist }} · {{ song.content.title }}
              </button>
              <router-link v-else :to="contentRoute(song.content)" class="song-album">
                {{ song.artist }} · {{ song.content.title }}
              </router-link>
            </template>
          </div>
          <span class="song-duration">{{ formatClock(song.duration) || '—' }}</span>
          <div v-if="isOwner" class="song-actions">
            <button type="button" title="Subir" :aria-label="`Subir ${song.title}`" :disabled="i === 0 || saving" @click="move(i, -1)"><ChevronIcon direction="up" size="14" /></button>
            <button type="button" title="Bajar" :aria-label="`Bajar ${song.title}`" :disabled="i === songs.length - 1 || saving" @click="move(i, 1)"><ChevronIcon direction="down" size="14" /></button>
            <button type="button" title="Quitar" :aria-label="`Quitar ${song.title}`" :disabled="saving" @click="removeSong(song.id)"><CloseIcon size="14" /></button>
          </div>
        </li>
      </ol>
      <div v-else class="empty-state">
        <h3>Esta lista está vacía</h3>
        <p>Agrega canciones con el botón «+» desde cualquier álbum de <router-link to="/musica">Música</router-link>.</p>
      </div>
    </template>

    <template v-else>
      <p v-if="isOwner && items.length > 1" class="sub order-hint">Arrastra los títulos o usa las flechas para cambiar el orden.</p>
      <div v-if="items.length" class="grid-cards">
        <div
          v-for="(item, i) in items"
          :key="item.id"
          class="item-wrap"
          :class="{ dragged: dragged === item.id }"
          :draggable="isOwner && items.length > 1"
          @dragstart="dragged = item.id"
          @dragenter.prevent="dragOver(i)"
          @dragover.prevent
          @drop.prevent
          @dragend="dropItem"
        >
          <!-- Dentro del popup el título se abre ahí mismo, sin navegar -->
          <div @click.capture="openCard($event, item.content)">
            <ContentCard :content="item.content" width="100%" />
          </div>
          <div v-if="isOwner" class="item-tools">
            <button type="button" :aria-label="`Mover ${item.content.title} antes`" :disabled="i === 0 || saving" @click="moveItem(i, -1)"><ChevronIcon direction="left" size="16" /></button>
            <button type="button" class="quit" :aria-label="`Quitar ${item.content.title}`" :disabled="saving" @click="remove(item)">Quitar</button>
            <button type="button" :aria-label="`Mover ${item.content.title} después`" :disabled="i === items.length - 1 || saving" @click="moveItem(i, 1)"><ChevronIcon size="16" /></button>
          </div>
        </div>
      </div>
      <div v-else class="empty-state">
        <h3>Esta lista está vacía</h3>
        <p v-if="isOwner">Pulsa «Agregar a una lista» en cualquier <router-link to="/peliculas">película</router-link> o <router-link to="/series">serie</router-link>.</p>
      </div>
    </template>
    <p v-if="error" class="form-error" role="alert">{{ error }}</p>

    <AppModal v-if="editing" narrow label="Editar la lista" @close="editing = false">
      <h2 class="edit-title">Editar la lista</h2>
      <PlaylistForm :playlist="playlist" @saved="onSaved" />
    </AppModal>
  </div>
  <div v-else-if="loading" :class="['loading', { container: !embedded }]" role="status" aria-label="Cargando la lista">
    <Skeleton width="40%" height="1.8rem" />
    <Skeleton width="25%" />
    <Skeleton v-for="n in 4" :key="n" height="3.2rem" />
  </div>
  <div v-else :class="['empty-state', { container: !embedded }]">
    <h3>No podemos mostrar esta lista</h3>
    <p>Es privada o ya no existe.</p>
    <router-link v-if="!embedded" to="/listas" class="btn btn-outline">Ver listas públicas</router-link>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import ContentCard from '@/components/content/ContentCard.vue'
import PlaylistForm from '@/components/playlist/PlaylistForm.vue'
import AppModal from '@/components/ui/AppModal.vue'
import ShareButton from '@/components/ui/ShareButton.vue'
import EditIcon from '@/components/ui/icons/EditIcon.vue'
import ChevronIcon from '@/components/ui/icons/ChevronIcon.vue'
import CloseIcon from '@/components/ui/icons/CloseIcon.vue'
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import { playlistService } from '@/services/playlistService'
import { useAuthStore } from '@/stores/auth'
import { useMusicStore, isPlayableTrack, isVideoTrack } from '@/stores/music'
import { count, contentRoute, formatClock } from '@/utils/content'
import { useRoute } from 'vue-router'
import { useBreadcrumbStore } from '@/stores/breadcrumb'

const props = defineProps({
  id: { type: [String, Number], required: true },
  // Dentro de un popup: sin contenedor de página, sin migas y sin navegar al pulsar un título
  embedded: { type: Boolean, default: false },
})
const emit = defineEmits(['changed', 'open-content', 'play'])

const auth = useAuthStore()
const music = useMusicStore()
const playlist = ref(null)
const songs = ref([])
const items = ref([]) // títulos, en su orden
const editing = ref(false)
const dragged = ref(null)
const error = ref('')
const loading = ref(true)
const saving = ref(false)

const isMusic = computed(() => playlist.value?.kind === 'music')
const isOwner = computed(() => Boolean(auth.user) && auth.user.id === playlist.value?.user_id)

async function load() {
  try {
    const { data } = await playlistService.get(props.id)
    // Copia: el mock devuelve siempre el mismo objeto y Vue no vería el cambio
    playlist.value = { ...data }
    songs.value = [...(data.songs || [])]
    items.value = [...(data.items || [])]
  } catch {
    playlist.value = null
  } finally {
    loading.value = false
  }
}

// Aplica el cambio al momento y lo deshace si la API lo rechaza
async function saveItems(next, request, previous = items.value) {
  items.value = next
  saving.value = true
  error.value = ''
  try {
    await request()
    emit('changed')
  } catch (err) {
    items.value = previous
    error.value = err.response?.data?.message || 'No se pudo guardar el cambio. Inténtalo de nuevo.'
  } finally {
    saving.value = false
  }
}

const remove = (item) =>
  saveItems(
    items.value.filter((i) => i.id !== item.id),
    () => playlistService.removeContent(props.id, item.content.id),
  )

const saveOrder = (next, previous) => saveItems(next, () => playlistService.reorderItems(props.id, next.map((i) => i.id)), previous)

function moved(from, to) {
  const next = [...items.value]
  next.splice(to, 0, next.splice(from, 1)[0])
  return next
}
const moveItem = (index, delta) => saveOrder(moved(index, index + delta))

// Al arrastrar se ve el orden nuevo; se guarda al soltar
let beforeDrag = null
function dragOver(to) {
  const from = items.value.findIndex((i) => i.id === dragged.value)
  if (from === -1 || from === to || saving.value) return
  beforeDrag ??= items.value
  items.value = moved(from, to)
}
function dropItem() {
  dragged.value = null
  if (beforeDrag) saveOrder(items.value, beforeDrag)
  beforeDrag = null
}

function onSaved(data) {
  Object.assign(playlist.value, { title: data.title, description: data.description, is_public: data.is_public })
  editing.value = false
  emit('changed')
}

function openCard(event, content) {
  if (!props.embedded) return
  event.preventDefault()
  emit('open-content', content)
}

// Cada canción viene con su álbum (content): portada y enlace en el reproductor
function play(start) {
  music.playQueue(
    songs.value.map((song) => ({ song, album: song.content || {} })),
    start,
  )
  // Sin ninguna pista reproducible el popup sigue abierto y muestra el motivo
  if (songs.value.some(isPlayableTrack)) emit('play')
}

async function move(index, delta) {
  const previous = songs.value
  const reordered = [...previous]
  const [song] = reordered.splice(index, 1)
  reordered.splice(index + delta, 0, song)
  songs.value = reordered
  saving.value = true
  try {
    await playlistService.reorderSongs(props.id, reordered.map((s) => s.id))
    emit('changed')
  } catch {
    songs.value = previous
  } finally {
    saving.value = false
  }
}

async function removeSong(songId) {
  saving.value = true
  try {
    await playlistService.removeSong(props.id, songId)
    songs.value = songs.value.filter((s) => s.id !== songId)
    emit('changed')
  } finally {
    saving.value = false
  }
}

onMounted(load)
watch(
  () => props.id,
  () => {
    playlist.value = null
    loading.value = true
    load()
  },
)

// Migas de pan: Inicio › Mis listas (solo el dueño) › título
const route = useRoute()
const breadcrumb = useBreadcrumbStore()
watch(playlist, (p) => {
  if (p && !props.embedded) {
    breadcrumb.set(route.path, [isOwner.value && { label: 'Mis listas', to: { name: 'MyPlaylists' } }, { label: p.title }], { description: p.description, noindex: !p.is_public })
  }
})
</script>

<style scoped>
.sub {
  color: var(--text-faint);
  font-size: 0.85rem;
  margin-top: 0.3rem;
}

.tools {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-top: 1rem;
}

.order-hint {
  margin: 0 0 1rem;
}

.edit-title {
  margin-bottom: 1rem;
}

.item-wrap[draggable='true'] {
  cursor: grab;
}

.item-wrap.dragged {
  opacity: 0.45;
}

.item-tools {
  display: flex;
  gap: 0.3rem;
}

.item-tools button {
  display: grid;
  place-items: center;
  min-width: 44px;
  min-height: 44px;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--text-dim);
}

.item-tools .quit {
  flex: 1;
  min-width: 0;
  font-size: 0.88rem;
}

.item-tools button:hover:not(:disabled) {
  border-color: var(--text-dim);
  color: var(--text);
}

.item-tools button:disabled {
  opacity: 0.35;
}

.item-wrap {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.tracklist {
  list-style: none;
  display: flex;
  flex-direction: column;
  padding: 0;
}

.tracklist li {
  display: grid;
  grid-template-columns: 2rem 44px minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 0.8rem;
  padding: 0.5rem 0.4rem;
  border-bottom: 1px solid var(--border);
  font-size: 0.9rem;
}

.tracklist li:hover {
  background: rgba(255, 255, 255, 0.03);
}

.tracklist li.current .song-title {
  color: var(--accent);
  font-weight: 700;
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
}

.song-play:hover {
  background: rgba(255, 255, 255, 0.1);
}

.song-cover {
  width: 44px;
  height: 44px;
  border-radius: var(--radius-sm);
  object-fit: cover;
  background: var(--surface);
}

.song-main {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.song-title,
.song-album {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.song-album {
  font-size: 0.8rem;
  color: var(--text-dim);
}

.song-video {
  margin-left: 0.4rem;
  font-size: 0.65rem;
  vertical-align: middle;
}

.song-duration {
  color: var(--text-faint);
  font-variant-numeric: tabular-nums;
}

.song-actions {
  display: flex;
  gap: 0.2rem;
}

.song-actions button {
  width: 32px;
  height: 32px;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--text-dim);
}

.song-actions button:hover:not(:disabled) {
  color: var(--text);
}

.song-actions button:disabled {
  opacity: 0.35;
}

.embedded .page-header {
  padding-top: 0;
}

.embedded .page-header h2 {
  font-size: 1.4rem;
  overflow-wrap: anywhere;
}

/* El álbum es un <button> dentro del popup: mismo aspecto que el enlace */
button.song-album {
  padding: 0;
  border: 0;
  background: none;
  font-family: inherit;
  text-align: left;
}

button.song-album:hover {
  color: var(--accent);
}

.play-error {
  color: var(--danger);
  font-size: 0.85rem;
}

.loading {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
}

.loading.container {
  padding-top: 2.5rem;
}

@media (pointer: coarse), (max-width: 800px) {
  .tracklist li {
    grid-template-columns: 44px 44px minmax(0, 1fr) auto auto;
  }

  .song-play,
  .song-actions button {
    width: 44px;
    height: 44px;
  }

  .song-album {
    min-height: 44px;
    line-height: 44px;
  }

}

@media (max-width: 640px) {
  .tracklist li {
    grid-template-columns: 44px minmax(0, 1fr) auto;
  }

  .song-cover,
  .song-duration {
    display: none;
  }

  .song-actions {
    grid-column: 2 / -1;
  }
}
</style>
