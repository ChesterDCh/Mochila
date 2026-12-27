<template>
  <div class="container account">
    <header class="profile-hero">
      <div class="hero-cover" />
      <div class="hero-body">
        <label class="hero-avatar" title="Cambiar foto">
          <img v-if="avatarPreview" :src="avatarPreview" :alt="auth.user?.name" />
          <span v-else class="avatar-fallback">{{ initials }}</span>
          <span class="avatar-edit" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" /><circle cx="12" cy="13" r="4" /></svg>
          </span>
          <input type="file" accept="image/*" class="avatar-input" @change="onAvatarChange" />
        </label>
        <div class="hero-info">
          <h1>{{ auth.user?.name }}</h1>
          <p class="hero-email">{{ auth.user?.email }}</p>
          <div class="hero-meta">
            <span v-if="memberSince" class="meta-chip">Miembro desde {{ memberSince }}</span>
            <span class="meta-chip">{{ auth.hasPassword ? 'Cuenta con correo' : 'Cuenta de red social' }}</span>
          </div>
        </div>
        <ul class="hero-stats">
          <li><strong>{{ favorites.length }}</strong><span>Favoritos</span></li>
          <li><strong>{{ history.length }}</strong><span>Vistos</span></li>
          <li><strong>{{ playlists.length }}</strong><span>Listas</span></li>
        </ul>
      </div>
    </header>

    <nav class="tabs" role="tablist">
      <button
        v-for="t in tabs"
        :key="t.id"
        type="button"
        role="tab"
        :aria-selected="tab === t.id"
        :class="{ active: tab === t.id }"
        @click="selectTab(t.id)"
      >
        {{ t.label }}
      </button>
    </nav>

    <section v-if="tab === 'perfil'" class="panel profile-grid">
      <form class="card" @submit.prevent="saveProfile">
        <div class="card-head">
          <h2>Datos personales</h2>
          <p>Así te verán en Mochila.</p>
        </div>
        <div class="form-field">
          <label for="profile-name">Nombre</label>
          <input id="profile-name" v-model="profileName" type="text" />
        </div>
        <div class="form-field">
          <label for="profile-email">Correo electrónico</label>
          <input id="profile-email" v-model="profileEmail" type="email" />
        </div>
        <p v-if="avatarFile" class="pending-avatar">Nueva foto lista: se guardará con los cambios.</p>
        <div class="card-actions">
          <button class="btn btn-primary" type="submit" :disabled="savingProfile">
            {{ savingProfile ? 'Guardando…' : 'Guardar cambios' }}
          </button>
          <p v-if="savedMessage" class="saved-msg">{{ savedMessage }}</p>
        </div>
      </form>

      <!-- Las cuentas creadas con Google/Facebook no tienen contraseña propia -->
      <form v-if="auth.hasPassword" class="card" @submit.prevent="savePassword">
        <div class="card-head">
          <h2>Cambiar contraseña</h2>
          <p>Usa al menos 8 caracteres.</p>
        </div>
        <div class="form-field">
          <label for="current-password">Contraseña actual</label>
          <input id="current-password" v-model="currentPassword" type="password" autocomplete="current-password" />
        </div>
        <div class="form-field">
          <label for="new-password">Nueva contraseña</label>
          <input id="new-password" v-model="newPassword" type="password" autocomplete="new-password" />
        </div>
        <div class="form-field">
          <label for="new-password-confirmation">Confirmar nueva contraseña</label>
          <input id="new-password-confirmation" v-model="newPasswordConfirmation" type="password" autocomplete="new-password" />
        </div>
        <div class="card-actions">
          <button class="btn btn-outline" type="submit" :disabled="changingPassword">
            {{ changingPassword ? 'Cambiando…' : 'Cambiar contraseña' }}
          </button>
          <p v-if="passwordError" class="password-error">{{ passwordError }}</p>
          <p v-if="passwordMessage" class="saved-msg">{{ passwordMessage }}</p>
        </div>
      </form>
      <div v-else class="card">
        <div class="card-head">
          <h2>Contraseña</h2>
        </div>
        <p class="social-hint">
          Entras con una red social, así que tu cuenta no tiene contraseña.
          <router-link :to="{ name: 'ForgotPassword', query: { email: auth.user?.email } }">Crear una contraseña</router-link>
          si también quieres entrar con tu correo.
        </p>
      </div>

      <div class="card session-card">
        <div class="card-head">
          <h2>Sesión</h2>
          <p>Cierra la sesión en este dispositivo.</p>
        </div>
        <button class="btn btn-danger" type="button" @click="logout">Cerrar sesión</button>
      </div>
    </section>

    <section v-else-if="tab === 'favoritos'" class="panel">
      <div v-if="favorites.length" class="favorites-grid">
        <!-- Captura el clic de la tarjeta: se abre en un popup en vez de navegar -->
        <div v-for="item in favorites" :key="item.id" @click.capture.prevent="openContent(item)">
          <ContentCard :content="item" width="100%" overlay />
        </div>
      </div>
      <div v-else class="empty-state">
        <h3>Aún no tienes favoritos</h3>
        <p>Pulsa «Agregar a favoritos» (♡) en cualquier película, serie o álbum.</p>
      </div>
    </section>

    <section v-else-if="tab === 'historial'" class="panel">
      <ul v-if="history.length" class="history-list">
        <li v-for="h in history" :key="h.content_id + '-' + (h.episode_id || 0)">
          <button type="button" class="history-item" @click="openContent(h.content, h.episode)">
            <span class="thumb">
              <img :src="h.content.backdrop_url" :alt="h.content.title" />
            </span>
            <span class="body">
              <span class="title">{{ h.content.title }}<span v-if="h.episode"> — {{ h.episode.title }}</span></span>
              <span class="progress-track">
                <span class="progress-fill" :style="{ width: h.completed ? '100%' : '45%' }" />
              </span>
              <span class="status">{{ h.completed ? 'Visto' : 'En progreso' }}</span>
            </span>
          </button>
        </li>
      </ul>
      <div v-else class="empty-state">
        <h3>Sin historial todavía</h3>
      </div>
    </section>

    <section v-else class="panel">
      <p class="playlists-hint">Administra tus listas completas en <router-link :to="{ name: 'MyPlaylists' }">Mis listas</router-link>.</p>
      <div v-if="playlists.length" class="playlist-summary">
        <button
          v-for="p in playlists"
          :key="p.id"
          type="button"
          class="playlist-chip"
          @click="openModal({ kind: 'playlist', id: p.id })"
        >
          <strong>{{ p.title }}</strong>
          <!-- Las listas de música guardan canciones; las demás, películas y series -->
          <span v-if="p.kind === 'music'">♪ {{ p.songs_count ?? p.songs?.length ?? 0 }} canción(es)</span>
          <span v-else>{{ p.items_count ?? p.items?.length ?? 0 }} título(s)</span>
        </button>
      </div>
      <p v-else class="playlists-hint">Aún no tienes listas.</p>
    </section>

    <!-- Popup del perfil: listas y títulos se abren aquí sin salir de Mi cuenta -->
    <AppModal
      v-if="modalTop"
      ref="modal"
      :label="modalTop.kind === 'playlist' ? 'Lista' : modalTop.content.title"
      :back="modalStack.length > 1"
      @close="closeModal"
      @back="modalStack.pop()"
    >
      <PlaylistView
        v-if="modalTop.kind === 'playlist'"
        :id="modalTop.id"
        embedded
        @changed="loadPlaylists"
        @open-content="openContent"
        @play="closeModal"
      />
      <ContentPreview
        v-else
        :key="modalTop.content.slug"
        :slug="modalTop.content.slug"
        :type="modalTop.content.type"
        :episode="modalTop.episode"
        @favorite-changed="loadFavorites"
        @play="closeModal"
      />
      <template #footer>
        <router-link :to="modalTop.kind === 'playlist' ? { name: 'PlaylistDetail', params: { id: modalTop.id } } : contentRoute(modalTop.content)">
          Abrir página completa →
        </router-link>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ContentCard from '@/components/content/ContentCard.vue'
