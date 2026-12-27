<template>
  <section class="row" v-if="items.length">
    <div class="section-title">
      <h2>{{ title }}</h2>
      <router-link v-if="seeAllTo" :to="seeAllTo" class="see-all">Ver todo →</router-link>
    </div>

    <div class="row-wrap">
      <button v-if="canScrollLeft" class="nav-btn left" type="button" @click="scrollBy(-1)" aria-label="Anterior">
        <ChevronIcon direction="left" />
      </button>

      <div ref="track" class="scroll-row" @scroll="updateScrollState">
        <ContentCard v-for="item in items" :key="item.id" :content="item" />
      </div>

      <button v-if="canScrollRight" class="nav-btn right" type="button" @click="scrollBy(1)" aria-label="Siguiente">
        <ChevronIcon direction="right" />
      </button>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, nextTick } from 'vue'
import ContentCard from './ContentCard.vue'
import ChevronIcon from '@/components/ui/icons/ChevronIcon.vue'

defineProps({
  title: { type: String, required: true },
  items: { type: Array, default: () => [] },
  seeAllTo: { type: [Object, String], default: null },
})

const track = ref(null)
const canScrollLeft = ref(false)
const canScrollRight = ref(false)

function updateScrollState() {
  const el = track.value
  if (!el) return
  canScrollLeft.value = el.scrollLeft > 8
  canScrollRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 8
}

function scrollBy(dir) {
  const el = track.value
  if (!el) return
  el.scrollBy({ left: dir * el.clientWidth * 0.85, behavior: 'smooth' })
}

onMounted(() => nextTick(updateScrollState))
</script>

<style scoped>
.row {
  margin-bottom: 2.2rem;
}

.row-wrap {
  position: relative;
}

.nav-btn {
  position: absolute;
  top: 0;
  bottom: 0.9rem;
  width: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(to right, var(--bg) 30%, transparent);
  border: none;
  color: var(--text);
  z-index: 2;
}

.nav-btn.right {
  right: 0;
  left: auto;
  background: linear-gradient(to left, var(--bg) 30%, transparent);
}

.nav-btn.left {
  left: 0;
}

.nav-btn:hover {
  color: var(--accent);
}
</style>
