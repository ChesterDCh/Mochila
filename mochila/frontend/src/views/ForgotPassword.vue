<template>
  <div class="auth-page">
    <form class="auth-card" @submit.prevent="submit">
      <h1>Recupera tu contraseña</h1>
      <p class="subtitle">Escribe el correo de tu cuenta y te enviaremos un enlace para crear una contraseña nueva.</p>

      <template v-if="!sentMessage">
        <div class="form-field">
          <label>Correo electrónico</label>
          <input v-model="email" type="email" required autocomplete="email" />
        </div>

        <p v-if="error" class="form-error">{{ error }}</p>

        <button class="btn btn-primary auth-submit" type="submit" :disabled="loading">
          {{ loading ? 'Enviando…' : 'Enviar enlace' }}
        </button>
      </template>
      <p v-else class="sent-msg">{{ sentMessage }} Revisa también la carpeta de spam.</p>

      <p class="switch"><router-link to="/login">Volver a iniciar sesión</router-link></p>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import { authService } from '@/services/authService'

const route = useRoute()

// El login y «Mi cuenta» pasan el correo ya escrito en ?email
const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const loading = ref(false)
const error = ref('')
const sentMessage = ref('')

async function submit() {
  loading.value = true
  error.value = ''
  try {
    const { message } = await authService.forgotPassword(email.value)
    sentMessage.value = message
  } catch (e) {
    error.value = e.response?.status === 429
      ? 'Demasiados intentos. Espera un minuto y vuelve a probar.'
      : e.response?.data?.message || 'No pudimos enviar el enlace.'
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

.auth-submit {
  width: 100%;
  margin-top: 0.4rem;
}

.sent-msg {
  color: var(--success);
  font-size: 0.9rem;
}

.switch {
  text-align: center;
  margin-top: 1.2rem;
  font-size: 0.88rem;
}

.switch a {
  color: var(--accent);
  font-weight: 700;
}
</style>
