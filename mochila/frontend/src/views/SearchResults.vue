<template>
  <div class="container">
    <div class="page-header">
      <h1>Resultados para "{{ q }}"</h1>
      <p>{{ results.length }} título(s) encontrado(s)</p>
    </div>

    <div v-if="loading" class="grid-cards">
      <Skeleton v-for="n in 8" :key="n" height="260px" radius="var(--radius-md)" />
    </div>
    <div v-else-if="results.length" class="grid-cards">
      <ContentCard v-for="item in results" :key="item.id" :content="item" width="100%" />
    </div>
    <div v-else class="empty-state">
      <h3>No encontramos nada</h3>
      <p>Prueba con otro título, artista o género.</p>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import ContentCard from '@/components/content/ContentCard.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import { contentService } from '@/services/contentService'

const route = useRoute()
const q = ref(route.query.q || '')
const results = ref([])
const loading = ref(true)

async function load() {
  loading.value = true
  const { data } = await contentService.search(q.value)
  results.value = data
  loading.value = false
}

onMounted(load)
watch(
  () => route.query.q,
  (val) => {
    q.value = val || ''
    load()
  }
)
</script>
