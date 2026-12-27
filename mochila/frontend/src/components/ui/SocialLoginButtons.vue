<template>
  <div v-if="providers.length" class="social-login">
    <div class="divider"><span>o continúa con</span></div>

    <button
      v-for="p in providers"
      :key="p"
      type="button"
      class="btn social-btn"
      :class="`social-${p}`"
      :disabled="!!loading"
      @click="start(p)"
    >
      <svg v-if="p === 'google'" viewBox="0 0 48 48" class="social-icon" aria-hidden="true">
        <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.3 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z" />
        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z" />
        <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.3 0-9.7-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z" />
        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z" />
      </svg>
      <svg v-else-if="p === 'facebook'" viewBox="0 0 24 24" class="social-icon" aria-hidden="true">
        <path fill="currentColor" d="M24 12.07C24 5.41 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.5c-1.5 0-1.96.93-1.96 1.89v2.26h3.32l-.53 3.5h-2.8V24C19.62 23.1 24 18.1 24 12.07z" />
      </svg>
      {{ loading === p ? 'Redirigiendo…' : labels[p] || p }}
    </button>

    <p v-if="error" class="form-error">{{ error }}</p>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { authService, OAUTH_STATE_KEY, OAUTH_REDIRECT_KEY } from '@/services/authService'
import { isNative } from '@/utils/platform'

const props = defineProps({
  // Ruta a la que volver tras iniciar sesión (p. ej. el ?redirect del login)
  redirect: { type: String, default: '' },
})

const labels = { google: 'Continuar con Google', facebook: 'Continuar con Facebook' }

const providers = ref([])
const loading = ref('')
const error = ref('')

async function start(provider) {
  loading.value = provider
  error.value = ''
  try {
    const state = crypto.randomUUID()
    sessionStorage.setItem(OAUTH_STATE_KEY, state)
    sessionStorage.setItem(OAUTH_REDIRECT_KEY, props.redirect)
    window.location.href = await authService.socialRedirectUrl(provider, state)
  } catch (e) {
    error.value = e.response?.data?.message || 'No pudimos conectar con el proveedor.'
    loading.value = ''
  }
}

onMounted(async () => {
  // Google y Facebook no permiten OAuth dentro del WebView de la app móvil
  if (isNative) return
  try {
    providers.value = await authService.socialProviders()
  } catch {
    providers.value = []
  }
})
</script>

<style scoped>
.divider {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  margin: 1.4rem 0 1rem;
  color: var(--text-faint);
  font-size: 0.78rem;
}

.divider::before,
.divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--border);
}

.social-btn {
  width: 100%;
  gap: 0.6rem;
  margin-bottom: 0.6rem;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid var(--border);
  color: var(--text);
}

.social-btn:hover:not(:disabled) {
  border-color: var(--text-dim);
}

.social-facebook .social-icon {
  color: #1877f2;
}

.social-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}
</style>
