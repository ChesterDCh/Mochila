<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Comentarios</h1>
        <p>Moderación de comentarios del catálogo: aprueba u oculta los mensajes.</p>
      </div>
      <div class="adm-actions">
        <select v-model="status" class="adm-select" style="width: auto" aria-label="Estado">
          <option value="all">Ver todos</option>
          <option value="approved">Aprobados</option>
          <option value="pending">Pendientes</option>
        </select>
        <button type="button" class="adm-btn adm-btn-ghost" @click="refresh">
          <GlyphIcon name="refresh" :size="16" />
          Actualizar
        </button>
      </div>
    </div>

    <div class="adm-card">
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Usuario</th>
              <th>Contenido</th>
              <th>Comentario</th>
              <th>Fecha</th>
              <th>Estado</th>
              <th>Operaciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in filtered" :key="row.id">
              <td>
                <div class="adm-cell-media" style="min-width: 170px">
                  <img :src="row.avatar" :alt="row.user" style="border-radius: 50%; width: 38px; height: 38px" />
                  <span class="adm-cell-text"><strong>{{ row.user }}</strong></span>
                </div>
              </td>
              <td>{{ row.content }}</td>
              <td style="min-width: 280px; color: var(--text-dim)">{{ row.text }}</td>
              <td style="white-space: nowrap; color: var(--text-faint)">{{ row.date }}</td>
              <td>
                <span class="adm-pill" :class="row.approved ? 'is-green' : 'is-amber'">
                  {{ row.approved ? 'Aprobado' : 'Pendiente' }}
                </span>
              </td>
              <td>
                <div class="adm-ops">
                  <button
                    type="button"
                    class="adm-op"
                    :class="row.approved ? 'is-eye on' : 'is-edit'"
                    :title="row.approved ? 'Ocultar comentario' : 'Aprobar comentario'"
                    @click="toggle(row)"
                  >
                    <GlyphIcon :name="row.approved ? 'close' : 'check'" :size="16" />
                  </button>
                  <button type="button" class="adm-op is-del" title="Eliminar" @click="remove(row)">
                    <GlyphIcon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!filtered.length">
              <td colspan="6" class="adm-empty">No hay comentarios con ese estado.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="adm-card-head" style="border-bottom: 0; border-top: 1px solid var(--border)">
        <h2>1–{{ filtered.length }} de {{ rows.length }}</h2>
        <span class="adm-pill is-gray">{{ pendingCount }} pendiente{{ pendingCount === 1 ? '' : 's' }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { commentsByContentId, contents } from '@/mocks/data'

const contentTitle = (id) => contents.find((c) => c.id === id)?.title || 'Contenido'

// Aplanamos los comentarios mock (mutan en runtime al aprobar/ocultar)
const rows = ref(
  Object.values(commentsByContentId)
    .flat()
    .map((c) => ({
      id: c.id,
      user: c.user?.name || 'Usuario',
      avatar: c.user?.avatar_url || 'https://i.pravatar.cc/150?img=1',
      content: contentTitle(c.content_id),
      text: c.comment_text,
      date: new Date(c.created_at).toLocaleDateString('es-CU', { day: '2-digit', month: '2-digit', year: '2-digit' }),
      approved: c.is_approved,
      ref: c,
    })),
)

const status = ref('all')

const filtered = computed(() => {
  if (status.value === 'approved') return rows.value.filter((r) => r.approved)
  if (status.value === 'pending') return rows.value.filter((r) => !r.approved)
  return rows.value
})

const pendingCount = computed(() => rows.value.filter((r) => !r.approved).length)

function toggle(row) {
  row.approved = !row.approved
  row.ref.is_approved = row.approved // el mock real: contentService.getComments filtra por aquí
  notify(
    row.approved ? 'Comentario aprobado' : 'Comentario ocultado',
    row.approved ? 'Ya se muestra en el contenido.' : 'Dejó de mostrarse en el contenido.',
  )
}

function remove(row) {
  Swal.fire({
    icon: 'warning',
    title: '¿Eliminar comentario?',
    text: `El mensaje de ${row.user} se borrará definitivamente.`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
  }).then((r) => {
    if (!r.isConfirmed) return
    const list = Object.values(commentsByContentId).flat()
    const idx = list.findIndex((c) => c.id === row.id)
    if (idx >= 0) {
      const target = list[idx]
      const arr = commentsByContentId[target.content_id]
      const inner = arr.findIndex((c) => c.id === row.id)
      if (inner >= 0) arr.splice(inner, 1)
    }
    rows.value = rows.value.filter((x) => x.id !== row.id)
    notify('Comentario eliminado', `El mensaje de ${row.user} se borró.`)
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
  notify('Comentarios actualizados', `Se cargaron ${rows.value.length} comentarios.`)
}
</script>
