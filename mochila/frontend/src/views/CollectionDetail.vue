<template>
  <div v-if="collection">
    <section class="banner">
      <img :src="collection.banner_url" :alt="collection.name" />
      <div class="fade" />
      <div class="container banner-content">
        <span class="badge badge-accent">Colección</span>
        <h1>{{ collection.name }}</h1>
        <p>{{ collection.description }}</p>
        <p class="creator" v-if="collection.creator">Creada por {{ collection.creator.name }}</p>
      </div>
    </section>

    <div class="container" style="padding-top: 2rem">
      <section v-for="group in groups" :key="group.type" class="content-group">
        <!-- Con un solo tipo el encabezado sería redundante -->
        <div v-if="groups.length > 1" class="section-title">
          <h2>{{ group.label }}</h2>
        </div>
        <div class="grid-cards">
          <ContentCard v-for="item in group.items" :key="item.id" :content="item" width="100%" />
        </div>
      </section>
      <div v-if="!groups.length" class="empty-state">
        <h3>Esta colección aún no tiene contenido</h3>
      </div>
    </div>
  </div>
  <div v-else-if="!loading" class="container empty-state">
    <h3>Colección no encontrada</h3>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import ContentCard from '@/components/content/ContentCard.vue'
import { collectionService } from '@/services/collectionService'
import { CONTENT_GROUPS } from '@/utils/content'
import { useRoute } from 'vue-router'
import { useBreadcrumbStore } from '@/stores/breadcrumb'

const props = defineProps({ slug: { type: String, required: true } })

const collection = ref(null)
const loading = ref(true)

// 'album' también es contenido musical (enum de contents.type)
const groupType = (type) => (type === 'album' ? 'music' : type)

const groups = computed(() =>
  CONTENT_GROUPS.map(({ type, label }) => ({
    type,
    label,
    items: (collection.value?.contents || []).filter((c) => groupType(c.type) === type),
  })).filter((g) => g.items.length),
)

async function load() {
  loading.value = true
  collection.value = null
  try {
    const { data } = await collectionService.getBySlug(props.slug)
    collection.value = data
    // Las estadísticas nunca deben romper la página
    collectionService.registerVisit(props.slug).catch(() => {})
  } catch {
    collection.value = null
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => props.slug, load)

// Migas de pan: Inicio › Colecciones › nombre
const route = useRoute()
const breadcrumb = useBreadcrumbStore()
watch(collection, (c) => {
  if (c) breadcrumb.set(route.path, [{ label: 'Colecciones', to: { name: 'Collections' } }, { label: c.name }])
})
</script>

<style scoped>
.banner {
  position: relative;
  height: 320px;
  overflow: hidden;
}

.banner img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.fade {
  position: absolute;
  inset: 0;
  /* Funde la parte baja del banner con el fondo del tema para que el título
     y la descripción siempre se lean, en claro y en oscuro. */
  background: linear-gradient(
    to top,
    var(--bg) 14%,
    color-mix(in srgb, var(--bg) 72%, transparent) 46%,
    transparent 86%
  );
}

.banner-content {
  position: absolute;
  bottom: 1.8rem;
  left: 0;
  right: 0;
}

.banner-content h1 {
  margin: 0.5rem 0 0.4rem;
  font-size: clamp(1.6rem, 3vw, 2.4rem);
}

.banner-content p {
  color: var(--text-dim);
  max-width: 60ch;
}

.content-group + .content-group {
  margin-top: 2rem;
}

.creator {
  margin-top: 0.4rem;
  font-size: 0.85rem;
}
</style>
