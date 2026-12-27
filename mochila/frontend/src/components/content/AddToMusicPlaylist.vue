<template>
  <!-- Menú para guardar una canción en una de las listas de música del usuario -->
  <div ref="root" class="atp">
    <button type="button" class="atp-toggle" title="Agregar a una lista" @click.stop="toggle">+</button>
    <div v-if="open" class="atp-menu" @click.stop>
      <p class="atp-head">Agregar a lista</p>
      <p v-if="loading" class="atp-hint">Cargando…</p>
      <template v-else>
        <button v-for="p in playlists" :key="p.id" type="button" class="atp-item" :disabled="busy" @click="add(p)">
          {{ p.title }}
          <span v-if="added.includes(p.id)" class="atp-ok">✓</span>
        </button>
        <p v-if="!playlists.length" class="atp-hint">Aún no tienes listas de música.</p>
      </template>
      <form class="atp-new" @submit.prevent="createAndAdd">
        <input v-model="newTitle" placeholder="Nueva lista…" maxlength="255" />
        <button type="submit" class="atp-create" :disabled="!newTitle.trim() || busy">Crear</button>
      </form>
      <p v-if="message" class="atp-hint">{{ message }}</p>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, ref } from 'vue'
import { playlistService } from '@/services/playlistService'

const props = defineProps({ song: { type: Object, required: true } })

const root = ref(null)
const open = ref(false)
const loading = ref(false)
const busy = ref(false)
const playlists = ref([])
const added = ref([])
const newTitle = ref('')
const message = ref('')

function onOutsideClick(e) {
  if (!root.value?.contains(e.target)) open.value = false
}

async function toggle() {
  open.value = !open.value
  if (!open.value) return
  document.addEventListener('click', onOutsideClick)
  message.value = ''
  loading.value = true
  try {
    playlists.value = (await playlistService.myPlaylists({ kind: 'music' })).data
    added.value = playlists.value.filter((p) => (p.songs || []).some((s) => s.id === props.song.id)).map((p) => p.id)
  } finally {
    loading.value = false
  }
}

async function add(playlist) {
  if (added.value.includes(playlist.id)) {
    message.value = `Ya está en «${playlist.title}»`
    return
  }
  busy.value = true
  try {
    await playlistService.addSong(playlist.id, props.song.id)
    added.value.push(playlist.id)
    message.value = `Agregada a «${playlist.title}»`
  } catch (err) {
    message.value = err.response?.data?.message || err.message || 'No se pudo agregar'
  } finally {
    busy.value = false
  }
}

async function createAndAdd() {
  const title = newTitle.value.trim()
  if (!title) return
  busy.value = true
  try {
    const { data } = await playlistService.create({ title, kind: 'music' })
    playlists.value.unshift(data)
    newTitle.value = ''
  } catch (err) {
    message.value = err.response?.data?.message || 'No se pudo crear la lista'
    return
  } finally {
    busy.value = false
  }
  await add(playlists.value[0])
}

onBeforeUnmount(() => document.removeEventListener('click', onOutsideClick))
</script>

<style scoped>
.atp {
  position: relative;
}

.atp-toggle {
  width: 28px;
  height: 28px;
  border: 1px solid var(--border);
  border-radius: 50%;
  background: transparent;
  color: var(--text-dim);
  font-size: 1.1rem;
  line-height: 1;
}

.atp-toggle:hover {
  color: var(--text);
  border-color: var(--text-dim);
}

.atp-menu {
  position: absolute;
  right: 0;
  top: calc(100% + 0.3rem);
  z-index: 20;
  width: 230px;
  padding: 0.5rem;
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-card);
}

.atp-head {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-dim);
  text-transform: uppercase;
  margin: 0 0 0.3rem 0.3rem;
}

.atp-item {
  display: flex;
  justify-content: space-between;
  width: 100%;
  padding: 0.4rem 0.5rem;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: var(--text);
  text-align: left;
  font-size: 0.85rem;
}

.atp-item:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.06);
}

.atp-ok {
  color: var(--accent);
}

.atp-hint {
  font-size: 0.78rem;
  color: var(--text-faint);
  margin: 0.3rem 0.3rem 0;
}

.atp-new {
  display: flex;
  gap: 0.3rem;
  margin-top: 0.4rem;
  padding-top: 0.4rem;
  border-top: 1px solid var(--border);
}

.atp-new input {
  flex: 1;
  min-width: 0;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 0.35rem 0.5rem;
  color: var(--text);
  font-size: 0.8rem;
}

.atp-create {
  border: 0;
  border-radius: var(--radius-sm);
  background: var(--accent);
  color: #fff;
  font-size: 0.8rem;
  padding: 0 0.6rem;
}

.atp-create:disabled {
  opacity: 0.5;
}
</style>