import ContentPreview from '@/components/content/ContentPreview.vue'
import PlaylistView from '@/components/playlist/PlaylistView.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { useAuthStore } from '@/stores/auth'
import { userService } from '@/services/userService'
import { contentService } from '@/services/contentService'
import { playlistService } from '@/services/playlistService'
import { contentRoute } from '@/utils/content'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const tabs = [
  { id: 'perfil', label: 'Perfil' },
  { id: 'favoritos', label: 'Favoritos' },
  { id: 'historial', label: 'Historial' },
  { id: 'playlists', label: 'Mis listas' },
]
// La pestaña vive en la URL (?tab=) para que "atrás" vuelva a ella
const tab = computed(() => (tabs.some((t) => t.id === route.query.tab) ? route.query.tab : 'perfil'))

function selectTab(id) {
  router.replace({ query: { ...route.query, tab: id === 'perfil' ? undefined : id } })
}

// Popup: pila de niveles (lista → título) para poder volver con "← Volver"
const modal = ref(null)
const modalStack = ref([])
const modalTop = computed(() => modalStack.value[modalStack.value.length - 1])

async function openModal(entry) {
  modalStack.value.push(entry)
  await nextTick()
  modal.value?.scrollTop()
}

function openContent(content, episode = null) {
  openModal({ kind: 'content', content, episode })
}

function closeModal() {
  modalStack.value = []
}

