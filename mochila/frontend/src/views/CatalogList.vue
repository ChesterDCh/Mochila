<template>
  <div class="container">
    <div class="page-header">
      <h1>{{ heading }}</h1>
      <p v-if="genreInfo">{{ genreInfo.description }}</p>
    </div>

    <div class="subcategories" v-if="!slug && subcollections.length">
      <router-link
        v-for="c in subcollections"
        :key="c.id"
        :to="{ name: 'CollectionDetail', params: { slug: c.slug } }"
        class="subcategory-chip"
      >
        {{ c.name }}
      </router-link>
    </div>

    <div class="filters" v-if="!slug">
      <select v-model="genreFilter" aria-label="Género">
        <option value="">Todos los géneros</option>
        <option v-for="g in catalog.genres" :key="g.id" :value="g.slug">{{ g.name }}</option>
      </select>
      <select v-model="yearFilter" aria-label="Año">
        <option value="">Todos los años</option>
        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
      </select>
      <select v-if="subcollections.length" v-model="collectionFilter" aria-label="Colección">
        <option value="">Todas las colecciones</option>
        <option v-for="c in subcollections" :key="c.id" :value="c.slug">{{ c.name }}</option>
      </select>
      <select v-model="sort" aria-label="Ordenar">
        <option value="recientes">Más recientes</option>
        <option value="populares">Más vistas</option>
        <option value="mejor-valoradas">Mejor valoradas</option>
      </select>
      <button v-if="hasFilters" class="btn btn-outline btn-sm" type="button" @click="clearFilters">
        Limpiar filtros
      </button>
    </div>

    <div v-if="loading" class="grid-cards">
      <Skeleton v-for="n in 12" :key="n" height="260px" radius="var(--radius-md)" />
    </div>

    <template v-else>
      <div v-if="items.length" class="grid-cards">
        <ContentCard v-for="item in items" :key="item.id" :content="item" width="100%" />
      </div>
      <div v-else class="empty-state">
        <h3>Sin resultados</h3>
        <p>No encontramos contenido con estos filtros.</p>
      </div>

      <Pagination v-model:current-page="page" :last-page="lastPage" />
    </template>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import ContentCard from '@/components/content/ContentCard.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import Pagination from '@/components/ui/Pagination.vue'
import { contentService } from '@/services/contentService'
import { genreService } from '@/services/genreService'
import { collectionService } from '@/services/collectionService'
import { useCatalogStore } from '@/stores/catalog'
import { useBreadcrumbStore } from '@/stores/breadcrumb'

const props = defineProps({
  type: { type: String, default: null },
  title: { type: String, default: null },
  slug: { type: String, default: null }, // presente cuando la ruta es /genero/:slug
})

const route = useRoute()
const catalog = useCatalogStore()

const items = ref([])
const loading = ref(true)
const page = ref(1)
const lastPage = ref(1)
const genreFilter = ref('')
const yearFilter = ref('')
const collectionFilter = ref('')
const sort = ref('recientes')
const years = ref([])
const genreInfo = ref(null)
const subcollections = ref([])

const hasFilters = computed(() =>
  Boolean(genreFilter.value || yearFilter.value || collectionFilter.value) || sort.value !== 'recientes'
)

// Vuelve a los valores por defecto; devuelve si había algo que limpiar
// (el watch de los filtros se encarga entonces de recargar)
function clearFilters() {
  const changed = hasFilters.value
  genreFilter.value = ''
  yearFilter.value = ''
  collectionFilter.value = ''
  sort.value = 'recientes'
  return changed
}

const heading = computed(() => {
  if (genreInfo.value) return genreInfo.value.name
  return props.title || 'Catálogo'
})

async function load() {
  loading.value = true
  try {
    if (props.slug) {
      const { data, genre } = await genreService.getContent(props.slug, { page: page.value })
      items.value = data.data
      lastPage.value = data.last_page
      genreInfo.value = genre
    } else {
      const { data, years: available = [] } = await contentService.browse({
        type: props.type,
        genreSlug: genreFilter.value || null,
        year: yearFilter.value || null,
        collectionSlug: collectionFilter.value || null,
        sort: sort.value,
        page: page.value,
      })
      items.value = data.data
      years.value = available
      lastPage.value = data.last_page
      genreInfo.value = null
    }
  } finally {
    loading.value = false
  }
}

async function loadSubcollections() {
  if (props.slug || !props.type) {
    subcollections.value = []
    return
  }
  const { data } = await collectionService.list({ contentType: props.type, perPage: 50 })
  subcollections.value = data.data
}

onMounted(() => {
  catalog.ensureGenres()
  load()
  loadSubcollections()
})

watch(() => [props.type, props.slug, route.fullPath], () => {
  page.value = 1
  // Los filtros de una sección no aplican a otra (p. ej. Películas → Series)
  if (!clearFilters()) load()
  loadSubcollections()
})
watch([genreFilter, yearFilter, collectionFilter, sort], () => {
  page.value = 1
  load()
})
watch(page, load)

// Migas de pan de un género: Inicio › nombre del género (los catálogos usan meta.breadcrumb)
const breadcrumb = useBreadcrumbStore()
watch(genreInfo, (g) => {
  if (g && props.slug) breadcrumb.set(route.path, [{ label: g.name }])
})
</script>

<style scoped>
.subcategories {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  margin-bottom: 1.2rem;
}

.subcategory-chip {
  padding: 0.45rem 1rem;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text-dim);
  font-size: 0.85rem;
  font-weight: 600;
  transition: all 0.15s ease;
}

.subcategory-chip:hover,
.subcategory-chip.router-link-active {
  color: var(--text);
  border-color: var(--accent);
  background: var(--surface-hover);
}

.filters {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.8rem;
  margin-bottom: 1.5rem;
}

.filters select {
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text);
  padding: 0.55rem 0.8rem;
  border-radius: var(--radius-sm);
  font-size: 0.88rem;
}
.filters .btn-sm {
  padding: 0.5rem 0.9rem;
  font-size: 0.85rem;
}
</style>
