<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Sugerencias de contenido</h1>
        <p>Peticiones de la comunidad: qué quieren ver en Mochila.</p>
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

    <div class="adm-card">
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Nombre</th>
              <th>Tipología</th>
              <th>Descripción</th>
              <th>Fecha</th>
              <th>Operaciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rows" :key="row.id">
              <td><strong style="font-size: 0.9rem">{{ row.name }}</strong></td>
              <td>
                <span class="adm-pill" :class="kindTone(row.kind)">{{ row.kind }}</span>
              </td>
              <td style="min-width: 280px; color: var(--text-dim)">{{ row.description }}</td>
              <td style="white-space: nowrap; color: var(--text-faint)">{{ row.date }}</td>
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
            <tr v-if="!rows.length">
              <td colspan="5" class="adm-empty">No quedan sugerencias en esta página.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="adm-card-head" style="border-bottom: 0; border-top: 1px solid var(--border)">
        <h2>1–{{ rows.length }} de {{ total }}</h2>
        <span class="adm-pill is-gray">Página 1</span>
      </div>
    </div>

    <AppModal v-if="modalOpen" :label="editingId ? 'Editar sugerencia' : 'Adicionar sugerencia'" @close="modalOpen = false">
      <form class="adm-form" @submit.prevent="save">
        <label class="adm-field adm-span-2">
          <span>Nombre (requerido)</span>
          <input v-model.trim="form.name" class="adm-input" type="text" required maxlength="90" placeholder="Título sugerido" />
        </label>
        <label class="adm-field">
          <span>Tipología</span>
          <select v-model="form.kind" class="adm-select">
            <option>Película</option>
            <option>Serie</option>
            <option>Audiovisual</option>
            <option>Cultural</option>
            <option>Informativo</option>
          </select>
        </label>
        <label class="adm-field adm-span-2">
          <span>Descripción</span>
          <textarea v-model.trim="form.description" class="adm-textarea" placeholder="Detalle de la sugerencia" />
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
import { reactive, ref } from 'vue'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { suggestions } from '@/mocks/adminData'

// Copia local de trabajo: aquí se editan/borran sin tocar el catálogo
const total = ref(334) // total simulado del panel de Picta
const rows = ref([...suggestions])

const KIND_TONES = { Película: 'is-pink', Serie: 'is-amber', Audiovisual: '', Cultural: 'is-green', Informativo: 'is-gray' }
const kindTone = (kind) => KIND_TONES[kind] ?? ''

const modalOpen = ref(false)
const editingId = ref(null)
const blank = () => ({ name: '', kind: 'Película', description: '' })
const form = reactive(blank())

function openCreate() {
  editingId.value = null
  Object.assign(form, blank())
  modalOpen.value = true
}

function openEdit(row) {
  editingId.value = row.id
  Object.assign(form, { name: row.name, kind: row.kind, description: row.description })
  modalOpen.value = true
}

function save() {
  const now = new Date().toLocaleString('es-CU', { dateStyle: 'short', timeStyle: 'short' })
  if (editingId.value) {
    const idx = rows.value.findIndex((r) => r.id === editingId.value)
    rows.value[idx] = { ...rows.value[idx], ...form }
    notify('Sugerencia actualizada', `«${form.name}» se guardó correctamente.`)
  } else {
    rows.value.unshift({ id: Date.now(), date: now, ...form })
    total.value += 1
    notify('Sugerencia adicionada', `«${form.name}» se añadió al listado.`)
  }
  modalOpen.value = false
}

function remove(row) {
  Swal.fire({
    icon: 'warning',
    title: '¿Eliminar sugerencia?',
    text: `«${row.name}» se quitará de la lista de peticiones.`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
  }).then((r) => {
    if (!r.isConfirmed) return
    rows.value = rows.value.filter((x) => x.id !== row.id)
    total.value = Math.max(0, total.value - 1)
    notify('Sugerencia eliminada', `«${row.name}» se dio de baja.`)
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
  notify('Listado actualizado', `Se cargaron ${rows.value.length} sugerencias (página 1 de ${Math.ceil(total.value / 10)}).`)
}
</script>
