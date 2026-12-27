<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Publicaciones</h1>
        <p>Contenido del catálogo: lo que se publica aquí se puede mostrar en la página principal.</p>
      </div>
      <div class="adm-actions">
        <button type="button" class="adm-btn adm-btn-ghost" @click="refresh">
          <GlyphIcon name="refresh" :size="16" />
          Actualizar
        </button>
        <button type="button" class="adm-btn adm-btn-primary" @click="goCreate">
          <GlyphIcon name="plus" :size="16" />
          Adicionar
        </button>
      </div>
    </div>

    <!-- Filtros -->
    <div class="adm-card" style="margin-bottom: 1.3rem">
      <div class="adm-filters">
        <label class="adm-field">
          <span>Visibilidad</span>
          <select v-model="filters.visibility" class="adm-select">
            <option value="all">Ver todos</option>
            <option value="published">Publicados</option>
            <option value="draft">Borradores</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Tipo de publicación</span>
          <select v-model="filters.type" class="adm-select">
            <option value="all">Ver todos</option>
            <option value="movie">Película</option>
            <option value="serie">Serie</option>
            <option value="music">Música</option>
            <option value="document">Documento</option>
            <option value="archive">Archivo</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Género</span>
          <select v-model="filters.genre" class="adm-select">
            <option value="all">Ver todos</option>
            <option v-for="g in genres" :key="g.id" :value="g.id">{{ g.name }}</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Filtrar publicación</span>
          <span class="adm-search">
            <GlyphIcon name="search" :size="16" />
            <input v-model="filters.query" type="search" class="adm-input" placeholder="Buscar por nombre…" />
          </span>
        </label>
      </div>
    </div>

    <!-- Tabla -->
    <div class="adm-card">
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Publicación</th>
              <th>Tipo</th>
              <th>Género</th>
              <th>Fecha</th>
              <th>Vistas</th>
              <th>Estado</th>
              <th>Portada</th>
              <th>Operaciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in filtered" :key="item.id">
              <td>
                <div class="adm-cell-media">
                  <img :src="item.poster_url" :alt="item.title" loading="lazy" />
                  <span class="adm-cell-text">
                    <strong>{{ item.title }}</strong>
                    <small>{{ item.description || 'Sin descripción' }}</small>
                  </span>
                </div>
              </td>
              <td>
                <span class="adm-ico" :style="{ '--tone': typeTone(item.type) }">
                  <GlyphIcon :name="typeGlyph(item.type)" :size="16" />
                </span>
              </td>
              <td>{{ item.genre?.name || '—' }}</td>
              <td>{{ item.release_year || '—' }}</td>
              <td>{{ (item.views_count || 0).toLocaleString('es') }}</td>
              <td>
                <span class="adm-pill" :class="item.is_active ? 'is-green' : 'is-amber'">
                  {{ item.is_active ? 'Publicado' : 'Borrador' }}
                </span>
              </td>
              <td>
                <span v-if="admin.heroSlug === item.slug" class="adm-pill is-pink">
                  <GlyphIcon name="star" :size="12" />
                  Destacado
                </span>
                <span v-else-if="admin.hiddenIds.includes(item.id)" class="adm-pill is-gray">Oculto</span>
                <span v-else class="adm-pill is-green">Visible</span>
              </td>
              <td>
                <div class="adm-ops">
                  <button
                    type="button"
                    class="adm-op is-star"
                    :class="{ on: admin.heroSlug === item.slug }"
                    :title="admin.heroSlug === item.slug ? 'Quitar de destacado' : 'Destacar en la portada'"
                    @click="toggleHero(item)"
                  >
                    <GlyphIcon name="star" :size="16" />
                  </button>
                  <button
                    type="button"
                    class="adm-op is-eye"
                    :class="{ on: !admin.hiddenIds.includes(item.id) }"
                    :title="admin.hiddenIds.includes(item.id) ? 'Mostrar en la portada' : 'Ocultar de la portada'"
                    @click="admin.toggleHidden(item.id)"
                  >
                    <GlyphIcon name="eye" :size="16" />
                  </button>
                  <button type="button" class="adm-op is-edit" title="Editar" @click="openEdit(item)">
                    <GlyphIcon name="pencil" :size="16" />
                  </button>
                  <button type="button" class="adm-op is-del" title="Eliminar" @click="remove(item)">
                    <GlyphIcon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!filtered.length">
              <td colspan="8" class="adm-empty">No hay publicaciones que coincidan con los filtros.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="adm-card-head" style="border-bottom: 0; border-top: 1px solid var(--border)">
        <h2>1–{{ filtered.length }} de {{ admin.catalog.length }}</h2>
        <span class="adm-pill is-gray">{{ admin.catalog.length }} publicaciones en el catálogo</span>
      </div>
    </div>

    <!-- Formulario de alta / edición -->
    <AppModal v-if="modalOpen" :label="editingId ? 'Editar publicación' : 'Adicionar publicación'" @close="closeModal">
      <form class="adm-form" @submit.prevent="save">
        <label class="adm-field">
          <span>Título (requerido)</span>
          <input v-model.trim="form.title" class="adm-input" type="text" maxlength="90" placeholder="Nombre de la publicación" required />
        </label>
        <label class="adm-field">
          <span>Tipo (requerido)</span>
          <select v-model="form.type" class="adm-select" required>
            <option value="movie">Película</option>
            <option value="serie">Serie</option>
            <option value="music">Música</option>
            <option value="document">Documento</option>
            <option value="archive">Archivo</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Género (requerido)</span>
          <select v-model.number="form.genre_id" class="adm-select" required>
            <option v-for="g in genres" :key="g.id" :value="g.id">{{ g.name }}</option>
          </select>
        </label>
        <label class="adm-field">
          <span>Año de estreno</span>
          <input v-model.number="form.release_year" class="adm-input" type="number" min="1900" max="2100" />
        </label>
        <label class="adm-field adm-span-2">
          <span>Descripción (requerida)</span>
          <textarea v-model.trim="form.description" class="adm-textarea" maxlength="3000" placeholder="Descripción de la publicación" required />
        </label>
        <label class="adm-field adm-span-2">
          <span>Imagen de portada (URL)</span>
          <input v-model.trim="form.poster_url" class="adm-input" type="url" placeholder="https://… (opcional, se genera una si se deja vacío)" />
        </label>
        <label class="adm-field">
          <span>Estado</span>
          <select v-model="form.status" class="adm-select">
            <option value="published">Publicado</option>
            <option value="draft">Borrador</option>
          </select>
        </label>
        <div class="adm-field">
          <span>Portada</span>
          <button
            type="button"
            class="adm-switch"
            :class="{ on: form.visible }"
            role="switch"
            :aria-checked="form.visible"
            @click="form.visible = !form.visible"
          >
            <span class="adm-switch-text">
              <strong>Visible en la página principal</strong>
              <small>Aparece en las secciones de la Home</small>
            </span>
            <span class="adm-toggle" />
          </button>
        </div>

        <div class="adm-form-actions adm-span-2">
          <button type="button" class="adm-btn adm-btn-ghost" @click="closeModal">Cancelar</button>
          <button type="submit" class="adm-btn adm-btn-accent">
            <GlyphIcon name="check" :size="16" />
            {{ editingId ? 'Guardar cambios' : 'Adicionar' }}
          </button>
        </div>
      </form>
    </AppModal>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { genres } from '@/mocks/data'
