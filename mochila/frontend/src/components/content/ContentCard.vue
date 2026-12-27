<template>
  <router-link
    :to="contentRoute(content)"
    class="content-card"
    :class="{ 'is-overlay': overlay }"
    :style="{ '--w': width }"
  >
    <div class="poster">
      <img v-if="content.poster_url" :src="content.poster_url" :alt="content.title" loading="lazy" />
      <!-- Documentos y archivos comprimidos suelen no tener portada -->
      <span v-else class="poster-fallback">{{ typeLabel(content.type) }}</span>
      <div class="overlay">
        <span class="play-circle"><component :is="isFileType(content.type) ? DownloadIcon : PlayIcon" size="22" /></span>
        <span class="info-pill"><InfoIcon size="14" /> Detalles</span>
      </div>
      <span class="badge type-badge">{{ typeLabel(content.type) }}</span>
      <span v-if="content.rating" class="badge badge-rating rating-badge">
        <StarIcon size="11" /> {{ content.rating.toFixed(1) }}
      </span>
      <!-- Variante overlay: título y detalles sobre la imagen -->
      <div v-if="overlay" class="meta meta-overlay">
        <p class="title">{{ content.title }}</p>
        <p v-if="subtitle" class="sub">{{ subtitle }}</p>
      </div>
    </div>
    <div v-if="!overlay" class="meta">
      <p class="title">{{ content.title }}</p>
      <p class="sub">{{ subtitle }}</p>
      <p v-if="content.views_count != null" class="views">
        <GlyphIcon name="eye" :size="12" />
        <span>Visto: {{ formatViews(content.views_count) }}</span>
      </p>
    </div>
  </router-link>
</template>

<script setup>
import { contentRoute, typeLabel, isFileType, formatViews } from '@/utils/content'
import DownloadIcon from '@/components/ui/icons/DownloadIcon.vue'
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import InfoIcon from '@/components/ui/icons/InfoIcon.vue'
import StarIcon from '@/components/ui/icons/StarIcon.vue'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { computed } from 'vue'

const props = defineProps({
  content: { type: Object, required: true },
  width: { type: String, default: '170px' },
  // Muestra título, año y género encima de la portada en un recuadro translúcido
  overlay: { type: Boolean, default: false },
})

const subtitle = computed(() =>
  [props.content.release_year, props.content.genre?.name].filter(Boolean).join(' · '),
)
</script>

<style scoped>
.content-card {
  flex: 0 0 auto;
  width: var(--w);
  scroll-snap-align: start;
  display: block;
}

.poster {
  position: relative;
  aspect-ratio: 2 / 3;
  border-radius: var(--radius-md);
  overflow: hidden;
  background: var(--surface);
  box-shadow: var(--shadow-card);
  transition: transform 0.2s ease;
}

.content-card:hover .poster {
  transform: translateY(-4px) scale(1.02);
}

.poster-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  padding: 1rem;
  text-align: center;
  font-weight: 700;
  color: var(--text-dim);
}

.poster img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.85) 0%, rgba(0, 0, 0, 0.1) 55%, transparent 100%);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.6rem;
  opacity: 0;
  transition: opacity 0.2s ease;
}

.content-card:hover .overlay {
  opacity: 1;
}

.play-circle {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  background: #fff;
  color: #0a0c10;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35);
}

.info-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.7rem;
  font-weight: 700;
  background: rgba(255, 255, 255, 0.15);
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
}

.type-badge {
  position: absolute;
  top: 0.5rem;
  left: 0.5rem;
}

.rating-badge {
  position: absolute;
  top: 0.5rem;
  right: 0.5rem;
}

.meta {
  padding-top: 0.5rem;
}

.title {
  font-size: 0.86rem;
  font-weight: 700;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  transition: color 0.15s ease;
}

.sub {
  font-size: 0.76rem;
  color: var(--text-faint);
  margin-top: 0.1rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.views {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  margin-top: 0.22rem;
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--text-faint);
  white-space: nowrap;
}

.views svg {
  flex-shrink: 0;
  color: var(--accent);
}

.content-card:hover .views {
  color: var(--text-dim);
}

.content-card:hover .title {
  color: var(--accent);
}

/* Variante overlay: portada horizontal con los datos sobre la imagen */
.is-overlay .poster {
  aspect-ratio: 16 / 9;
}

.meta-overlay {
  position: absolute;
  left: 0.5rem;
  right: 0.5rem;
  bottom: 0.5rem;
  padding: 0.5rem 0.7rem;
  border-radius: var(--radius-sm);
  background: rgba(10, 12, 16, 0.55);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  color: #fff;
  transition: opacity 0.2s ease;
}

.meta-overlay .sub {
  color: rgba(255, 255, 255, 0.75);
}

.content-card.is-overlay:hover .meta-overlay {
  opacity: 0;
}
</style>
