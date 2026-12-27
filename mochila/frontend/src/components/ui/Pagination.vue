<template>
  <nav v-if="lastPage > 1" class="pagination" aria-label="Paginación">
    <button type="button" :disabled="currentPage === 1" @click="$emit('update:currentPage', currentPage - 1)">
      <ChevronIcon direction="left" size="16" />
    </button>
    <button
      v-for="p in pages"
      :key="p"
      type="button"
      class="page"
      :class="{ active: p === currentPage }"
      @click="$emit('update:currentPage', p)"
    >
      {{ p }}
    </button>
    <button type="button" :disabled="currentPage === lastPage" @click="$emit('update:currentPage', currentPage + 1)">
      <ChevronIcon direction="right" size="16" />
    </button>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import ChevronIcon from '@/components/ui/icons/ChevronIcon.vue'

const props = defineProps({
  currentPage: { type: Number, required: true },
  lastPage: { type: Number, required: true },
})
defineEmits(['update:currentPage'])

const pages = computed(() => {
  const total = props.lastPage
  const cur = props.currentPage
  const range = new Set([1, total, cur, cur - 1, cur + 1].filter((p) => p >= 1 && p <= total))
  return [...range].sort((a, b) => a - b)
})
</script>

<style scoped>
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  margin-top: 2.5rem;
}

.pagination button {
  min-width: 34px;
  height: 34px;
  border-radius: var(--radius-sm);
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text-dim);
  font-weight: 700;
  font-size: 0.85rem;
}

.pagination button:hover:not(:disabled) {
  border-color: var(--accent);
  color: var(--text);
}

.pagination button.active {
  background: var(--text);
  color: var(--bg);
  border-color: var(--text);
}

.pagination button:disabled {
  opacity: 0.4;
}
</style>
