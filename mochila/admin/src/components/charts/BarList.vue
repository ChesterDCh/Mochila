<template>
  <p v-if="!items.length" class="empty">{{ emptyText }}</p>
  <ul v-else class="bar-list">
    <li v-for="item in items" :key="item.key" class="row" :title="item.tooltip">
      <span class="label">{{ item.label }}</span>
      <span class="track">
        <span class="bar" :style="{ width: percent(item) }" />
        <span class="value" :style="{ left: percent(item) }">{{ formatValue(item.value) }}</span>
      </span>
    </li>
  </ul>
</template>

<script setup>
import { computed } from 'vue'

// Barras horizontales de una sola serie con el valor en la punta.
// items: [{ key, label, value, tooltip? }]
const props = defineProps({
  items: { type: Array, required: true },
  formatValue: { type: Function, default: (v) => v.toLocaleString() },
  emptyText: { type: String, default: 'Sin datos en este periodo' },
})

const max = computed(() => Math.max(1, ...props.items.map((i) => i.value)))

function percent(item) {
  return `${(item.value / max.value) * 100}%`
}
</script>

<style scoped>
.bar-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}

.row {
  display: grid;
  grid-template-columns: minmax(90px, 38%) 1fr;
  align-items: center;
  gap: 0.75rem;
}

.label {
  font-size: 0.85rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.track {
  position: relative;
  display: flex;
  align-items: center;
  min-width: 0;
  /* Espacio reservado para el valor en la punta de la barra más larga */
  margin-right: 4rem;
}

.bar {
  height: 16px;
  min-width: 2px;
  background: var(--chart-series-1);
  border-radius: 0 4px 4px 0;
}

.value {
  position: absolute;
  margin-left: 0.4rem;
  white-space: nowrap;
  font-size: 0.8rem;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  color: var(--text);
}

.empty {
  color: var(--text-dim);
  font-size: 0.85rem;
  padding: 1rem 0;
}
</style>
