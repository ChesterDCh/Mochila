<template>
  <div class="container">
    <div class="page-header">
      <h1>Mi cesta de descarga</h1>
      <p>Lo que guardaste para descargar más tarde: películas, álbumes, canciones, temporadas, episodios, documentos y archivos.</p>
    </div>

    <p v-if="error" class="download-error">{{ error }}</p>

    <!-- Archivos incluidos en el último ZIP: se necesitan sus contraseñas para abrirlos -->
    <div v-if="archivePasswords.length" class="archive-passwords">
      <span class="label">Contraseñas de los archivos descargados:</span>
      <span v-for="a in archivePasswords" :key="a.title" class="archive-password">
        {{ a.title }}: <code>{{ a.password }}</code>
      </span>
    </div>

    <div v-if="basket.items.length" class="selection-bar">
      <label class="select-all">
        <input
          type="checkbox"
          :checked="allSelected"
          :indeterminate.prop="selected.length > 0 && !allSelected"
          @change="toggleAll"
        />
        Seleccionar todo
      </label>
      <span class="selection-count">{{ selected.length }} de {{ basket.items.length }} seleccionado(s)</span>
      <button
        type="button"
        class="btn btn-primary btn-sm"
        :disabled="!selected.length || !!downloading"
        @click="downloadSelected"
      >
        <DownloadIcon size="16" />
        {{ downloading === 'selection' ? stageLabel : `Descargar seleccionados (${selected.length})` }}
      </button>
    </div>

    <ul v-if="basket.items.length" class="basket-list">
      <li v-for="item in basket.items" :key="item.id" :class="['basket-item', { selected: selected.includes(item.id) }]">
        <input v-model="selected" type="checkbox" :value="item.id" class="item-check" :aria-label="`Seleccionar ${itemTitle(item)}`" />
        <img v-if="item.content?.poster_url" :src="item.content.poster_url" alt="" class="cover" />
        <span v-else class="cover cover-empty"><BasketIcon size="22" /></span>

        <div class="info">
          <router-link v-if="item.content" :to="contentRoute(item.content)" class="title">{{ itemTitle(item) }}</router-link>
          <span v-else class="title">{{ itemTitle(item) }}</span>
          <span class="sub">{{ itemSubtitle(item) }}</span>
        </div>

        <div class="item-actions">
          <button type="button" class="btn btn-primary btn-sm" :disabled="!!downloading" @click="download(item)">
            <DownloadIcon size="16" />
            {{ downloading === item.id ? stageLabel : 'Descargar' }}
          </button>
          <button type="button" class="btn btn-outline btn-sm" :disabled="!!downloading" @click="remove(item)">Quitar</button>
        </div>
      </li>
    </ul>
    <div v-else-if="basket.loaded" class="empty-state">
      <h3>Tu cesta está vacía</h3>
      <p>Usa el botón «Agregar a la cesta» en cualquier película, álbum, canción, temporada, episodio, documento o archivo.</p>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import BasketIcon from '@/components/ui/icons/BasketIcon.vue'
import DownloadIcon from '@/components/ui/icons/DownloadIcon.vue'
import { useBasketStore } from '@/stores/basket'
import { basketService } from '@/services/basketService'
import { downloadErrorMessage, openDownloadUrl } from '@/services/downloadService'
import { contentRoute, typeLabel } from '@/utils/content'

const basket = useBasketStore()
const error = ref('')
// id del elemento cuya descarga se está preparando, o 'selection' para el ZIP de
// los seleccionados (una a la vez: cada descarga pasa la prueba anti-robot)
const downloading = ref(null)
const selected = ref([])
const archivePasswords = ref([])
const allSelected = computed(() => basket.items.length > 0 && selected.value.length === basket.items.length)
const stage = ref('')
const stageLabel = computed(() => (stage.value === 'verifying' ? 'Verificando…' : 'Preparando…'))

function itemTitle(item) {
  if (item.kind === 'song') return item.song?.title || 'Canción'
  if (item.kind === 'season') return `${item.content?.title || 'Serie'} · Temporada ${item.season?.season_number ?? ''}`
  if (item.kind === 'episode') {
    const ep = item.episode
    return `${item.content?.title || 'Serie'} · T${ep?.season?.season_number ?? ''}E${ep?.episode_number ?? ''} · ${ep?.title || ''}`
  }
  return item.content?.title || 'Contenido'
}

