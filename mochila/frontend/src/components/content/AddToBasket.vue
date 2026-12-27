<template>
  <!-- Guarda un contenido, una canción, una temporada o un episodio en la cesta para descargarlo más tarde -->
  <button
    type="button"
    :class="compact ? ['basket-icon-btn', { active: inBasket }] : ['btn', 'btn-outline']"
    :title="inBasket ? 'Quitar de la cesta' : 'Agregar a la cesta para descargar después'"
    :disabled="busy"
    @click.stop="toggle"
  >
    <BasketIcon :size="compact ? 16 : 18" />
    <template v-if="!compact">{{ inBasket ? 'En la cesta' : 'Agregar a la cesta' }}</template>
  </button>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import BasketIcon from '@/components/ui/icons/BasketIcon.vue'
import { useBasketStore } from '@/stores/basket'

const props = defineProps({
  // { content_id } | { song_id } | { season_id } | { episode_id }
  target: { type: Object, required: true },
  compact: { type: Boolean, default: false },
})
const emit = defineEmits(['error'])

const basket = useBasketStore()
const busy = ref(false)
const inBasket = computed(() => basket.has(props.target))

onMounted(() => {
  if (!basket.loaded) basket.load().catch(() => {})
})

async function toggle() {
  busy.value = true
  try {
    await basket.toggle(props.target)
  } catch (err) {
    emit('error', err.response?.data?.message || 'No se pudo actualizar la cesta')
  } finally {
    busy.value = false
  }
}
</script>

<style scoped>
.basket-icon-btn {
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  border: 1px solid var(--border);
  border-radius: 50%;
  background: transparent;
  color: var(--text-dim);
}

.basket-icon-btn:hover {
  color: var(--text);
  border-color: var(--text-dim);
}

.basket-icon-btn.active {
  color: var(--accent);
  border-color: var(--accent);
}
</style>
