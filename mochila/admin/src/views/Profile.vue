<template>
  <div class="profile-page">
    <h1 class="title">Mi perfil</h1>

    <section class="hero panel">
      <div class="hero-cover" />
      <div class="hero-body">
        <label class="hero-avatar" title="Cambiar foto">
          <img v-if="avatarPreview" :src="avatarPreview" :alt="auth.user?.name" />
          <span v-else class="avatar-fallback">{{ initials }}</span>
          <span class="avatar-edit"><el-icon><Camera /></el-icon></span>
          <input type="file" accept="image/*" class="avatar-input" @change="onAvatarInput" />
        </label>
        <div class="hero-info">
          <h2>{{ auth.user?.name }}</h2>
          <p class="hero-email">{{ auth.user?.email }}</p>
          <div class="hero-tags">
            <el-tag v-for="role in auth.roleNames" :key="role" :type="role === 'administrador' ? 'danger' : 'warning'" effect="dark" round class="role-tag">
              {{ roleLabels[role] || role }}
            </el-tag>
            <el-tag v-if="memberSince" type="info" effect="plain" round>Miembro desde {{ memberSince }}</el-tag>
          </div>
        </div>
      </div>
    </section>

    <div class="cards">
      <section class="panel card">
        <header class="card-head">
          <el-icon class="card-icon"><User /></el-icon>
          <div>
            <h3>Datos personales</h3>
            <p>Nombre, correo y foto de tu cuenta.</p>
          </div>
        </header>
        <el-form :model="form" label-position="top" @submit.prevent="save">
          <el-form-item label="Nombre">
            <el-input v-model="form.name" :prefix-icon="User" />
          </el-form-item>
          <el-form-item label="Correo electrónico">
            <el-input v-model="form.email" type="email" :prefix-icon="Message" />
          </el-form-item>
        </el-form>
        <el-alert v-if="avatarFile" title="Nueva foto seleccionada: se guardará con los cambios." type="info" show-icon :closable="false" class="form-error" />
        <el-progress v-if="saving" :percentage="saveProgress" class="progress" />
        <el-alert v-if="error" :title="error" type="error" show-icon :closable="false" class="form-error" />
        <el-button type="primary" :loading="saving" @click="save">Guardar cambios</el-button>
      </section>

      <section class="panel card">
        <header class="card-head">
          <el-icon class="card-icon"><Lock /></el-icon>
          <div>
            <h3>Cambiar contraseña</h3>
            <p>Usa al menos 8 caracteres.</p>
          </div>
        </header>
        <!-- Las cuentas creadas con Google/Facebook no tienen contraseña propia -->
        <template v-if="hasPassword">
          <el-form :model="passwordForm" label-position="top" @submit.prevent="changePassword">
            <el-form-item label="Contraseña actual">
              <el-input v-model="passwordForm.current_password" type="password" show-password :prefix-icon="Lock" />
            </el-form-item>
            <el-form-item label="Nueva contraseña">
              <el-input v-model="passwordForm.password" type="password" show-password :prefix-icon="Key" />
            </el-form-item>
            <el-form-item label="Confirmar nueva contraseña">
              <el-input v-model="passwordForm.password_confirmation" type="password" show-password :prefix-icon="Key" />
            </el-form-item>
          </el-form>
          <el-alert v-if="passwordError" :title="passwordError" type="error" show-icon :closable="false" class="form-error" />
          <el-button type="primary" plain :loading="changingPassword" @click="changePassword">Cambiar contraseña</el-button>
        </template>
        <el-alert
          v-else
          title="Entras con una red social, así que tu cuenta no tiene contraseña propia."
          type="info"
          show-icon
          :closable="false"
        />
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { Camera, Key, Lock, Message, User } from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import { userService } from '@/services/userService'

const auth = useAuthStore()

const form = reactive({
  name: auth.user?.name || '',
  email: auth.user?.email || '',
})

const avatarFile = ref(null)
const avatarPreview = ref(auth.user?.avatar_url || '')
const saving = ref(false)
const saveProgress = ref(0)
const error = ref('')

const initials = computed(() => (auth.user?.name || '?').trim().charAt(0).toUpperCase())
const hasPassword = computed(() => auth.user?.has_password !== false)

const roleLabels = {
  administrador: 'Administrador',
  moderador: 'Moderador',
}

const memberSince = computed(() => {
  const created = auth.user?.created_at
  if (!created) return ''
  return new Date(created).toLocaleDateString('es', { month: 'long', year: 'numeric' })
})

