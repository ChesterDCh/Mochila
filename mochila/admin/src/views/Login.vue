<template>
  <div class="auth-page">
    <el-card class="auth-card" shadow="always">
      <div class="auth-brand">
        <div class="auth-logo">M</div>
      </div>
      <h1>Panel de administración</h1>
      <p class="subtitle">Acceso exclusivo para administradores y moderadores.</p>

      <el-form label-position="top" @submit.prevent="submit">
        <el-form-item label="Correo electrónico">
          <el-input v-model="email" type="email" required autocomplete="email" size="large" />
        </el-form-item>
        <el-form-item label="Contraseña">
          <el-input v-model="password" type="password" required autocomplete="current-password" size="large" show-password />
        </el-form-item>

        <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />

        <el-button type="primary" native-type="submit" :loading="loading" class="submit" size="large" @click="submit">
          Entrar
        </el-button>
      </el-form>
    </el-card>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref('')

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.login({ email: email.value, password: password.value })
    router.push(route.query.redirect || { name: 'Dashboard' })
  } catch (e) {
    error.value = e.code === 'NOT_STAFF'
      ? e.message
      : (e.response?.data?.message || 'No pudimos iniciar sesión.')
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.auth-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(180deg, var(--bg) 0%, var(--border) 100%);
  padding: 1.5rem;
}

.auth-card {
  width: 100%;
  max-width: 380px;
  border: none;
  border-radius: 14px;
}

.auth-card :deep(.el-card__body) {
  padding: 2.4rem 2rem 2rem;
}

.auth-brand {
  display: flex;
  justify-content: center;
  margin-bottom: 1.2rem;
}

.auth-logo {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: var(--accent);
  color: #fff;
  font-size: 1.3rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.auth-card h1 {
  font-size: 1.25rem;
  text-align: center;
}

.subtitle {
  color: var(--text-dim);
  font-size: 0.85rem;
  text-align: center;
  margin: 0.4rem 0 1.6rem;
}

.auth-card :deep(.el-form-item__label) {
  font-weight: 600;
  color: var(--text);
  padding-bottom: 0.3rem;
}

.form-error {
  margin-bottom: 1rem;
}

.submit {
  width: 100%;
  margin-top: 0.4rem;
}
</style>