const profileName = ref(auth.user?.name || '')
const profileEmail = ref(auth.user?.email || '')
const savingProfile = ref(false)
const savedMessage = ref('')
const avatarFile = ref(null)
const avatarPreview = ref(auth.user?.avatar_url || '')

const currentPassword = ref('')
const newPassword = ref('')
const newPasswordConfirmation = ref('')
const changingPassword = ref(false)
const passwordMessage = ref('')
const passwordError = ref('')

const favorites = ref([])
const history = ref([])
const playlists = ref([])

const initials = computed(() => (auth.user?.name || '?').trim().charAt(0).toUpperCase())

const memberSince = computed(() => {
  const created = auth.user?.created_at
  if (!created) return ''
  return new Date(created).toLocaleDateString('es', { month: 'long', year: 'numeric' })
})

function onAvatarChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  avatarFile.value = file
  avatarPreview.value = URL.createObjectURL(file)
}

async function saveProfile() {
  savingProfile.value = true
  savedMessage.value = ''
  try {
    const { data } = await userService.updateProfile({
      name: profileName.value,
      email: profileEmail.value,
      avatarFile: avatarFile.value,
    })
    auth.user.name = data.name
    auth.user.email = data.email
    auth.user.avatar_url = data.avatar_url
    avatarFile.value = null
    savedMessage.value = 'Perfil actualizado.'
  } finally {
    savingProfile.value = false
  }
}

async function savePassword() {
  changingPassword.value = true
  passwordMessage.value = ''
  passwordError.value = ''
  try {
    await userService.changePassword({
      current_password: currentPassword.value,
      password: newPassword.value,
      password_confirmation: newPasswordConfirmation.value,
    })
    currentPassword.value = ''
    newPassword.value = ''
    newPasswordConfirmation.value = ''
    passwordMessage.value = 'Contraseña actualizada.'
  } catch (e) {
    passwordError.value = e.response?.data?.message || 'No se pudo cambiar la contraseña.'
  } finally {
    changingPassword.value = false
  }
}

function logout() {
  auth.logout()
  router.push({ name: 'Home' })
}

onMounted(async () => {
  await loadFavorites()

  const { data } = await contentService.getWatchHistory()
  history.value = data

  await loadPlaylists()
})

async function loadFavorites() {
  favorites.value = await userService.listFavorites()
}

async function loadPlaylists() {
  const { data } = await playlistService.myPlaylists()
  playlists.value = data
}
</script>

<style scoped>
.account {
  padding-top: 2rem;
}

/* ---------- Cabecera del perfil ---------- */
.profile-hero {
  position: relative;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  overflow: hidden;
  margin-bottom: 1.8rem;
}

.hero-cover {
  height: 120px;
  background:
    radial-gradient(circle at 15% 120%, rgba(116, 58, 146, 0.85), transparent 55%),
    radial-gradient(circle at 85% -20%, rgba(34, 211, 238, 0.55), transparent 50%),
    linear-gradient(120deg, #1a1030 0%, #241238 45%, #0f2a33 100%);
}

.hero-body {
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: end;
  gap: 1.4rem;
  padding: 0 1.8rem 1.6rem;
}

.hero-avatar {
  position: relative;
  width: 112px;
  height: 112px;
  /* El avatar sobresale sobre la portada; los datos van sobre la tarjeta
     (si no, en tema claro el nombre quedaría oscuro sobre la portada). */
  margin-top: -56px;
  align-self: start;
  border-radius: 50%;
  padding: 4px;
  background: var(--gradient-brand);
  cursor: pointer;
  flex-shrink: 0;
}

.hero-avatar img,
.avatar-fallback {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid var(--surface);
  background: var(--bg-elevated);
}

.avatar-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text);
  font-weight: 800;
  font-size: 2.4rem;
}

.avatar-edit {
  position: absolute;
  right: 4px;
  bottom: 4px;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--text);
  color: var(--bg);
  border: 3px solid var(--surface);
  transition: transform 0.15s ease, background-color 0.15s ease;
}

