<template>
  <div class="season-tabs" role="tablist">
    <button
      v-for="season in seasons"
      :key="season.id"
      type="button"
      class="tab"
      :class="{ active: season.id === modelValue }"
      role="tab"
      @click="$emit('update:modelValue', season.id)"
    >
      {{ season.title || `Temporada ${season.season_number}` }}
    </button>
  </div>
</template>

<script setup>
defineProps({
  seasons: { type: Array, required: true },
  modelValue: { type: [Number, String], default: null },
})
defineEmits(['update:modelValue'])
</script>

<style scoped>
.season-tabs {
  display: flex;
  gap: 0.5rem;
  overflow-x: auto;
  padding-bottom: 0.3rem;
}

.tab {
  flex: 0 0 auto;
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text-dim);
  padding: 0.5rem 1rem;
  border-radius: 999px;
  font-size: 0.85rem;
  font-weight: 700;
  white-space: nowrap;
}

.tab:hover {
  color: var(--text);
}

.tab.active {
  background: var(--text);
  color: var(--bg);
  border-color: var(--text);
}
</style>
