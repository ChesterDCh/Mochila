<template>
  <div class="auth-page">
    <div class="auth-card">
      <template v-if="error">
        <h1>No pudimos iniciar sesión</h1>
        <p class="form-error">{{ error }}</p>
        <router-link to="/login" class="btn btn-primary auth-submit">Volver a intentarlo</router-link>
      </template>
      <template v-else>
        <h1>Iniciando sesión…</h1>
        <p class="subtitle">Estamos validando tu cuenta de {{ providerName }}.</p>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { OAUTH_STATE_KEY, OAUTH_REDIRECT_KEY } from '@/services/authService'

// Google/Facebook redirigen aquí con ?code&state tras autorizar
const props = defineProps({
  provider: { type: String, required: true },
})

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const error = ref('')
const providerName = computed(() => props.provider.charAt(0).toUpperCase() + props.provider.slice(1))

onMounted(async () => {
  const expectedState = sessionStorage.getItem(OAUTH_STATE_KEY)
  const redirect = sessionStorage.getItem(OAUTH_REDIRECT_KEY)
  sessionStorage.removeItem(OAUTH_STATE_KEY)
  sessionStorage.removeItem(OAUTH_REDIRECT_KEY)

  const { code, state } = route.query
  if (route.query.error || !code) {
    error.value = 'Cancelaste el inicio de sesión o el proveedor lo rechazó.'
    return
  }
  if (!expectedState || state !== expectedState) {
    error.value = 'La solicitud de inicio de sesión no es válida o caducó.'
    return
  }

  try {
    await auth.socialLogin(props.provider, code)
    router.replace(redirect || { name: 'Home' })
  } catch (e) {
    const errors = e.response?.data?.errors
    error.value = (errors && Object.values(errors)[0]?.[0]) || e.response?.data?.message || 'No pudimos iniciar sesión.'
  }
})
</script>

<style scoped>
.auth-page {
  display: flex;
  justify-content: center;
  padding: 3.5rem 1rem;
}

.auth-card {
  width: 100%;
  max-width: 400px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 2.2rem;
  text-align: center;
}

.auth-card h1 {
  font-size: 1.4rem;
}

.subtitle {
  color: var(--text-dim);
  font-size: 0.88rem;
  margin-top: 0.6rem;
}

.form-error {
  margin: 1rem 0;
}

.auth-submit {
  width: 100%;
}
</style>
