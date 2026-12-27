<template>
  <div class="auth-page">
    <form class="auth-card" @submit.prevent="submit">
      <h1>Crea una contraseña nueva</h1>

      <template v-if="!linkValid">
        <p class="form-error">El enlace está incompleto. Ábrelo de nuevo desde el correo o solicita uno nuevo.</p>
        <router-link :to="{ name: 'ForgotPassword' }" class="btn btn-primary auth-submit">Solicitar enlace</router-link>
      </template>

      <template v-else-if="!done">
        <p class="subtitle">Para la cuenta {{ email }}</p>
        <div class="form-field">
          <label>Nueva contraseña</label>
          <input v-model="password" type="password" required minlength="8" autocomplete="new-password" />
        </div>
        <div class="form-field">
          <label>Confirmar contraseña</label>
          <input v-model="passwordConfirmation" type="password" required minlength="8" autocomplete="new-password" />
        </div>

        <p v-if="error" class="form-error">
          {{ error }}
          <router-link v-if="expired" :to="{ name: 'ForgotPassword', query: { email } }">Solicitar otro enlace</router-link>
        </p>

        <button class="btn btn-primary auth-submit" type="submit" :disabled="loading">
          {{ loading ? 'Guardando…' : 'Guardar contraseña' }}
        </button>
      </template>

      <template v-else>
        <p class="done-msg">{{ done }}</p>
        <router-link :to="{ name: 'Login' }" class="btn btn-primary auth-submit">Iniciar sesión</router-link>
      </template>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'
import { authService } from '@/services/authService'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()

// Llegan en el enlace del correo (User::sendPasswordResetNotification)
const token = typeof route.query.token === 'string' ? route.query.token : ''
const email = typeof route.query.email === 'string' ? route.query.email : ''
const linkValid = !!(token && email)

const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const error = ref('')
const expired = ref(false)
const done = ref('')

async function submit() {
  if (password.value !== passwordConfirmation.value) {
    error.value = 'Las contraseñas no coinciden.'
    return
  }
  loading.value = true
  error.value = ''
  expired.value = false
  try {
    const { message } = await authService.resetPassword({
      token,
      email,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    // El backend cierra todas las sesiones de la cuenta
    if (auth.isAuthenticated) await auth.logout().catch(() => {})
    done.value = message
  } catch (e) {
    const errors = e.response?.data?.errors
    expired.value = !!errors?.email
    error.value = (errors && Object.values(errors)[0]?.[0]) || e.response?.data?.message || 'No pudimos guardar la contraseña.'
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

.form-error a {
  color: var(--accent);
  font-weight: 700;
}

.done-msg {
  color: var(--success);
  font-size: 0.9rem;
  margin: 1rem 0;
}
</style>
