<template>
  <div>
    <div class="adm-page-head">
      <div>
        <h1>Dashboard</h1>
        <p>Indicadores de actividad de Mochila y últimas novedades.</p>
      </div>
      <div class="adm-actions">
        <select v-model="period" class="adm-select" style="width: auto" aria-label="Periodo">
          <option>Último mes</option>
          <option>Última semana</option>
          <option>Último año</option>
        </select>
        <button type="button" class="adm-btn adm-btn-ghost" @click="refresh">
          <GlyphIcon name="refresh" :size="16" />
          Actualizar
        </button>
      </div>
    </div>

    <!-- Indicadores de actividad -->
    <section class="adm-kpis">
      <article v-for="kpi in kpiCards" :key="kpi.key" class="adm-kpi">
        <span class="adm-kpi-ico" :style="{ '--tone': kpi.tone }">
          <GlyphIcon :name="kpi.glyph" :size="24" />
        </span>
        <span class="adm-kpi-info">
          <span>{{ kpi.label }}</span>
          <strong>{{ kpi.value.toLocaleString('es') }}</strong>
        </span>
      </article>
    </section>

    <!-- Tres columnas al estilo del dashboard de Picta -->
    <section class="adm-cols">
      <div class="adm-card">
        <div class="adm-card-head">
          <h2>Últimas publicaciones</h2>
          <router-link :to="{ name: 'AdminPublications' }" class="adm-btn adm-btn-ghost adm-btn-sm">Ver todas</router-link>
        </div>
        <div class="adm-card-body adm-feed">
          <div v-for="item in latest" :key="item.id" class="adm-feed-item">
            <img :src="item.poster_url" :alt="item.title" loading="lazy" style="border-radius: 10px; width: 74px; height: 46px" />
            <div class="adm-feed-body">
              <div class="adm-feed-meta">
                <strong>{{ item.title }}</strong>
                <span>{{ formatDate(item.created_at || item.release_year) }}</span>
              </div>
              <div class="adm-feed-meta" style="margin-top: 0.3rem">
                <span class="adm-pill" :class="item.is_active ? 'is-green' : 'is-amber'">
                  {{ item.is_active ? 'Publicado' : 'Borrador' }}
                </span>
                <span>{{ typeLabel(item.type) }}</span>
              </div>
            </div>
          </div>
          <p v-if="!latest.length" class="adm-empty">Aún no hay publicaciones.</p>
        </div>
      </div>

      <div class="adm-card">
        <div class="adm-card-head">
          <h2>Comentarios más recientes</h2>
        </div>
        <div class="adm-card-body adm-feed">
          <div v-for="c in recentComments" :key="c.id" class="adm-feed-item">
            <img :src="c.avatar" :alt="c.user" loading="lazy" />
            <div class="adm-feed-body">
              <div class="adm-feed-meta">
                <strong>{{ c.user }}</strong>
                <span>{{ c.date }}</span>
              </div>
              <div class="adm-feed-meta" style="margin-top: 0.15rem">en {{ c.content }}</div>
              <p class="adm-feed-text">{{ c.text }}</p>
            </div>
          </div>
        </div>
      </div>

      <div class="adm-card">
        <div class="adm-card-head">
          <h2>Últimos usuarios suscritos</h2>
        </div>
        <div class="adm-card-body adm-feed">
          <div v-for="u in recentSubscribers" :key="u.id" class="adm-feed-item">
            <img :src="u.avatar" :alt="u.name" loading="lazy" />
            <div class="adm-feed-body">
              <div class="adm-feed-meta">
                <strong>{{ u.name }}</strong>
                <span class="adm-pill is-green">Nuevo</span>
              </div>
              <div class="adm-feed-meta" style="margin-top: 0.25rem">Se suscribió a Mochila</div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import Swal from 'sweetalert2'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { kpis, recentComments, recentSubscribers } from '@/mocks/adminData'
import { useAdminStore } from '@/stores/admin'

const admin = useAdminStore()
const period = ref('Último mes')

const TYPE_LABELS = { movie: 'Película', serie: 'Serie', music: 'Música', document: 'Documento', archive: 'Archivo' }
const typeLabel = (t) => TYPE_LABELS[t] || t

// La columna de publicaciones se calcula con el catálogo real del panel
const kpiCards = computed(() => kpis.map((k) => (k.key === 'publications' ? { ...k, value: admin.catalog.length } : k)))

const latest = computed(() => admin.catalog.slice(0, 5))

function formatDate(value) {
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return String(value ?? '')
  return date.toLocaleDateString('es-CU', { day: '2-digit', month: '2-digit', year: '2-digit' })
}

function refresh() {
  Swal.fire({
    icon: 'success',
    title: 'Datos actualizados',
    text: `Los indicadores se recargaron (${period.value.toLowerCase()}).`,
    confirmButtonText: 'Aceptar',
    background: 'var(--bg-elevated)',
    color: 'var(--text)',
    confirmButtonColor: 'var(--accent)',
  })
}
</script>