import { useAdminStore } from '@/stores/admin'

const router = useRouter()
const admin = useAdminStore()

const filters = reactive({ visibility: 'all', type: 'all', genre: 'all', query: '' })

const TYPE_META = {
  movie: { label: 'Película', glyph: 'film', tone: '#f472b6' },
  serie: { label: 'Serie', glyph: 'tv', tone: '#fbbf24' },
  music: { label: 'Música', glyph: 'music', tone: '#22d3ee' },
  document: { label: 'Documento', glyph: 'book', tone: '#34d399' },
  archive: { label: 'Archivo', glyph: 'layers', tone: '#a78bfa' },
}
const typeGlyph = (t) => TYPE_META[t]?.glyph || 'film'
const typeTone = (t) => TYPE_META[t]?.tone || '#8b5cf6'

const filtered = computed(() => {
  let list = [...admin.catalog]
  if (filters.visibility === 'published') list = list.filter((c) => c.is_active)
  if (filters.visibility === 'draft') list = list.filter((c) => !c.is_active)
  if (filters.type !== 'all') list = list.filter((c) => c.type === filters.type)
  if (filters.genre !== 'all') list = list.filter((c) => c.genre_id === filters.genre)
  const q = filters.query.trim().toLowerCase()
  if (q) list = list.filter((c) => c.title.toLowerCase().includes(q))
  return list
})