.hero-avatar:hover .avatar-edit {
  transform: scale(1.08);
  background: var(--accent);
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

.hero-info h1 {
  font-size: 1.6rem;
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.hero-email {
  color: var(--text-dim);
  font-size: 0.9rem;
  margin-top: 0.2rem;
  overflow-wrap: anywhere;
}

.hero-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-top: 0.7rem;
}

.meta-chip {
  padding: 0.2rem 0.65rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid var(--border);
  color: var(--text-dim);
  font-size: 0.75rem;
  font-weight: 600;
}

.meta-chip:first-letter {
  text-transform: uppercase;
}

.hero-stats {
  list-style: none;
  display: flex;
  gap: 0.6rem;
}

.hero-stats li {
  min-width: 84px;
  padding: 0.6rem 0.9rem;
  border-radius: var(--radius-md);
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  align-items: center;
}

.hero-stats strong {
  font-size: 1.3rem;
  line-height: 1.2;
}

.hero-stats span {
  font-size: 0.72rem;
  color: var(--text-faint);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 700;
}

/* ---------- Pestañas ---------- */
.tabs {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 0.3rem;
  padding: 0.3rem;
  margin-bottom: 1.8rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 999px;
  max-width: 100%;
}

.tabs button {
  background: none;
  border: none;
  color: var(--text-dim);
  padding: 0.5rem 1.1rem;
  border-radius: 999px;
  font-weight: 700;
  font-size: 0.88rem;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.tabs button:hover {
  color: var(--text);
}

.tabs button.active {
  background: var(--text);
  color: var(--bg);
}

/* ---------- Tarjetas del perfil ---------- */
.panel {
  padding-bottom: 1rem;
}

.favorites-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 1.1rem;
}

.profile-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.2rem;
  align-items: start;
}

.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 1.5rem;
}

.card-head {
  margin-bottom: 1.2rem;
}

.card-head h2 {
  font-size: 1.05rem;
}

.card-head p {
  color: var(--text-faint);
  font-size: 0.82rem;
  margin-top: 0.2rem;
}

.card-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.8rem;
  margin-top: 0.4rem;
}

.session-card {
  grid-column: 1 / -1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.session-card .card-head {
  margin-bottom: 0;
}

.btn-danger:hover {
  background: rgba(239, 68, 68, 0.1);
}

.pending-avatar {
  color: var(--accent);
  font-size: 0.82rem;
  margin-bottom: 0.8rem;
}

.social-hint {
  color: var(--text-dim);
  font-size: 0.88rem;
  line-height: 1.6;
}

.social-hint a {
  color: var(--accent);
  font-weight: 700;
}

.password-error {
  color: var(--danger);
  font-size: 0.85rem;
}

.saved-msg {
  color: var(--success);
  font-size: 0.85rem;
}

/* ---------- Historial ---------- */
.history-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  max-width: 860px;
}

.history-item {
  width: 100%;
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
  transition: border-color 0.15s;
  display: grid;
  grid-template-columns: 160px 1fr;
  gap: 1rem;
  align-items: center;
  padding: 0.7rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
}

.thumb img {
  width: 100%;
  aspect-ratio: 16 / 9;
  object-fit: cover;
  border-radius: var(--radius-sm);
  display: block;
}

.history-item:hover {
  border-color: var(--brand-purple);
}

/* Dentro del botón todo son <span>: se apilan como bloques */
.history-item .thumb,
.history-item .body,
.history-item .title,
.history-item .status,
.progress-track,
.progress-fill {
  display: block;
}

.history-list .title {
  font-weight: 700;
  font-size: 0.92rem;
  margin-bottom: 0.5rem;
}

.progress-track {
  height: 4px;
  background: var(--border);
  border-radius: 999px;
}

.progress-fill {
  height: 100%;
  background: var(--accent);
  border-radius: 999px;
}

.status {
  margin-top: 0.4rem;
  font-size: 0.78rem;
  color: var(--text-faint);
}

/* ---------- Listas ---------- */
.playlists-hint {
  color: var(--text-dim);
  margin-bottom: 1.2rem;
}

.playlists-hint a {
  color: var(--accent);
  font-weight: 700;
}

.playlist-summary {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 0.8rem;
}

.playlist-chip {
  font: inherit;
  text-align: left;
  cursor: pointer;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 0.9rem 1.1rem;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  font-size: 0.85rem;
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.15s, transform 0.15s;
}

.playlist-chip:hover {
  border-color: var(--brand-purple);
  transform: translateY(-2px);
}

.playlist-chip span {
  color: var(--text-faint);
}

/* ---------- Móvil ---------- */
@media (max-width: 860px) {
  .hero-body {
    grid-template-columns: auto 1fr;
  }

  .hero-stats {
    grid-column: 1 / -1;
  }

  .hero-stats li {
    flex: 1;
    min-width: 0;
  }

  .profile-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .hero-cover {
    height: 90px;
  }

  .hero-body {
    grid-template-columns: 1fr;
    justify-items: center;
    text-align: center;
    padding: 0 1rem 1.3rem;
  }

  .hero-avatar {
    width: 96px;
    height: 96px;
  }

  .hero-meta {
    justify-content: center;
  }

  .hero-stats {
    width: 100%;
  }

  .tabs {
    display: flex;
    border-radius: var(--radius-md);
  }

  .tabs button {
    flex: 1;
    padding: 0.5rem 0.6rem;
    border-radius: var(--radius-sm);
  }

  .card {
    padding: 1.2rem;
  }

  .history-item {
    grid-template-columns: 110px 1fr;
  }
}
</style>
