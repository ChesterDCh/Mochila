<template>
  <nav v-if="trail.length > 1" class="container breadcrumb" aria-label="Ruta de navegación">
    <ol>
      <li v-for="(item, i) in trail" :key="i">
        <span v-if="i === trail.length - 1 || !item.to" :aria-current="i === trail.length - 1 ? 'page' : null">
          {{ item.label }}
        </span>
        <router-link v-else :to="item.to">{{ item.label }}</router-link>
      </li>
    </ol>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useBreadcrumbStore } from '@/stores/breadcrumb'

const route = useRoute()
const breadcrumb = useBreadcrumbStore()

const trail = computed(() => {
  if (route.meta.hideBreadcrumb) return []
  const items = breadcrumb.path === route.path ? breadcrumb.items : route.meta.breadcrumb
  return [{ label: 'Inicio', to: { name: 'Home' } }, ...(items || [])]
})
</script>

<style scoped>
.breadcrumb {
  padding-top: 1rem;
  padding-bottom: 0.25rem;
  font-size: 0.85rem;
}

.breadcrumb ol {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  margin: 0;
  padding: 0;
  list-style: none;
  color: var(--text-dim);
}

.breadcrumb li {
  display: flex;
  align-items: center;
  min-width: 0;
}

.breadcrumb li + li::before {
  content: '›';
  margin: 0 0.5rem;
  color: var(--text-faint);
}

.breadcrumb a {
  color: var(--text-dim);
  text-decoration: none;
}

.breadcrumb a:hover {
  color: var(--text);
}

/* Página actual: títulos largos se recortan */
.breadcrumb li:last-child {
  flex: 1;
}

.breadcrumb [aria-current='page'] {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  color: var(--text);
  font-weight: 600;
}
</style>
