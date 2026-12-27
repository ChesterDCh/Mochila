<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Página principal</h1>
        <p>Configura qué se visualiza en la portada de Mochila. Los cambios se aplican de inmediato.</p>
      </div>
      <div class="adm-actions">
        <button type="button" class="adm-btn adm-btn-ghost" @click="reset">
          <GlyphIcon name="refresh" :size="16" />
          Restablecer
        </button>
        <router-link :to="{ name: 'Home' }" class="adm-btn adm-btn-accent">
          <GlyphIcon name="arrow-up-right" :size="16" />
          Ver la portada
        </router-link>
      </div>
    </div>

    <div class="portada-grid">
      <!-- Banner destacado -->
      <section class="adm-card">
        <div class="adm-card-head">
          <h2>Banner destacado</h2>
          <span v-if="admin.hero" class="adm-pill is-pink">Activo</span>
        </div>
        <div class="adm-card-body">
          <label class="adm-field">
            <span>Contenido que encabeza la página principal</span>
            <select class="adm-select" :value="admin.heroSlug" @change="admin.setHero($event.target.value)">
              <option value="">— Sin destacado (primero del catálogo) —</option>
              <option v-for="item in admin.catalog" :key="item.id" :value="item.slug">{{ item.title }}</option>
            </select>
          </label>

          <div v-if="admin.hero" class="hero-preview">
            <img :src="admin.hero.backdrop_url || admin.hero.poster_url" :alt="admin.hero.title" />
            <div class="hero-preview-info">
              <strong>{{ admin.hero.title }}</strong>
              <span>{{ admin.hero.release_year }} · {{ admin.hero.genre?.name || 'Sin género' }}<template v-if="admin.hero.rating"> · ★ {{ admin.hero.rating }}</template></span>
              <p>{{ admin.hero.description }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Secciones -->
      <section class="adm-card">
        <div class="adm-card-head">
          <h2>Secciones de la página principal</h2>
        </div>
        <div class="adm-card-body">
          <button
            v-for="sec in sectionList"
            :key="sec.key"
            type="button"
            class="adm-switch"
            :class="{ on: admin.sections[sec.key] }"
            role="switch"
            :aria-checked="admin.sections[sec.key]"
            @click="admin.setSection(sec.key, !admin.sections[sec.key])"
          >
            <span class="adm-switch-text">
              <strong>{{ sec.label }}</strong>
              <small>{{ sec.hint }}</small>
            </span>
            <span class="adm-toggle" />
          </button>
        </div>
      </section>
    </div>

    <!-- Chips de categorías -->
    <section class="adm-card">
      <div class="adm-card-head">
        <h2>Categorías (chips de la portada)</h2>
        <span class="adm-pill is-gray">{{ visibleChips }} de {{ chips.length }} visibles</span>
      </div>
      <div class="adm-card-body">
        <div class="chip-grid">
          <button
            v-for="chip in chips"
            :key="chip.label"
            type="button"
            class="chip-toggle"
            :class="{ off: admin.hiddenChips.includes(chip.label) }"
            @click="admin.toggleChip(chip.label)"
          >
            <img :src="chip.icon" alt="" />
            <span>{{ chip.label }}</span>
            <GlyphIcon :name="admin.hiddenChips.includes(chip.label) ? 'close' : 'check'" :size="15" />
          </button>
        </div>
      </div>
    </section>

    <!-- Contenido oculto -->
    <section class="adm-card">
      <div class="adm-card-head">
        <h2>Contenido oculto en la portada</h2>
        <button
          type="button"
          class="adm-btn adm-btn-ghost adm-btn-sm"
          :disabled="!admin.hiddenItems.length"
          @click="admin.restoreAllHidden()"
        >
          Restaurar todos
        </button>
      </div>
      <div class="adm-card-body">
        <p v-if="!admin.hiddenItems.length" class="adm-empty" style="padding: 1.2rem 0">
          No hay nada oculto: todo el catálogo visible se muestra en la página principal.
        </p>
        <div v-else class="hidden-list">
          <div v-for="item in admin.hiddenItems" :key="item.id" class="hidden-item">
            <img :src="item.poster_url" :alt="item.title" loading="lazy" />
            <span class="hidden-item-text">
              <strong>{{ item.title }}</strong>
              <small>{{ item.release_year }} · {{ item.genre?.name || '—' }}</small>
            </span>
            <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" @click="admin.toggleHidden(item.id)">
              Restaurar
            </button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { useAdminStore } from '@/stores/admin'

import iconTerreno from '@/assets/icons/de-mi-terruno.png'
import iconEducacion from '@/assets/icons/educacion.png'
import iconEstanquillo from '@/assets/icons/estanquillo.png'
import iconCuba from '@/assets/icons/me-dicen-cuba.png'
import iconMundo from '@/assets/icons/somos-el-mundo.png'
import iconUtilisimo from '@/assets/icons/utilisimo.png'
import iconApps from '@/assets/icons/aplicaciones.png'

const admin = useAdminStore()

const sectionList = [
  { key: 'categorias', label: 'Categorías', hint: 'La franja de chips: De mi terruño, Estanquillo…' },
  { key: 'continueWatching', label: 'Continuar viendo', hint: 'Reanuda donde lo dejaste (solo con sesión)' },
  { key: 'recientes', label: 'Recientes', hint: 'Rejilla con los títulos más nuevos' },
  { key: 'tendencias', label: 'Tendencias', hint: 'Lo más visto del catálogo' },
  { key: 'colecciones', label: 'Colecciones', hint: 'Filas de colecciones destacadas' },
  { key: 'generos', label: 'Géneros', hint: 'Filas por género (Acción, Drama…)' },
]

// Mismos chips que usa Home.vue
const chips = [
  { label: 'De mi terruño', icon: iconTerreno },
  { label: 'Educación para todos', icon: iconEducacion },
  { label: 'Estanquillo', icon: iconEstanquillo },
  { label: 'Me dicen Cuba', icon: iconCuba },
  { label: 'Somos el mundo', icon: iconMundo },
  { label: 'Utilísimo', icon: iconUtilisimo },
  { label: 'Aplicaciones', icon: iconApps },
]

const visibleChips = computed(() => chips.filter((c) => !admin.hiddenChips.includes(c.label)).length)

function reset() {
  Swal.fire({
    icon: 'warning',
    title: '¿Restablecer la portada?',
    text: 'Se borran las altas, ediciones y ajustes del Panel de Control y la Home vuelve a su estado inicial.',
    showCancelButton: true,
    confirmButtonText: 'Sí, restablecer',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
  }).then((result) => {
    if (!result.isConfirmed) return
    admin.resetHome()
    Swal.fire({
      icon: 'success',
      title: 'Portada restablecida',
      text: 'La página principal volvió a su estado de fábrica.',
      confirmButtonText: 'Aceptar',
      background: 'var(--bg-elevated)',
      color: 'var(--text)',
      confirmButtonColor: 'var(--accent)',
    })
  })
}
</script>

<style scoped>
.portada-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(330px, 1fr));
  gap: 1.2rem;
  align-items: start;
}

