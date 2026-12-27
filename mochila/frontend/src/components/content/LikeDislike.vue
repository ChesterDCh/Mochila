<template>
  <!-- Botones "Me gusta" / "No me gusta" con la manito, al estilo de YouTube -->
  <div class="reactions" role="group" aria-label="Valorar">
    <button
      type="button"
      class="reaction like"
      :class="{ active: myReaction === 'like' }"
      :aria-pressed="myReaction === 'like'"
      :disabled="busy"
      title="Me gusta"
      @click="react('like')"
    >
      <ThumbUpIcon :size="20" :filled="myReaction === 'like'" />
      <span>{{ formatCount(likes) }}</span>
    </button>
    <span class="divider" />
    <button
      type="button"
      class="reaction dislike"
      :class="{ active: myReaction === 'dislike' }"
      :aria-pressed="myReaction === 'dislike'"
      :disabled="busy"
      title="No me gusta"
      @click="react('dislike')"
    >
      <ThumbDownIcon :size="20" :filled="myReaction === 'dislike'" />
    </button>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ThumbUpIcon from '@/components/ui/icons/ThumbUpIcon.vue'
import ThumbDownIcon from '@/components/ui/icons/ThumbDownIcon.vue'
import { reactionService } from '@/services/reactionService'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({
  contentId: { type: Number, required: true },
  // En series cada episodio tiene sus propias reacciones
  episodeId: { type: Number, default: null },
})
// Avisa de los contadores para que otras partes de la página (p. ej. la lista de episodios) se actualicen
const emit = defineEmits(['change'])
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const likes = ref(0)
const dislikes = ref(0)
const myReaction = ref(null)
const busy = ref(false)

function apply(summary) {
  likes.value = summary.likes
  dislikes.value = summary.dislikes
  myReaction.value = summary.my_reaction
  emit('change', { likes: likes.value, dislikes: dislikes.value })
}

const videoKey = () => `${props.contentId}:${props.episodeId ?? ''}`

async function load() {
  const key = videoKey()
  likes.value = 0
  dislikes.value = 0
  myReaction.value = null
  const { data } = await reactionService.get(props.contentId, props.episodeId)
  // Si mientras tanto se cambió de video, descartar la respuesta
  if (key === videoKey()) apply(data)
}

// Pulsar la reacción activa la quita; pulsar la otra la cambia
async function react(type) {
  if (!auth.isAuthenticated) {
    router.push({ name: 'Login', query: { redirect: route.fullPath } })
    return
  }
  const previous = { likes: likes.value, dislikes: dislikes.value, my_reaction: myReaction.value }
  const next = myReaction.value === type ? 'none' : type

  // Actualización optimista: el contador cambia al instante
  if (myReaction.value === 'like') likes.value--
  if (myReaction.value === 'dislike') dislikes.value--
  if (next === 'like') likes.value++
  if (next === 'dislike') dislikes.value++
  myReaction.value = next === 'none' ? null : next
  emit('change', { likes: likes.value, dislikes: dislikes.value })

  const key = videoKey()
  busy.value = true
  try {
    const { data } = await reactionService.react(props.contentId, props.episodeId, next)
    if (key === videoKey()) apply(data)
  } catch {
    if (key === videoKey()) apply(previous)
  } finally {
    busy.value = false
  }
}

const compact = new Intl.NumberFormat('es', { notation: 'compact', maximumFractionDigits: 1 })
const formatCount = (n) => (n > 0 ? compact.format(n) : 'Me gusta')

watch(videoKey, load, { immediate: true })
</script>

<style scoped>
.reactions {
  display: inline-flex;
  align-items: center;
  background: var(--surface);
  border-radius: 999px;
  overflow: hidden;
}

.reaction {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.5rem 0.9rem;
  background: none;
  border: none;
  color: var(--text);
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
}

.reaction:hover:not(:disabled) {
  background: var(--surface-hover);
}

.reaction:disabled {
  cursor: progress;
}

.reaction.like {
  padding-left: 1rem;
}

.reaction.dislike {
  padding-right: 1rem;
}

.reaction.active {
  color: var(--accent);
}

.divider {
  width: 1px;
  height: 1.4rem;
  background: var(--border);
}
</style>
