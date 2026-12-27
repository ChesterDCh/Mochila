<template>
  <div>
    <HeroBanner :content="featured" />

    <div class="container home-body">
      <!-- Categorías con los iconos de colores de Mochila (se pueden ocultar desde /panel) -->
      <nav v-if="admin.sections.categorias && shownCategories.length" class="category-strip" aria-label="Categorías">
        <router-link v-for="cat in shownCategories" :key="cat.label" :to="cat.to" class="category-chip">
          <span class="category-icon" :style="{ '--tone': cat.color, '--tone-soft': cat.soft }">
            <img :src="cat.icon" alt="" width="24" height="24" />
          </span>
          <span class="category-label">{{ cat.label }}</span>
        </router-link>
      </nav>

      <ContentRow
        v-if="admin.sections.continueWatching && continueWatching.length"
        title="Continuar viendo"
        :items="continueWatching"
      />

      <!-- Recientes: rejilla de tarjetas con "Visto: N" -->
      <section v-if="admin.sections.recientes && (loading || recent.length)" class="recent-section">
        <div class="section-title">
          <h2>Recientes</h2>
          <router-link :to="{ name: 'Movies' }" class="see-all">Ver todo →</router-link>
        </div>
        <div v-if="loading" class="grid-cards">
          <Skeleton v-for="n in 8" :key="n" height="260px" radius="var(--radius-md)" />
        </div>
        <div v-else class="grid-cards">
          <ContentCard v-for="item in recent" :key="item.id" :content="item" width="100%" />
        </div>
      </section>

      <ContentRow v-if="admin.sections.tendencias" title="Tendencias" :items="trending" :see-all-to="{ name: 'Movies' }" />

      <section class="collections-row" v-if="admin.sections.colecciones && collections.length">
        <div class="section-title">
          <h2>Colecciones</h2>
          <router-link :to="{ name: 'Collections' }" class="see-all">Ver todo →</router-link>
        </div>
        <div class="scroll-row">
          <router-link
            v-for="collection in collections"
            :key="collection.id"
            :to="{ name: 'CollectionDetail', params: { slug: collection.slug } }"
            class="collection-card"
          >
            <img :src="collection.banner_url" :alt="collection.name" loading="lazy" />
            <div class="collection-fade">
              <p>{{ collection.name }}</p>
            </div>
          </router-link>
        </div>
      </section>

      <ContentRow
        v-for="genre in homeGenres"
        :key="genre.id"
        :title="genre.name"
        :items="byGenre[genre.id] || []"
        :see-all-to="{ name: 'Genre', params: { slug: genre.slug } }"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import HeroBanner from '@/components/content/HeroBanner.vue'
import ContentRow from '@/components/content/ContentRow.vue'
import ContentCard from '@/components/content/ContentCard.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import { contentService } from '@/services/contentService'
import { collectionService } from '@/services/collectionService'
import { useAuthStore } from '@/stores/auth'
import { useCatalogStore } from '@/stores/catalog'
import { useAdminStore } from '@/stores/admin'
import { isFileType } from '@/utils/content'

import iconTerreno from '@/assets/icons/de-mi-terruno.png'
import iconEducacion from '@/assets/icons/educacion.png'
import iconEstanquillo from '@/assets/icons/estanquillo.png'
import iconCuba from '@/assets/icons/me-dicen-cuba.png'
import iconMundo from '@/assets/icons/somos-el-mundo.png'
import iconUtilisimo from '@/assets/icons/utilisimo.png'
import iconApps from '@/assets/icons/aplicaciones.png'

const auth = useAuthStore()
const catalog = useCatalogStore()
const admin = useAdminStore() // configuración de la portada desde /panel

const loading = ref(true)
const allContent = ref([])
const collections = ref([])
const continueWatching = ref([])

// Categorías de Mochila, cada una con su icono de colores
const categories = [
  { label: 'De mi terruño', icon: iconTerreno, to: { name: 'Music' }, color: '#22d3ee', soft: 'rgba(34, 211, 238, 0.16)' },
  { label: 'Educación para todos', icon: iconEducacion, to: { name: 'Documents' }, color: '#34d399', soft: 'rgba(52, 211, 153, 0.16)' },
  { label: 'Estanquillo', icon: iconEstanquillo, to: { name: 'Estanquillo' }, color: '#fbbf24', soft: 'rgba(251, 191, 36, 0.16)' },
  { label: 'Me dicen Cuba', icon: iconCuba, to: { name: 'Movies' }, color: '#f43f5e', soft: 'rgba(244, 63, 94, 0.16)' },
  {
    label: 'Somos el mundo',
    icon: iconMundo,
    to: { name: 'Genre', params: { slug: 'documental' } },
    color: '#60a5fa',
    soft: 'rgba(96, 165, 250, 0.16)',
  },
  { label: 'Utilísimo', icon: iconUtilisimo, to: { name: 'Archives' }, color: '#fb923c', soft: 'rgba(251, 146, 60, 0.16)' },
  { label: 'Aplicaciones', icon: iconApps, to: { name: 'OfflineFTP', query: { folder: 'aplicaciones' } }, color: '#a78bfa', soft: 'rgba(167, 139, 250, 0.16)' },
]

