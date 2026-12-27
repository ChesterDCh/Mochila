<template>
  <div class="auth-page">
    <form class="auth-card" @submit.prevent="submit">
      <h1>Inicia sesión</h1>
      <p class="subtitle">Entra para guardar favoritos, historial y playlists.</p>

      <div class="form-field">
        <label>Correo electrónico</label>
        <input v-model="email" type="email" required autocomplete="email" />
      </div>
      <div class="form-field">
        <label>Contraseña</label>
        <input v-model="password" type="password" required autocomplete="current-password" />
        <router-link :to="{ name: 'ForgotPassword', query: email ? { email } : {} }" class="forgot-link">
          ¿Olvidaste tu contraseña?
        </router-link>
      </div>

      <p v-if="error" class="form-error">{{ error }}</p>

      <button class="btn btn-primary auth-submit" type="submit" :disabled="loading">
        {{ loading ? 'Entrando…' : 'Entrar' }}
      </button>

      <SocialLoginButtons :redirect="redirectPath" />

      <p class="switch">¿No tienes cuenta? <router-link to="/registro">Regístrate</router-link></p>

      <div class="demo-hint">
        <p>Cuentas demo (modo mock, cualquier contraseña):</p>
        <ul>
          <li v-for="acc in demoAccounts" :key="acc.email">{{ acc.email }} — {{ acc.name }}</li>
        </ul>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { DEMO_ACCOUNTS } from '@/services/authService'
import SocialLoginButtons from '@/components/ui/SocialLoginButtons.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref('')
const demoAccounts = DEMO_ACCOUNTS
const redirectPath = typeof route.query.redirect === 'string' ? route.query.redirect : ''

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.login({ email: email.value, password: password.value })
    router.push(route.query.redirect || { name: 'Home' })
  } catch (e) {
    error.value = e.response?.data?.message || 'No pudimos iniciar sesión.'
  } finally {
    loading.value = false
  }
}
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
}

.auth-card h1 {
  font-size: 1.5rem;
}

.subtitle {
  color: var(--text-dim);
  font-size: 0.88rem;
  margin: 0.4rem 0 1.5rem;
}

.forgot-link {
  display: inline-block;
  margin-top: 0.4rem;
  font-size: 0.8rem;
  color: var(--accent);
}

.auth-submit {
  width: 100%;
  margin-top: 0.4rem;
}

.switch {
  text-align: center;
  margin-top: 1.2rem;
  font-size: 0.88rem;
  color: var(--text-dim);
}

.switch a {
  color: var(--accent);
  font-weight: 700;
}

.demo-hint {
  margin-top: 1.6rem;
  padding-top: 1.2rem;
  border-top: 1px solid var(--border);
  font-size: 0.78rem;
  color: var(--text-faint);
}

.demo-hint ul {
  margin-top: 0.4rem;
  padding-left: 1rem;
}
</style>
