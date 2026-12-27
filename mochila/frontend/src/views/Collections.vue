<template>
  <div class="container">
    <div class="page-header">
      <h1>Colecciones</h1>
      <p>Selecciones curadas por el equipo de Mochila.</p>
    </div>

    <div v-if="loading" class="collections-grid">
      <Skeleton v-for="n in 4" :key="n" height="200px" radius="var(--radius-lg)" />
    </div>
    <template v-else>
      <section v-for="group in groups" :key="group.key" class="collection-group">
        <div class="section-title">
          <h2>{{ group.label }}</h2>
        </div>
        <div class="collections-grid">
          <router-link
            v-for="c in group.items"
            :key="c.id"
            :to="{ name: 'CollectionDetail', params: { slug: c.slug } }"
            class="collection-card"
          >
            <img :src="c.banner_url" :alt="c.name" loading="lazy" />
            <div class="fade">
              <h3>{{ c.name }}</h3>
              <p>{{ c.description }}</p>
            </div>
          </router-link>
        </div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import { collectionService } from '@/services/collectionService'
import { CONTENT_GROUPS } from '@/utils/content'

const collections = ref([])
const loading = ref(true)

// Una colección con varios tipos aparece en cada grupo, igual que en las
// secciones; las que no tienen tipo (mixtas) van al final.
const groups = computed(() =>
  [
    ...CONTENT_GROUPS.map(({ type, label }) => ({
      key: type,
      label,
      items: collections.value.filter((c) => c.content_types?.includes(type)),
    })),
    { key: 'mixed', label: 'Mixtas', items: collections.value.filter((c) => !c.content_types?.length) },
  ].filter((g) => g.items.length),
)

onMounted(async () => {
  const { data } = await collectionService.list({ perPage: 100 })
  collections.value = data.data
  loading.value = false
})
</script>

<style scoped>
.collection-group + .collection-group {
  margin-top: 2rem;
}

.collections-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1.2rem;
}

.collection-card {
  position: relative;
  aspect-ratio: 16 / 8;
  border-radius: var(--radius-lg);
  overflow: hidden;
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

.fade {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.88), transparent 65%);
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  padding: 1.2rem;
}

.fade h3 {
  font-size: 1.2rem;
}

.fade p {
  color: var(--text-dim);
  font-size: 0.85rem;
  margin-top: 0.2rem;
}

@media (max-width: 700px) {
  .collections-grid {
    grid-template-columns: 1fr;
  }
}
</style>
