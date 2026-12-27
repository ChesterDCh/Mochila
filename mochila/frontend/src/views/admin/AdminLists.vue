<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Listas de reproducción</h1>
        <p>Listas del catálogo y de la comunidad en Mochila.</p>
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
          <span>Canal</span>
          <select v-model="channel" class="adm-select">
            <option value="all">Buscar canal…</option>
            <option v-for="c in channels" :key="c" :value="c">{{ c }}</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Filtrar…</span>
          <span class="adm-search">
            <GlyphIcon name="search" :size="16" />
            <input v-model="query" type="search" class="adm-input" placeholder="Nombre de la lista…" />
          </span>
        </label>
      </div>
    </div>

    <div class="adm-card">
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Nombre</th>
              <th>Fecha creación</th>
              <th>Tiempo</th>
              <th>Canal</th>
              <th>Alcance</th>
              <th>Operaciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in filtered" :key="row.id">
              <td>
                <div class="adm-cell-media" style="min-width: 220px">
                  <span class="adm-ico" style="--tone: #a78bfa">
                    <GlyphIcon name="list" :size="16" />
                  </span>
                  <span class="adm-cell-text">
                    <strong>{{ row.title }}</strong>
                    <small>{{ row.items }} elemento{{ row.items === 1 ? '' : 's' }}</small>
                  </span>
                </div>
              </td>
              <td>{{ row.created }}</td>
              <td><span class="adm-pill is-gray">{{ row.ago }}</span></td>
              <td><span class="adm-pill"><GlyphIcon name="tv" :size="12" /> {{ row.channel }}</span></td>
              <td>
                <span class="adm-pill" :class="row.scope === 'Pública' ? 'is-green' : 'is-gray'">
                  <GlyphIcon name="globe" :size="12" />
                  {{ row.scope }}
                </span>
              </td>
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
              <td colspan="6" class="adm-empty">No hay listas que coincidan con el filtro.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="adm-card-head" style="border-bottom: 0; border-top: 1px solid var(--border)">
        <h2>1–{{ filtered.length }} de {{ rows.length }}</h2>
      </div>
    </div>

    <AppModal v-if="modalOpen" :label="editingId ? 'Editar lista' : 'Adicionar lista'" @close="modalOpen = false">
      <form class="adm-form" @submit.prevent="save">
        <label class="adm-field adm-span-2">
          <span>Nombre (requerido)</span>
          <input v-model.trim="form.title" class="adm-input" type="text" required placeholder="Nombre de la lista" />
        </label>
        <label class="adm-field">
          <span>Canal</span>
          <select v-model="form.channel" class="adm-select">
            <option v-for="c in channels" :key="c" :value="c">{{ c }}</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Alcance</span>
          <select v-model="form.scope" class="adm-select">
            <option>Pública</option>
            <option>Local</option>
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
import { mockPlaylists } from '@/mocks/data'
import { channels, listDates } from '@/mocks/adminData'

let seq = 0
const rows = ref(
  mockPlaylists.map((p) => {
    const extra = listDates[p.id] || { created: '27/12/26', ago: 'Hace unos días', scope: 'Local' }
    return {
      id: ++seq,
      title: p.title,
      items: (p.items || []).length || (p.songs || []).length,
      created: extra.created,
      ago: extra.ago,
      channel: 'Mochila Studios',
      scope: p.is_public ? 'Pública' : extra.scope,
    }
  }),
)

const query = ref('')
const channel = ref('all')

const filtered = computed(() => {
  let list = rows.value
  const q = query.value.trim().toLowerCase()
  if (q) list = list.filter((r) => r.title.toLowerCase().includes(q))
  if (channel.value !== 'all') list = list.filter((r) => r.channel === channel.value)
  return list
})

const modalOpen = ref(false)
const editingId = ref(null)
const blank = () => ({ title: '', channel: channels[0], scope: 'Local' })
const form = reactive(blank())

function openCreate() {
  editingId.value = null
  Object.assign(form, blank())
  modalOpen.value = true
}

function openEdit(row) {
  editingId.value = row.id
  Object.assign(form, { title: row.title, channel: row.channel, scope: row.scope })
  modalOpen.value = true
}

function save() {
  if (editingId.value) {
    const idx = rows.value.findIndex((r) => r.id === editingId.value)
    rows.value[idx] = { ...rows.value[idx], ...form }
    notify('Lista actualizada', `«${form.title}» se guardó correctamente.`)
  } else {
    const today = new Date().toLocaleDateString('es-CU', { day: '2-digit', month: '2-digit', year: '2-digit' })
    rows.value.unshift({ id: ++seq, items: 0, created: today, ago: 'Recién creada', ...form })
    notify('Lista adicionada', `«${form.title}» se añadió al listado.`)
  }
  modalOpen.value = false
}

function remove(row) {
  Swal.fire({
    icon: 'warning',
    title: '¿Eliminar lista?',
    text: `«${row.title}» dejará de listarse.`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
  }).then((r) => {
    if (!r.isConfirmed) return
    rows.value = rows.value.filter((x) => x.id !== row.id)
    notify('Lista eliminada', `«${row.title}» se dio de baja.`)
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
  notify('Listado actualizado', 'Se recargaron las listas de reproducción.')
}
</script>