.portada-grid .adm-card + .adm-card {
  margin-top: 0;
}

.hero-preview {
  margin-top: 1.1rem;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  overflow: hidden;
  background: var(--surface);
}

.hero-preview img {
  width: 100%;
  aspect-ratio: 16 / 9;
  object-fit: cover;
  display: block;
}

.hero-preview-info {
  padding: 0.9rem 1rem;
}

.hero-preview-info strong {
  display: block;
  font-size: 1.02rem;
  color: var(--text);
}

.hero-preview-info span {
  display: block;
  margin-top: 0.2rem;
  font-size: 0.82rem;
  color: var(--accent);
  font-weight: 700;
}

.hero-preview-info p {
  margin-top: 0.5rem;
  font-size: 0.83rem;
  line-height: 1.5;
  color: var(--text-dim);
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.chip-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.7rem;
}

.chip-toggle {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.45rem 0.9rem 0.45rem 0.5rem;
  border-radius: 999px;
  border: 1px solid color-mix(in srgb, var(--accent) 40%, var(--border));
  background: var(--accent-soft);
  color: var(--text);
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
  transition: opacity 0.15s ease, border-color 0.15s ease;
}

.chip-toggle img {
  width: 26px;
  height: 26px;
  object-fit: contain;
}

.chip-toggle > svg {
  color: var(--success);
}

.chip-toggle.off {
  opacity: 0.55;
  border-color: var(--border);
  background: var(--surface);
}

.chip-toggle.off > svg {
  color: var(--text-faint);
}

.hidden-list {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}

.hidden-item {
  display: flex;
  align-items: center;
  gap: 0.9rem;
  padding: 0.6rem 0.75rem;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}

.hidden-item img {
  width: 62px;
  height: 40px;
  object-fit: cover;
  border-radius: 8px;
  flex-shrink: 0;
}

.hidden-item-text {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.hidden-item-text strong {
  font-size: 0.9rem;
  color: var(--text);
}

.hidden-item-text small {
  font-size: 0.78rem;
  color: var(--text-faint);
}
</style>
