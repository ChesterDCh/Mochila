<template>
  <footer class="app-footer">
    <div class="container footer-grid">
      <div class="footer-brand">
        <div class="brand-plate footer-logo">
          <img :src="logo" alt="mochila …para la familia" />
        </div>
        <p>Películas, series, música, radio y mucho más, en un solo lugar… para toda la familia.</p>
        <div class="footer-badges">
          <span class="footer-pill"><GlyphIcon name="radio" :size="14" /> Emisora 24 h</span>
          <span class="footer-pill"><GlyphIcon name="offline" :size="14" /> Descargas offline</span>
        </div>
      </div>

      <div class="footer-col">
        <h4>Explorar</h4>
        <a
          v-for="link in exploreLinks"
          :key="link.label"
          :href="link.href"
          class="footer-external"
          target="_blank"
          rel="noopener noreferrer"
        >
          {{ link.label }}
          <span class="ext-mark" aria-hidden="true">↗</span>
        </a>
      </div>

      <div class="footer-col">
        <h4>Cuenta</h4>
        <router-link to="/mi-cuenta">Mi cuenta</router-link>
        <router-link to="/mis-playlists">Mis listas</router-link>
        <router-link v-if="auth.isAuthenticated" to="/mi-cesta">Mi cesta</router-link>
        <router-link to="/radio">Emisora</router-link>
        <router-link to="/colecciones">Colecciones</router-link>
        <a v-if="auth.isAuthenticated" href="#" @click.prevent="logout">Cerrar sesión</a>
        <router-link v-else to="/login">Iniciar sesión</router-link>
      </div>
    </div>

    <div class="container footer-bottom">
      <span>&copy; {{ year }} Mochila. Todos los derechos reservados.</span>
      <span class="footer-tag">mochila <em>…para la familia</em></span>
    </div>
  </footer>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import logo from '@/assets/icons/mochila-logo.png'

const router = useRouter()
const auth = useAuthStore()
const year = new Date().getFullYear()

// Sitios hermanos de Joven Club (enlaces externos, abren en una pestaña nueva)
const exploreLinks = [
  { label: 'Foro Jovenclub', href: 'https://foro.jovenclub.cu/' },
  { label: 'Estanquillo', href: 'https://estanquillo.cubava.cu/' },
  { label: 'Ecured', href: 'https://www.ecured.cu/' },
  { label: 'Ludox', href: 'https://ludox.cubava.cu/' },
]

function logout() {
  auth.logout().catch(() => {})
  router.push({ name: 'Home' })
}
</script>

<style scoped>
.app-footer {
  position: relative;
  border-top: 1px solid var(--border);
  margin-top: 3rem;
  padding-top: 2.5rem;
  background: var(--bg-elevated);
}

.app-footer::before {
  content: '';
  position: absolute;
  top: -1px;
  left: 0;
  right: 0;
  height: 2px;
  background: var(--gradient-brand);
  opacity: 0.7;
}

.footer-grid {
  display: grid;
  grid-template-columns: 1.6fr 1fr 1fr;
  gap: 2rem;
  padding-bottom: 2rem;
}

.footer-logo {
  margin-bottom: 0.9rem;
}

.footer-logo img {
  height: 26px;
}

.footer-brand p {
  color: var(--text-dim);
  font-size: 0.9rem;
  max-width: 38ch;
}

.footer-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 1rem;
}

.footer-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.32rem 0.7rem;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text-dim);
  font-size: 0.76rem;
  font-weight: 600;
}

.footer-pill svg {
  color: var(--accent);
}

.footer-col {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}

.footer-col h4 {
  font-size: 0.78rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--text-faint);
  margin-bottom: 0.2rem;
}

.footer-col a {
  color: var(--text-dim);
  font-size: 0.9rem;
  width: fit-content;
  transition: color 0.15s ease;
}

.footer-col a:hover {
  color: var(--accent);
}

.footer-external {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
}

.ext-mark {
  font-size: 0.78em;
  color: var(--text-faint);
  transition: color 0.15s ease, transform 0.15s ease;
}

.footer-external:hover .ext-mark {
  color: var(--accent);
  transform: translate(1px, -1px);
}

.footer-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  border-top: 1px solid var(--border);
  padding: 1.2rem var(--container-pad);
  font-size: 0.8rem;
  color: var(--text-faint);
}

.footer-tag em {
  font-style: italic;
  font-weight: 700;
  background: var(--gradient-brand);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

@media (max-width: 860px) {
  .footer-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .footer-brand {
    grid-column: 1 / -1;
  }
}
</style>
