<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Temporadas</h1>
        <p>Temporadas de las series del catálogo, con sus capítulos y canal.</p>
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
          <span>Serie</span>
          <span class="adm-search">
            <GlyphIcon name="search" :size="16" />
            <input v-model="query" type="search" class="adm-input" placeholder="Filtrar por serie…" />
          </span>
        </label>
      </div>
    </div>

    <div class="adm-card">
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Serie</th>
              <th>Temporada</th>
              <th>Capítulos</th>
              <th>Canal</th>
              <th>Operaciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in filtered" :key="row.id">
              <td>
                <div class="adm-cell-media" style="min-width: 200px">
                  <span class="adm-ico" style="--tone: #60a5fa">
                    <GlyphIcon name="tv" :size="16" />
                  </span>
                  <span class="adm-cell-text"><strong>{{ row.series }}</strong></span>
                </div>
              </td>
              <td><span class="adm-pill is-amber">{{ row.title }}</span></td>
              <td><span class="adm-pill is-green">{{ row.episodes }} capítulo{{ row.episodes > 1 ? 's' : '' }}</span></td>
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
              <td colspan="5" class="adm-empty">No hay temporadas que coincidan con el filtro.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="adm-card-head" style="border-bottom: 0; border-top: 1px solid var(--border)">
        <h2>1–{{ filtered.length }} de {{ rows.length }}</h2>
      </div>
    </div>

    <AppModal v-if="modalOpen" :label="editingId ? 'Editar temporada' : 'Adicionar temporada'" @close="modalOpen = false">
      <form class="adm-form" @submit.prevent="save">
        <label class="adm-field">
          <span>Serie (requerida)</span>
          <select v-model="form.series" class="adm-select" required>
            <option v-for="name in seriesNames" :key="name" :value="name">{{ name }}</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Nombre de la temporada</span>
          <input v-model.trim="form.title" class="adm-input" type="text" placeholder="Temporada 1" required />
        </label>
        <label class="adm-field">
          <span>Capítulos</span>
          <input v-model.number="form.episodes" class="adm-input" type="number" min="0" />
        </label>
        <label class="adm-field">
          <span>Canal</span>
          <select v-model="form.channel" class="adm-select">
            <option v-for="c in channels" :key="c" :value="c">{{ c }}</option>
          </select>
        </label>
        <div class="adm-form-actions adm-span-2">
          <button type="button" class="adm-btn adm-btn-ghost" @click="modalOpen = false">Cancelar</button>
          <button type="submit" class="adm-btn adm-btn-accent">
            <GlyphIcon name="check" :size="16" />
            {{ editingId ? 'Guardar' : 'Adicionar' }}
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

let seq = 0
const rows = ref(
  Object.entries(seriesBySlug).flatMap(([slug, s]) => {
    const content = contents.find((c) => c.slug === slug)
    const extra = seriesExtra[slug] || { channel: 'Mochila Studios' }
    return s.seasons.map((season) => ({
      id: ++seq,
      series: content?.title || slug,
      title: season.title,
      episodes: season.episodes.length,
      channel: extra.channel,
    }))
  }),
)

const query = ref('')

const filtered = computed(() => {
  const q = query.value.trim().toLowerCase()
  return q ? rows.value.filter((r) => r.series.toLowerCase().includes(q)) : rows.value
})

const seriesNames = computed(() => [...new Set(rows.value.map((r) => r.series))])

const modalOpen = ref(false)
const editingId = ref(null)
const blank = () => ({ series: seriesNames.value[0] || '', title: '', episodes: 8, channel: channels[0] })
const form = reactive(blank())

function openCreate() {
  editingId.value = null
  Object.assign(form, blank())
  modalOpen.value = true
}

function openEdit(row) {
  editingId.value = row.id
  Object.assign(form, { series: row.series, title: row.title, episodes: row.episodes, channel: row.channel })
  modalOpen.value = true
}

function save() {
  if (editingId.value) {
    const idx = rows.value.findIndex((r) => r.id === editingId.value)
    rows.value[idx] = { ...rows.value[idx], ...form }
    notify('Temporada actualizada', `«${form.title}» de ${form.series} se guardó.`)
  } else {
    rows.value.unshift({ id: ++seq, ...form })
    notify('Temporada adicionada', `«${form.title}» de ${form.series} se añadió.`)
  }
  modalOpen.value = false
}

function remove(row) {
  Swal.fire({
    icon: 'warning',
    title: '¿Eliminar temporada?',
    text: `«${row.title}» de ${row.series} dejará de listarse.`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
  }).then((r) => {
    if (!r.isConfirmed) return
    rows.value = rows.value.filter((x) => x.id !== row.id)
    notify('Temporada eliminada', `«${row.title}» se dio de baja.`)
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
  notify('Listado actualizado', 'Se recargaron las temporadas.')
}
</script>
