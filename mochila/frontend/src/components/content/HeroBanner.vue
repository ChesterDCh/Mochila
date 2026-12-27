<template>
  <section class="hero" v-if="content">
    <img :src="content.backdrop_url" :alt="content.title" class="hero-bg" />
    <div class="hero-fade" />
    <div class="container hero-content">
      <span class="badge badge-accent">{{ eyebrow }}</span>
      <h1>{{ content.title }}</h1>
      <p class="hero-meta">
        <span v-if="content.release_year">{{ content.release_year }}</span>
        <span v-if="content.genre">· {{ content.genre.name }}</span>
        <span v-if="content.rating">· <StarIcon size="12" /> {{ content.rating.toFixed(1) }}</span>
      </p>
      <p class="hero-desc">{{ content.description }}</p>
      <div class="hero-actions">
        <router-link :to="{ name: 'Player', params: { slug: content.slug } }" class="btn btn-primary">
          <PlayIcon size="18" /> Ver ahora
        </router-link>
        <router-link :to="contentRoute(content)" class="btn btn-ghost">
          <InfoIcon size="18" /> Más información
        </router-link>
      </div>
    </div>
  </section>
</template>

<script setup>
import { contentRoute } from '@/utils/content'
import PlayIcon from '@/components/ui/icons/PlayIcon.vue'
import InfoIcon from '@/components/ui/icons/InfoIcon.vue'
import StarIcon from '@/components/ui/icons/StarIcon.vue'

defineProps({
  content: { type: Object, default: null },
  eyebrow: { type: String, default: 'Destacado' },
})
</script>

<style scoped>
.hero {
  position: relative;
  height: min(78vh, 640px);
  min-height: 380px;
  display: flex;
  align-items: flex-end;
  overflow: hidden;
}

.hero-bg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.hero-fade {
  position: absolute;
  inset: 0;
  /* El degradado oscuro es fijo (no depende del tema) para que el texto blanco
     siempre se lea sobre la foto; solo el borde inferior se funde con el fondo. */
  background:
    linear-gradient(to top, var(--bg) 0%, transparent 7%),
    linear-gradient(to top, rgba(8, 10, 18, 0.88) 10%, rgba(8, 10, 18, 0.55) 50%, rgba(8, 10, 18, 0.16) 82%),
    linear-gradient(to right, rgba(8, 10, 18, 0.74) 0%, transparent 62%);
}

.hero-content {
  position: relative;
  padding-bottom: 3rem;
  max-width: 640px;
  /* El texto va sobre la foto con degradado oscuro: siempre en claro */
  color: #fff;
}

.hero h1 {
  font-size: clamp(1.8rem, 4vw, 3rem);
  margin: 0.7rem 0 0.5rem;
  color: #fff;
  text-shadow: 0 2px 18px rgba(0, 0, 0, 0.35);
}

.hero-meta {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  color: rgba(255, 255, 255, 0.86);
  font-size: 0.9rem;
  font-weight: 600;
}

.hero-desc {
  margin-top: 0.8rem;
  color: rgba(255, 255, 255, 0.84);
  font-size: 0.95rem;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8rem;
  margin-top: 1.4rem;
}

.hero-actions .btn-ghost {
  color: #fff;
  background: rgba(255, 255, 255, 0.16);
  border-color: rgba(255, 255, 255, 0.22);
}

.hero-actions .btn-ghost:hover {
  background: rgba(255, 255, 255, 0.26);
}

@media (max-width: 640px) {
  .hero {
    height: 62vh;
  }
}
</style>
