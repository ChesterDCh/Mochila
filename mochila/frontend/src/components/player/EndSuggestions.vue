<template>
  <!-- Pantalla final como en YouTube: una o dos películas del mismo género en
       los últimos segundos; al terminar sin elegir, sigue la primera -->
  <div class="es-wrap" @click.stop @dblclick.stop>
    <button type="button" class="es-hide" @click="$emit('hide')">
      <svg viewBox="0 0 24 24"><path :d="hideIcon" /></svg>
      <span>Ocultar</span>
    </button>
    <div class="es">
      <button v-for="item in items" :key="item.id" type="button" class="es-card" @click="$emit('select', item)">
        <img :src="item.backdrop_url || item.poster_url" :alt="item.title" />
        <p class="es-title">{{ item.title }}</p>
        <span v-if="videoSeconds(item)" class="es-duration">{{ formatClock(videoSeconds(item)) }}</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { formatClock, videoSeconds } from '@/utils/content'

defineProps({
  items: { type: Array, required: true },
})
defineEmits(['select', 'hide'])

const hideIcon =
  'M12 7a5 5 0 0 1 5 5c0 .65-.13 1.26-.36 1.83l2.92 2.92A11.8 11.8 0 0 0 22.99 12 11.83 11.83 0 0 0 12 4.5c-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46A11.8 11.8 0 0 0 1 12a11.82 11.82 0 0 0 15.38 6.75l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55A2.82 2.82 0 0 0 9 12a3 3 0 0 0 3 3c.22 0 .44-.03.65-.08l1.55 1.55A4.97 4.97 0 0 1 7 12c0-.79.2-1.53.53-2.2zm4.31-.78 3.15 3.15.02-.16a3 3 0 0 0-3-3l-.17.01z'
</script>

<style scoped>
/* Capa del tamaño del video. Las medidas van en unidades del contenedor
   (cqw/cqh): crecen y encogen con el reproductor, también en modo cine,
   pantalla completa y móvil */
.es-wrap {
  position: absolute;
  inset: 0;
  container-type: size;
  pointer-events: none;
}

.es-wrap button {
  pointer-events: auto;
}

/* Como en YouTube: centradas a lo ancho y algo por debajo del centro */
.es {
  position: absolute;
  inset: 24cqh 0 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 2cqw;
  animation: es-in 0.3s ease-out;
}

@keyframes es-in {
  from {
    opacity: 0;
  }
}

.es-card {
  position: relative;
  flex: 0 0 auto;
  width: min(43cqw, 76cqh * 16 / 9);
  padding: 0;
  border: 1px solid rgba(255, 255, 255, 0.55);
  border-radius: 10px;
  overflow: hidden;
  background: #000;
  color: #fff;
  text-align: left;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.5);
}

/* Con dos, que quepan una al lado de la otra */
.es-card:not(:only-child) {
  width: min(43cqw, 76cqh * 16 / 9, 47cqw);
}

.es-card:hover {
  border-color: #fff;
}

.es-card img {
  width: 100%;
  aspect-ratio: 16 / 9;
  object-fit: cover;
  display: block;
}

.es-title {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  padding: clamp(6px, 1.2cqw, 14px) clamp(8px, 1.2cqw, 14px) clamp(16px, 3cqw, 32px);
  background: linear-gradient(to bottom, rgba(0, 0, 0, 0.8), transparent);
  font-size: clamp(11px, 1.45cqw, 17px);
  font-weight: 500;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.es-duration {
  position: absolute;
  right: clamp(4px, 0.6cqw, 8px);
  bottom: clamp(4px, 0.6cqw, 8px);
  padding: 1px 4px;
  border-radius: 4px;
  background: rgba(0, 0, 0, 0.8);
  font-size: clamp(10px, 1.25cqw, 14px);
  font-weight: 600;
}

.es-hide {
  position: absolute;
  top: clamp(6px, 1.2cqw, 14px);
  right: clamp(6px, 1.2cqw, 14px);
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 10px 3px 8px;
  border: 0;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.92);
  color: #0f0f0f;
  font-size: 12px;
  font-weight: 600;
}

.es-hide:hover {
  background: #fff;
}

.es-hide svg {
  width: 15px;
  height: 15px;
  fill: currentColor;
}

/* Reproductor estrecho (móvil): tarjetas más anchas para que se lean */
@container (max-width: 560px) {
  .es {
    inset-block-start: 6cqh;
  }

  .es-card,
  .es-card:not(:only-child) {
    width: min(48cqw, 70cqh * 16 / 9);
    border-radius: 8px;
  }

  .es-title {
    -webkit-line-clamp: 1;
  }
}
</style>
