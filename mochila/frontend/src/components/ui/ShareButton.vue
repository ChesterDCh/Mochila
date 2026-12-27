<!-- @author yoandev -->
<template>
  <button type="button" class="btn btn-outline" :aria-label="`Compartir «${title}»`" @click="share"><ShareIcon size="18" /> {{ copied ? 'Enlace copiado' : 'Compartir' }}</button>
  <!-- Sin menú de compartir ni permiso para copiar (web sin HTTPS): el enlace queda a la vista -->
  <input v-if="manual" class="link" :value="url" readonly aria-label="Enlace para compartir" @focus="$event.target.select()" />
  <span class="sr-only" role="status">{{ copied ? 'Enlace copiado' : '' }}</span>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { useRouter } from 'vue-router'
import ShareIcon from '@/components/ui/icons/ShareIcon.vue'

const props = defineProps({
  title: { type: String, required: true },
  to: { type: [Object, String], required: true },
})

const router = useRouter()
const copied = ref(false)
const manual = ref(false)
const url = computed(() => new URL(router.resolve(props.to).href, window.location.origin).href)
let timer = 0

async function share() {
  if (navigator.share) {
    try {
      await navigator.share({ title: props.title, url: url.value })
      return
    } catch (err) {
      if (err.name === 'AbortError') return // cerró el menú sin elegir
    }
  }
  try {
    await navigator.clipboard.writeText(url.value)
    copied.value = true
    clearTimeout(timer)
    timer = setTimeout(() => (copied.value = false), 2500)
  } catch {
    manual.value = true
  }
}
onBeforeUnmount(() => clearTimeout(timer))
</script>

<style scoped>
.link {
  min-width: 0;
  min-height: 44px;
  padding: 0 0.8rem;
  border: 1px solid var(--border-strong);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--text);
}
</style>