// ---- Alta / edición ----
// El alta completa vive en /panel/publicaciones/adicionar (estilo Picta);
// el modal de esta tabla se queda para editar.
const modalOpen = ref(false)
const editingId = ref(null)
const blank = () => ({
  title: '',
  type: 'movie',
  genre_id: genres[0].id,
  release_year: new Date().getFullYear(),
  description: '',
  poster_url: '',
  status: 'published',
  visible: true,
})
const form = reactive(blank())

function goCreate() {
  router.push({ name: 'AdminPublicationAdd' })
}

function openEdit(item) {
  editingId.value = item.id
  Object.assign(form, {
    title: item.title,
    type: item.type,
    genre_id: item.genre_id,
    release_year: item.release_year,
    description: item.description,
    poster_url: item.poster_url || '',
    status: item.is_active ? 'published' : 'draft',
    visible: !admin.hiddenIds.includes(item.id),
  })
  modalOpen.value = true
}

function closeModal() {
  modalOpen.value = false
}

function save() {
  const payload = { ...form }
  if (editingId.value) {
    admin.updatePublication(editingId.value, {
      title: payload.title,
      type: payload.type,
      genre_id: payload.genre_id,
      release_year: payload.release_year,
      description: payload.description,
      is_active: payload.status === 'published',
      ...(payload.poster_url ? { poster_url: payload.poster_url } : {}),
    })
    applyVisibility(editingId.value, payload.visible)
    toast('Publicación actualizada', 'Los cambios ya se ven en la página principal.')
  } else {
    const created = admin.addPublication(payload)
    applyVisibility(created.id, payload.visible)
    toast('Publicación adicionar', `${created.title} ya está en el catálogo de Mochila.`)
  }
  closeModal()
}

function applyVisibility(id, visible) {
  const hidden = admin.hiddenIds.includes(id)
  if (visible && hidden) admin.toggleHidden(id)
  if (!visible && !hidden) admin.toggleHidden(id)
}

function toggleHero(item) {
  if (admin.heroSlug === item.slug) {
    Swal.fire({
      icon: 'info',
      title: 'Sin destacado',
      text: 'Se quitó el destacado de la página principal.',
      confirmButtonText: 'Aceptar',
      background: 'var(--bg-elevated)',
      color: 'var(--text)',
      confirmButtonColor: 'var(--accent)',
    })
    admin.setHero('')
  } else {
    admin.setHero(item.slug)
    toast('Nuevo destacado', `«${item.title}» encabeza ahora la página principal.`)
  }
}

function remove(item) {
  Swal.fire({
    icon: 'warning',
    title: '¿Eliminar publicación?',
    text: `«${item.title}» dejará de mostrarse en el catálogo y en la portada.`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
  }).then((result) => {
    if (!result.isConfirmed) return
    admin.removePublication(item.id)
    toast('Publicación eliminada', `«${item.title}» se dio de baja del catálogo.`)
  })
}

function toast(title, text) {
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
  toast('Lista actualizada', 'Se recargó el catálogo de publicaciones.')
}
</script>