function itemSubtitle(item) {
  if (item.kind === 'song') return `Canción${item.song?.artist ? ` · ${item.song.artist}` : ''} · ${item.content?.title || ''}`
  if (item.kind === 'season') return 'Temporada completa (ZIP)'
  if (item.kind === 'episode') return 'Episodio'
  if (item.kind === 'album') return 'Álbum completo (ZIP)'
  return typeLabel(item.content?.type)
}

function toggleAll() {
  selected.value = allSelected.value ? [] : basket.items.map((item) => item.id)
}

// Al quitar elementos de la cesta, dejan de estar seleccionados
watch(
  () => basket.items,
  (items) => (selected.value = selected.value.filter((id) => items.some((item) => item.id === id))),
)

// Todos los seleccionados en un solo ZIP, con una única verificación anti-robot
async function downloadSelected() {
  error.value = ''
  archivePasswords.value = []
  downloading.value = 'selection'
  try {
    const { data } = await basketService.getSelectionDownloadLink(selected.value, { onStage: (s) => (stage.value = s) })
    archivePasswords.value = data.archive_passwords || []
    if (data.items_count < selected.value.length) {
      error.value = `${selected.value.length - data.items_count} elemento(s) no tienen archivos disponibles y no se incluyeron.`
    }
    await openDownloadUrl(data.url)
  } catch (err) {
    error.value = downloadErrorMessage(err)
  } finally {
    downloading.value = null
    stage.value = ''
  }
}

async function download(item) {
  error.value = ''
  archivePasswords.value = []
  downloading.value = item.id
  try {
    const { data } = await basketService.getDownloadLink(item, { onStage: (s) => (stage.value = s) })
    await openDownloadUrl(data.url)
  } catch (err) {
    error.value = downloadErrorMessage(err)
  } finally {
    downloading.value = null
    stage.value = ''
  }
}

async function remove(item) {
  error.value = ''
  try {
    await basket.remove(item.id)
  } catch (err) {
    error.value = err.response?.data?.message || 'No se pudo quitar de la cesta'
  }
}

onMounted(() => basket.load().catch((err) => (error.value = downloadErrorMessage(err))))
</script>

<style scoped>
.basket-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}

.selection-bar {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 0.9rem;
  padding: 0.6rem 0.7rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
}

.select-all {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  cursor: pointer;
}

.selection-count {
  flex: 1;
  color: var(--text-faint);
  font-size: 0.85rem;
}

.selection-bar input,
.item-check {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  accent-color: var(--accent);
  cursor: pointer;
}

.basket-item.selected {
  border-color: var(--accent);
}

.archive-passwords {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  margin-bottom: 1rem;
  padding: 0.7rem 0.9rem;
  border: 1px dashed var(--accent);
  border-radius: var(--radius-sm);
}

.archive-passwords .label {
  color: var(--text-faint);
  font-size: 0.85rem;
}

.archive-password code {
  font-weight: 700;
  user-select: all;
}

.basket-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.7rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
}

.cover {
  width: 56px;
  height: 56px;
  flex-shrink: 0;
  border-radius: var(--radius-sm);
  object-fit: cover;
}

.cover-empty {
  display: grid;
  place-items: center;
  background: var(--bg-elevated);
  color: var(--text-faint);
}

.info {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  flex: 1;
  min-width: 0;
}

.title {
  font-weight: 700;
  color: var(--text);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sub {
  color: var(--text-faint);
  font-size: 0.85rem;
}

.item-actions {
  display: flex;
  gap: 0.5rem;
  flex-shrink: 0;
}

.btn-sm {
  padding: 0.5rem 0.9rem;
  font-size: 0.85rem;
}

.download-error {
  color: var(--danger);
  margin-bottom: 1rem;
}

@media (max-width: 640px) {
  .basket-item {
    flex-wrap: wrap;
  }

  .item-actions {
    width: 100%;
  }

  .item-actions .btn {
    flex: 1;
  }
}
</style>
