<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Series</h1>
        <p>Series del catálogo de Mochila: temporadas, capítulos y fichas.</p>
      </div>
      <div class="adm-actions">
        <button type="button" class="adm-btn adm-btn-ghost" @click="refresh">
          <GlyphIcon name="refresh" :size="16" />
          Actualizar
        </button>
        <button type="button" class="adm-btn adm-btn-primary" @click="openCreate">
          <GlyphIcon name="plus" :size="16" />
          Adicionar
        </button>
      </div>
    </div>

    <div class="adm-card" style="margin-bottom: 1.3rem">
      <div class="adm-filters">
        <label class="adm-field">
          <span>Buscar serie…</span>
          <span class="adm-search">
            <GlyphIcon name="search" :size="16" />
            <input v-model="query" type="search" class="adm-input" placeholder="Nombre de la serie…" />
          </span>
        </label>
        <label class="adm-field">
          <span>Canal</span>
          <select v-model="channel" class="adm-select">
            <option value="all">Buscar canal…</option>
            <option v-for="c in channels" :key="c" :value="c">{{ c }}</option>
          </select>
        </label>
      </div>
    </div>

    <div class="adm-card">
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Nombre</th>
              <th>Temporadas</th>
              <th>Capítulos</th>
              <th>Año</th>
              <th>País</th>
              <th>Canal</th>
              <th>Operaciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in filtered" :key="row.slug">
              <td>
                <div class="adm-cell-media" style="min-width: 200px">
                  <span class="adm-ico" style="--tone: #fbbf24">
                    <GlyphIcon name="tv" :size="16" />
                  </span>
                  <span class="adm-cell-text"><strong>{{ row.name }}</strong></span>
                </div>
              </td>
              <td><span class="adm-pill">{{ row.seasons }} temporada{{ row.seasons > 1 ? 's' : '' }}</span></td>
              <td><span class="adm-pill is-green">{{ row.episodes }} capítulo{{ row.episodes > 1 ? 's' : '' }}</span></td>
              <td><span class="adm-pill is-amber">{{ row.year }}</span></td>
              <td><span class="adm-pill is-pink">{{ row.country }}</span></td>
              <td>{{ row.channel }}</td>
              <td>
                <div class="adm-ops">
                  <button type="button" class="adm-op is-edit" title="Editar" @click="openEdit(row)">
                    <GlyphIcon name="pencil" :size="16" />
                  </button>
                  <button type="button" class="adm-op is-del" title="Eliminar" @click="remove(row)">
                    <GlyphIcon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!filtered.length">
              <td colspan="7" class="adm-empty">No hay series que coincidan con la búsqueda.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="adm-card-head" style="border-bottom: 0; border-top: 1px solid var(--border)">
        <h2>1–{{ filtered.length }} de {{ rows.length }}</h2>
      </div>
    </div>

    <AppModal v-if="modalOpen" :label="editingSlug ? 'Editar serie' : 'Adicionar serie'" @close="modalOpen = false">
      <form class="adm-form" @submit.prevent="save">
        <label class="adm-field adm-span-2">
          <span>Nombre (requerido)</span>
          <input v-model.trim="form.name" class="adm-input" type="text" required placeholder="Nombre de la serie" />
        </label>
        <label class="adm-field">
          <span>Año</span>
          <input v-model.number="form.year" class="adm-input" type="number" min="1950" max="2100" />
        </label>
        <label class="adm-field">
          <span>País</span>
          <input v-model.trim="form.country" class="adm-input" type="text" placeholder="Cuba" />
        </label>
        <label class="adm-field">
          <span>Canal</span>
          <select v-model="form.channel" class="adm-select">
            <option v-for="c in channels" :key="c" :value="c">{{ c }}</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Temporadas</span>
          <input v-model.number="form.seasons" class="adm-input" type="number" min="0" />
        </label>
        <div class="adm-form-actions adm-span-2">
          <button type="button" class="adm-btn adm-btn-ghost" @click="modalOpen = false">Cancelar</button>
          <button type="submit" class="adm-btn adm-btn-accent">
            <GlyphIcon name="check" :size="16" />
            {{ editingSlug ? 'Guardar' : 'Adicionar' }}
          </button>
        </div>
      </form>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { contents, seriesBySlug } from '@/mocks/data'
import { channels, seriesExtra } from '@/mocks/adminData'

// Filas de demostración sembradas con el catálogo real (edición local,
// como en el panel de Picta; el backend las persistirá más adelante)
const rows = ref(
  Object.entries(seriesBySlug).map(([slug, s]) => {
    const extra = seriesExtra[slug] || { country: 'Cuba', channel: 'Mochila Studios' }
    const content = contents.find((c) => c.slug === slug)
    return {
      slug,
      name: content?.title || slug,
      seasons: s.total_seasons,
      episodes: s.total_episodes,
      year: content?.release_year || 2024,
      country: extra.country,
      channel: extra.channel,
    }
  }),
)

const query = ref('')
const channel = ref('all')

const filtered = computed(() => {
  let list = rows.value
  const q = query.value.trim().toLowerCase()
  if (q) list = list.filter((r) => r.name.toLowerCase().includes(q))
  if (channel.value !== 'all') list = list.filter((r) => r.channel === channel.value)
  return list
})

const modalOpen = ref(false)
const editingSlug = ref(null)
const blank = () => ({ name: '', year: new Date().getFullYear(), country: 'Cuba', channel: channels[0], seasons: 1 })
const form = reactive(blank())

function openCreate() {
  editingSlug.value = null
  Object.assign(form, blank())
  modalOpen.value = true
}

function openEdit(row) {
  editingSlug.value = row.slug
  Object.assign(form, { name: row.name, year: row.year, country: row.country, channel: row.channel, seasons: row.seasons })
  modalOpen.value = true
}

function save() {
  if (editingSlug.value) {
    const idx = rows.value.findIndex((r) => r.slug === editingSlug.value)
    rows.value[idx] = { ...rows.value[idx], ...form }
    notify('Serie actualizada', `«${form.name}» se guardó correctamente.`)
  } else {
    const slug = `${form.name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-${Date.now()}`
    rows.value.unshift({ slug, episodes: 0, ...form })
    notify('Serie adicionada', `«${form.name}» se añadió al listado.`)
  }
  modalOpen.value = false
}

function remove(row) {
  Swal.fire({
    icon: 'warning',
    title: '¿Eliminar serie?',
    text: `«${row.name}» y sus temporadas dejarán de listarse.`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
  }).then((r) => {
    if (!r.isConfirmed) return
    rows.value = rows.value.filter((x) => x.slug !== row.slug)
    notify('Serie eliminada', `«${row.name}» se dio de baja.`)
  })
}

function notify(title, text) {
  Swal.fire({
    icon: 'success',
    title,
    text,
    confirmButtonText: 'Aceptar',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
    confirmButtonColor: 'var(--accent)',
  })
}

function refresh() {
  notify('Listado actualizado', 'Se recargaron las series.')
}
</script>