function onAvatarChange(file) {
  if (!file) return
  avatarFile.value = file
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value)
  avatarPreview.value = URL.createObjectURL(file)
}

function onAvatarInput(e) {
  onAvatarChange(e.target.files?.[0])
  e.target.value = ''
}

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})
const changingPassword = ref(false)
const passwordError = ref('')

async function changePassword() {
  changingPassword.value = true
  passwordError.value = ''
  try {
    await userService.changePassword({ ...passwordForm })
    passwordForm.current_password = ''
    passwordForm.password = ''
    passwordForm.password_confirmation = ''
    ElMessage.success('Contraseña actualizada')
  } catch (e) {
    passwordError.value = e.response?.data?.message || 'No se pudo cambiar la contraseña.'
  } finally {
    changingPassword.value = false
  }
}

async function save() {
  saving.value = true
  saveProgress.value = 0
  error.value = ''
  try {
    const onProgress = (pct) => (saveProgress.value = pct)
    const user = await userService.updateProfile({ ...form, avatarFile: avatarFile.value }, { onProgress })
    auth.user.name = user.name
    auth.user.email = user.email
    auth.user.avatar_url = user.avatar_url
    avatarFile.value = null
    ElMessage.success('Perfil actualizado')
  } catch (e) {
    error.value = e.response?.data?.message || 'No se pudo actualizar el perfil.'
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.title {
  margin-bottom: 1.2rem;
}

.panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md, 8px);
}

/* ---------- Cabecera ---------- */
.hero {
  overflow: hidden;
  margin-bottom: 1.2rem;
}

.hero-cover {
  height: 110px;
  background:
    radial-gradient(circle at 12% 130%, rgba(37, 99, 235, 0.55), transparent 55%),
    linear-gradient(120deg, var(--chrome-bg) 0%, #3b4250 60%, #2a3a5c 100%);
}

.hero-body {
  display: flex;
  align-items: flex-end;
  gap: 1.2rem;
  padding: 0 1.5rem 1.4rem;
  margin-top: -44px;
}

.hero-avatar {
  position: relative;
  flex-shrink: 0;
  width: 104px;
  height: 104px;
  border-radius: 50%;
  border: 4px solid var(--surface);
  background: var(--surface);
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.15);
  cursor: pointer;
}

.hero-avatar img,
.avatar-fallback {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
}

.avatar-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, var(--accent), #7c3aed);
  color: #fff;
  font-weight: 800;
  font-size: 2.2rem;
}

.avatar-edit {
  position: absolute;
  right: -2px;
  bottom: -2px;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--accent);
  color: #fff;
  border: 3px solid var(--surface);
  transition: transform 0.15s ease;
}

.hero-avatar:hover .avatar-edit {
  transform: scale(1.1);
}

.avatar-input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  overflow: hidden;
}

.hero-info {
  min-width: 0;
  padding-bottom: 0.2rem;
}

.hero-info h2 {
  font-size: 1.35rem;
  overflow-wrap: anywhere;
  /* El nombre queda sobre la banda oscura de portada */
  color: whitesmoke;
  margin-bottom: 0.9rem;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
}

.hero-email {
  color: var(--text-dim);
  font-size: 0.9rem;
  margin-top: 0.15rem;
  overflow-wrap: anywhere;
}

.hero-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-top: 0.6rem;
}

.role-tag {
  color: whitesmoke;
}

/* ---------- Tarjetas ---------- */
.cards {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.2rem;
  align-items: start;
}

.card {
  padding: 1.5rem;
}

.card-head {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  padding-bottom: 1rem;
  margin-bottom: 1.2rem;
  border-bottom: 1px solid var(--border);
}

.card-icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: rgba(37, 99, 235, 0.1);
  color: var(--accent);
  font-size: 18px;
}

.card-head h3 {
  font-size: 1rem;
}

.card-head p {
  color: var(--text-dim);
  font-size: 0.82rem;
  margin-top: 0.1rem;
}

.progress {
  margin-bottom: 1rem;
}

.form-error {
  margin-bottom: 1rem;
}

@media (max-width: 900px) {
  .cards {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .hero-body {
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 0 1rem 1.2rem;
  }

  .hero-info h2 {
    color: var(--text);
    margin-bottom: 0;
    text-shadow: none;
  }

  .hero-tags {
    justify-content: center;
  }

  .card {
    padding: 1.1rem;
  }
}
</style>
