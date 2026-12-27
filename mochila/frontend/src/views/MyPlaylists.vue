<template>
  <div class="container">
    <div class="page-header header-row">
      <div>
        <h1>Mis listas</h1>
        <p>Organiza tus títulos y tu música favorita en listas propias.</p>
      </div>
      <button class="btn btn-primary" type="button" @click="creating = true">
        + {{ kind === 'music' ? 'Nueva lista de música' : 'Nueva lista' }}
      </button>
    </div>

    <div class="tabs" role="tablist">
      <button
        v-for="tab in TABS"
        :key="tab.kind"
        type="button"
        role="tab"
        class="tab"
        :class="{ active: kind === tab.kind }"
        :aria-selected="kind === tab.kind"
        @click="kind = tab.kind"
      >
        {{ tab.label }}
      </button>
    </div>

    <form v-if="creating" class="create-form" @submit.prevent="create">
      <input v-model="title" placeholder="Nombre de la lista" required maxlength="255" />
      <input v-model="description" placeholder="Descripción (opcional)" maxlength="500" />
      <label class="public-toggle">
        <input v-model="isPublic" type="checkbox" /> Pública
      </label>
      <button class="btn btn-primary btn-sm" type="submit">Crear</button>
      <button class="btn btn-outline btn-sm" type="button" @click="creating = false">Cancelar</button>
    </form>

    <div v-if="playlists.length" class="playlist-grid">
      <div v-for="p in playlists" :key="p.id" class="playlist-card">
        <router-link :to="{ name: 'PlaylistDetail', params: { id: p.id } }" class="covers">
          <img v-for="(url, i) in covers(p)" :key="i" :src="url" :style="{ zIndex: 4 - i }" />
          <div v-if="!covers(p).length" class="empty-cover">{{ count(p) ? '♪' : 'Vacía' }}</div>
        </router-link>
        <div class="info">
          <router-link :to="{ name: 'PlaylistDetail', params: { id: p.id } }" class="title">{{ p.title }}</router-link>
          <p class="sub">
            {{ count(p) }} {{ kind === 'music' ? 'canción(es)' : 'título(s)' }} · {{ p.is_public ? 'Pública' : 'Privada' }}
          </p>
        </div>
        <button class="btn btn-outline btn-sm" type="button" @click="remove(p.id)">Eliminar</button>
      </div>
    </div>
    <div v-else class="empty-state">
      <template v-if="kind === 'music'">
        <h3>No tienes listas de música</h3>
        <p>Crea una aquí o usa el botón «+» en las canciones de cualquier álbum.</p>
      </template>
      <template v-else>
        <h3>No tienes listas</h3>
        <p>Crea una para empezar a guardar tus títulos favoritos.</p>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { playlistService } from '@/services/playlistService'

// Las playlists de contenido (películas/series) y las de música son listas distintas
const TABS = [
  { kind: 'content', label: 'Películas y series' },
  { kind: 'music', label: 'Música' },
]

const route = useRoute()
const router = useRouter()
const kind = ref(route.query.tipo === 'musica' ? 'music' : 'content')
const playlists = ref([])
const creating = ref(false)
const title = ref('')
const description = ref('')
const isPublic = ref(false)

async function load() {
  const requested = kind.value
  const { data } = await playlistService.myPlaylists({ kind: requested })
  if (kind.value === requested) playlists.value = data
}

const count = (p) => (kind.value === 'music' ? (p.songs_count ?? p.songs?.length ?? 0) : (p.items_count ?? p.items.length))

// Hasta 4 portadas: los pósters del contenido o las de los álbumes de sus canciones
function covers(p) {
  const urls = kind.value === 'music' ? (p.songs || []).map((s) => s.content?.poster_url) : p.items.map((i) => i.content?.poster_url)
  return [...new Set(urls.filter(Boolean))].slice(0, 4)
}

async function create() {
  await playlistService.create({ title: title.value, description: description.value, is_public: isPublic.value, kind: kind.value })
  title.value = ''
  description.value = ''
  isPublic.value = false
  creating.value = false
  await load()
}

async function remove(id) {
  await playlistService.remove(id)
  await load()
}

onMounted(load)
watch(kind, (k) => {
  creating.value = false
  playlists.value = []
  router.replace({ query: k === 'music' ? { tipo: 'musica' } : {} })
  load()
})
</script>

<style scoped>
.header-row {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem;
}

.tabs {
  display: flex;
  gap: 0.4rem;
  margin-bottom: 1.4rem;
  border-bottom: 1px solid var(--border);
}

.tab {
  padding: 0.6rem 1rem;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--text-dim);
  font-weight: 600;
  margin-bottom: -1px;
}

.tab.active {
  color: var(--text);
  border-bottom-color: var(--accent);
}

.create-form {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  align-items: center;
  margin-bottom: 1.8rem;
  padding: 1rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
}

.create-form input[type='text'],
.create-form input:not([type]) {
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 0.5rem 0.7rem;
  color: var(--text);
  flex: 1;
  min-width: 160px;
}

.public-toggle {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.85rem;
  color: var(--text-dim);
}

.btn-sm {
  padding: 0.5rem 0.9rem;
  font-size: 0.85rem;
}

.playlist-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 1.2rem;
}

.playlist-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 1rem;
}

.covers {
  display: flex;
  height: 90px;
  border-radius: var(--radius-sm);
  overflow: hidden;
  margin-bottom: 0.8rem;
}

.covers img {
  flex: 1;
  height: 100%;
  object-fit: cover;
  margin-left: -14px;
}

.covers img:first-child {
  margin-left: 0;
}

.empty-cover {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg-elevated);
  color: var(--text-faint);
  font-size: 0.8rem;
}

.title {
  font-weight: 700;
  display: block;
}

.sub {
  font-size: 0.78rem;
  color: var(--text-faint);
  margin: 0.2rem 0 0.8rem;
}
</style>
