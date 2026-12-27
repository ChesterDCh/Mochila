<template>
  <div class="auth-page">
    <form class="auth-card" @submit.prevent="submit">
      <h1>Crea tu cuenta</h1>
      <p class="subtitle">Regístrate para armar tus playlists y llevar el historial de lo que ves.</p>

      <div class="form-field">
        <label>Nombre</label>
        <input v-model="name" type="text" required autocomplete="name" />
      </div>
      <div class="form-field">
        <label>Correo electrónico</label>
        <input v-model="email" type="email" required autocomplete="email" />
      </div>
      <div class="form-field">
        <label>Contraseña</label>
        <input v-model="password" type="password" required minlength="8" autocomplete="new-password" />
      </div>
      <div class="form-field">
        <label>Confirmar contraseña</label>
        <input v-model="passwordConfirmation" type="password" required minlength="8" autocomplete="new-password" />
      </div>

      <p v-if="error" class="form-error">{{ error }}</p>

      <button class="btn btn-primary auth-submit" type="submit" :disabled="loading">
        {{ loading ? 'Creando cuenta…' : 'Registrarme' }}
      </button>

      <SocialLoginButtons redirect="/mi-cuenta" />

      <p class="switch">¿Ya tienes cuenta? <router-link to="/login">Inicia sesión</router-link></p>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import SocialLoginButtons from '@/components/ui/SocialLoginButtons.vue'

const auth = useAuthStore()
const router = useRouter()

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const error = ref('')

async function submit() {
  if (password.value !== passwordConfirmation.value) {
    error.value = 'Las contraseñas no coinciden.'
    return
  }
  loading.value = true
  error.value = ''
  try {
    await auth.register({
      name: name.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    router.push({ name: 'MyAccount' })
  } catch (e) {
    error.value = e.response?.data?.message || 'No pudimos crear tu cuenta.'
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
</style>
