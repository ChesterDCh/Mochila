<template>
  <div class="rating-stars" :class="{ interactive }" @mouseleave="hover = 0">
    <button
      v-for="n in 5"
      :key="n"
      type="button"
      :disabled="!interactive"
      class="star"
      @click="interactive && $emit('rate', n * 2)"
      @mouseenter="interactive && (hover = n)"
    >
      <StarIcon size="18" :filled="n <= (hover || displayValue)" />
    </button>
    <span v-if="showValue" class="value">{{ (value ?? 0).toFixed(1) }}/10</span>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import StarIcon from '@/components/ui/icons/StarIcon.vue'

const props = defineProps({
  value: { type: Number, default: 0 }, // escala 0-10, como Rating.rating en el backend
  interactive: { type: Boolean, default: false },
  showValue: { type: Boolean, default: true },
})
defineEmits(['rate'])

const hover = ref(0)
const displayValue = computed(() => Math.round((props.value || 0) / 2))
</script>

<style scoped>
.rating-stars {
  display: inline-flex;
  align-items: center;
  gap: 0.15rem;
  color: var(--star);
}

.star {
  background: none;
  border: none;
  color: inherit;
  padding: 0.1rem;
  display: inline-flex;
}

.rating-stars.interactive .star {
  cursor: pointer;
  transition: transform 0.1s ease;
}

.rating-stars.interactive .star:hover {
  transform: scale(1.15);
}

.value {
  margin-left: 0.4rem;
  font-size: 0.85rem;
  color: var(--text-dim);
  font-weight: 600;
}
</style>