const featured = computed(() => {
  // El destacado lo elige el Panel de Control (/panel → Página principal)
  if (admin.heroSlug) {
    const hit = allContent.value.find((c) => c.slug === admin.heroSlug)
    if (hit) return hit
  }
  return allContent.value.find((c) => c.slug === 'hijos-del-eclipse') || allContent.value[0]
})

// Contenido visible en la portada (lo oculto desde el panel queda fuera).
// Documentos y archivos comprimidos (APK, ZIP…) no inundan la portada:
// viven en sus secciones, no en las filas de la Home.
const pool = computed(() => allContent.value.filter((c) => !admin.hiddenIds.includes(c.id) && !isFileType(c.type)))

const trending = computed(() => [...pool.value].sort((a, b) => b.views_count - a.views_count).slice(0, 12))
const recent = computed(() => [...pool.value].sort((a, b) => b.release_year - a.release_year).slice(0, 12))
const featuredGenres = computed(() => catalog.genres.slice(0, 4))
const homeGenres = computed(() => (admin.sections.generos ? featuredGenres.value : []))
const byGenre = computed(() => {
  const map = {}
  for (const genre of featuredGenres.value) {
    map[genre.id] = pool.value.filter((c) => c.genre_id === genre.id)
  }
  return map
})

// Chips de categoría visibles (se ocultan desde /panel → Página principal)
const shownCategories = computed(() => categories.filter((cat) => !admin.hiddenChips.includes(cat.label)))

onMounted(async () => {
  try {
    await catalog.ensureGenres()

    const { data } = await contentService.browse({ perPage: 60 })
    allContent.value = data.data

    const { data: colData } = await collectionService.list({ perPage: 6 })
    collections.value = colData.data

    if (auth.isAuthenticated) {
      const { data: history } = await contentService.getWatchHistory()
      continueWatching.value = history.map((h) => h.content)
    }
  } catch {
    /* sin conexión con el catálogo: se muestran los estados vacíos */
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.home-body {
  padding-top: 1.6rem;
}

/* ---- Categorías ---- */
.category-strip {
  display: flex;
  gap: 0.65rem;
  overflow-x: auto;
  padding: 0.15rem 0.15rem 1.4rem;
  scrollbar-width: none;
}

.category-strip::-webkit-scrollbar {
  display: none;
}

.category-chip {
  flex: 0 0 auto;
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.38rem 0.95rem 0.38rem 0.42rem;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text-dim);
  font-size: 0.85rem;
  font-weight: 600;
  white-space: nowrap;
  box-shadow: var(--shadow-soft);
  transition: transform 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
}

.category-chip:hover {
  color: var(--text);
  border-color: var(--tone, var(--accent));
  transform: translateY(-2px);
  box-shadow: var(--shadow-card);
}

.category-icon {
  width: 34px;
  height: 34px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: var(--tone-soft, var(--accent-soft));
  border: 1px solid color-mix(in srgb, var(--tone, #8b5cf6) 35%, transparent);
}

.category-icon img {
  width: 22px;
  height: 22px;
  object-fit: contain;
}

/* ---- Recientes (rejilla) ---- */
.recent-section {
  margin-bottom: 2.2rem;
}

.recent-section .section-title h2,
.recent-section .see-all {
  color: var(--text);
}

.recent-section .see-all:hover {
  color: var(--accent);
}

/* ---- Colecciones ---- */
.collections-row {
  margin-bottom: 2.2rem;
}

.collection-card {
  flex: 0 0 auto;
  width: 280px;
  aspect-ratio: 16 / 9;
  border-radius: var(--radius-md);
  overflow: hidden;
  position: relative;
  box-shadow: var(--shadow-card);
}

.collection-card img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.2s ease;
}

.collection-card:hover img {
  transform: scale(1.04);
}

.collection-fade {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.85), transparent 60%);
  display: flex;
  align-items: flex-end;
  padding: 0.9rem;
}

.collection-fade p {
  font-weight: 800;
  font-size: 1.05rem;
  color: #fff;
}

@media (max-width: 640px) {
  .collection-card {
    width: 240px;
  }
}
</style>
