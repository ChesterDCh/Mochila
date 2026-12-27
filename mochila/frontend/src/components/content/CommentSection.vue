<template>
  <section class="comments">
    <h3>Comentarios <span class="count">({{ total }})</span></h3>

    <form v-if="auth.isAuthenticated" class="comment-form" @submit.prevent="submit">
      <img :src="auth.user?.avatar_url" class="avatar" v-if="auth.user?.avatar_url" />
      <span v-else class="avatar avatar-fallback">{{ (auth.user?.name || '?').charAt(0).toUpperCase() }}</span>
      <input v-model="draft" type="text" placeholder="Escribe un comentario…" maxlength="500" />
      <button class="btn btn-primary btn-sm" type="submit" :disabled="!draft.trim()">Publicar</button>
    </form>
    <p v-else class="login-hint">
      <router-link :to="{ name: 'Login' }">Inicia sesión</router-link> para dejar un comentario.
    </p>

    <ul class="comment-list">
      <li v-for="comment in comments" :key="comment.id" class="comment">
        <img :src="comment.user?.avatar_url" class="avatar" v-if="comment.user?.avatar_url" />
        <span v-else class="avatar avatar-fallback">{{ (comment.user?.name || '?').charAt(0).toUpperCase() }}</span>
        <div class="body">
          <p class="author">{{ comment.user?.name }}</p>
          <p class="text">{{ comment.comment_text }}</p>
        </div>
      </li>
      <li v-if="!comments.length" class="empty-state" style="padding: 1.5rem 0">
        Sé el primero en comentar.
      </li>
    </ul>

    <Pagination :current-page="currentPage" :last-page="lastPage" @update:current-page="emit('update:currentPage', $event)" />
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import Pagination from '@/components/ui/Pagination.vue'

defineProps({
  comments: { type: Array, default: () => [] },
  total: { type: Number, default: 0 },
  currentPage: { type: Number, default: 1 },
  lastPage: { type: Number, default: 1 },
})
const emit = defineEmits(['add', 'update:currentPage'])

const auth = useAuthStore()
const draft = ref('')

function submit() {
  if (!draft.value.trim()) return
  emit('add', draft.value.trim())
  draft.value = ''
}
</script>

<style scoped>
.comments h3 {
  font-size: 1.1rem;
  margin-bottom: 1rem;
}

.count {
  color: var(--text-faint);
  font-weight: 500;
}

.comment-form {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  margin-bottom: 1.6rem;
}

.comment-form input {
  flex: 1;
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 0.6rem 0.8rem;
  color: var(--text);
}

.comment-form input:focus {
  outline: none;
  border-color: var(--accent);
}

.login-hint {
  color: var(--text-dim);
  font-size: 0.9rem;
  margin-bottom: 1.5rem;
}

.login-hint a {
  color: var(--accent);
  font-weight: 600;
}

.comment-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 1.1rem;
}

.comment {
  display: flex;
  gap: 0.7rem;
}

.avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}

.avatar-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--gradient-brand);
  color: #0a0c10;
  font-weight: 800;
  font-size: 0.85rem;
}

.author {
  font-size: 0.85rem;
  font-weight: 700;
}

.text {
  font-size: 0.9rem;
  color: var(--text-dim);
  margin-top: 0.15rem;
}

</style>
