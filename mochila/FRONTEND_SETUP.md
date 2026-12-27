# Frontend Setup - Mochila

Documentación completa del frontend Vue.js + Vite integrado con Docker.

## 📁 Estructura del Frontend

```
frontend/
├── src/
│   ├── components/          # Componentes reutilizables
│   ├── views/               # Páginas principales
│   │   ├── Home.vue         # Home page
│   │   ├── About.vue        # Acerca de
│   │   └── ApiTest.vue      # Prueba de API
│   ├── router/
│   │   └── index.js         # Configuración de Vue Router
│   ├── stores/
│   │   └── app.js           # Pinia store
│   ├── App.vue              # Componente raíz
│   ├── main.js              # Entry point
│   └── style.css            # Estilos globales
├── public/                  # Archivos estáticos
├── dist/                    # Build de producción (generado)
├── package.json             # Dependencias
├── vite.config.js           # Configuración Vite
├── tsconfig.json            # Configuración TypeScript
├── .eslintrc.cjs            # Configuración ESLint
└── README.md                # Documentación del frontend
```

## 🚀 Desarrollo con Docker

### Iniciar Frontend en Desarrollo

```bash
# Opción 1: Con Makefile
make up

# El frontend estará disponible en:
# - Desarrollo (con HMR): http://localhost:5173
# - A través de Nginx: http://localhost

# Opción 2: Con Docker Compose
docker-compose up -d frontend

# Ver logs
docker-compose logs -f frontend
```

### Cambiar Código

El código se sincroniza automáticamente del contenedor gracias a los volúmenes:

```bash
# Editar cualquier archivo en ./frontend/src/
# Los cambios se reflejan automáticamente en http://localhost:5173
```

### Instalar Nuevas Dependencias

```bash
# Dentro del contenedor
docker-compose exec frontend npm install package-name

# O reconstruir
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

## 🔌 Conexión con Backend API

### Configuración Proxy

En `vite.config.js`, las peticiones a `/api/*` se redirigen al backend:

```js
server: {
  proxy: {
    '/api': {
      target: 'http://nginx:80',
      changeOrigin: true,
      rewrite: (path) => path.replace(/^\/api/, ''),
    },
  },
}
```

### Usar Axios para API calls

```js
import axios from 'axios'

// En desarrollo y producción
axios.get('/api/users').then(response => {
  console.log(response.data)
})

// Con autenticación
axios.defaults.headers.common['Authorization'] = 'Bearer ' + token
axios.post('/api/login', credentials)
```

## 📦 Comandos Disponibles

### NPM Scripts

```bash
# Desarrollo (con HMR en vivo)
make npm CMD='run dev'
docker-compose exec frontend npm run dev

# Build para producción
make npm CMD='run build'
docker-compose exec frontend npm run build

# Preview del build de producción
make npm CMD='run preview'
docker-compose exec frontend npm run preview

# Linter
make npm CMD='run lint'
docker-compose exec frontend npm run lint

# Instalar dependencias
make npm CMD='install'
docker-compose exec frontend npm install

# Agregar dependencia
make npm CMD='install vue-query'
docker-compose exec frontend npm install vue-query
```

### Make Commands

```bash
make up              # Iniciar todos los servicios (incluyendo frontend)
make down            # Detener todos
make logs-follow     # Ver logs en tiempo real
make shell-php       # Shell PHP
```

## 🎯 Rutas Frontend

| Ruta | Componente | Descripción |
|------|-----------|-------------|
| `/` | Home.vue | Página de inicio |
| `/about` | About.vue | Acerca del proyecto |
| `/api-test` | ApiTest.vue | Prueba de conexión con backend |

## 🔗 Enlaces de Acceso

### Desarrollo

- **Frontend**: http://localhost:5173 (con Hot Module Replacement)
- **Backend API**: http://localhost/api
- **Backend Health**: http://localhost/health

### Producción

- **Frontend + Backend**: http://localhost (ambos servidos por Nginx)
- **API**: http://localhost/api
- **Health Check**: http://localhost/health

## 📝 Crear Nuevas Páginas

### 1. Crear componente en `src/views/`

```vue
<template>
  <div class="my-page">
    <h1>Mi Página</h1>
    <p>Contenido aquí</p>
  </div>
</template>

<script setup>
// Lógica aquí
</script>

<style scoped>
.my-page {
  padding: 2rem;
}
</style>
```

### 2. Registrar ruta en `src/router/index.js`

```js
import MyPage from '../views/MyPage.vue'

const routes = [
  // ... otras rutas
  {
    path: '/my-page',
    name: 'MyPage',
    component: MyPage,
  },
]
```

### 3. Agregar link en navegación

En `src/App.vue`:

```html
<li><router-link to="/my-page">My Page</router-link></li>
```

## 🗂️ Crear Componentes Reutilizables

```vue
<!-- src/components/Button.vue -->
<template>
  <button class="btn" :class="variant">
    <slot />
  </button>
</template>

<script setup>
defineProps({
  variant: {
    type: String,
    default: 'primary',
  },
})
</script>

<style scoped>
.btn {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 600;
}

.btn.primary {
  background: #646cff;
  color: white;
}

.btn.secondary {
  background: transparent;
  border: 1px solid #646cff;
  color: #646cff;
}
</style>
```

Usar en otros componentes:

```vue
<template>
  <Button variant="primary">Click me</Button>
  <Button variant="secondary">Secondary</Button>
</template>

<script setup>
import Button from '@/components/Button.vue'
</script>
```

## 📦 Gestionar Estado con Pinia

### Crear Store

```js
// src/stores/user.js
import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useUserStore = defineStore('user', () => {
  const user = ref(null)
  const isLoggedIn = computed(() => user.value !== null)

  const setUser = (userData) => {
    user.value = userData
  }

  const logout = () => {
    user.value = null
  }

  return { user, isLoggedIn, setUser, logout }
})
```

### Usar Store

```vue
<template>
  <div>
    <p v-if="userStore.isLoggedIn">
      Logged in as: {{ userStore.user.name }}
    </p>
    <button @click="logout">Logout</button>
  </div>
</template>

<script setup>
import { useUserStore } from '@/stores/user'

const userStore = useUserStore()

const logout = () => {
  userStore.logout()
}
</script>
```

## 🔐 Autenticación

Ejemplo de login con JWT:

```vue
<template>
  <form @submit.prevent="login">
    <input v-model="email" type="email" placeholder="Email" />
    <input v-model="password" type="password" placeholder="Password" />
    <button type="submit">Login</button>
  </form>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { useUserStore } from '@/stores/user'

const email = ref('')
const password = ref('')
const userStore = useUserStore()

const login = async () => {
  try {
    const response = await axios.post('/api/login', {
      email: email.value,
      password: password.value,
    })
    
    // Guardar token
    const token = response.data.token
    localStorage.setItem('token', token)
    axios.defaults.headers.common['Authorization'] = 'Bearer ' + token
    
    // Guardar usuario
    userStore.setUser(response.data.user)
  } catch (error) {
    console.error('Login failed:', error)
  }
}
</script>
```

## 🧪 Testing (Próximo)

Por ahora el proyecto incluye configuración de TypeScript. Para testing:

```bash
# Instalar Vitest
npm install -D vitest @vue/test-utils happy-dom

# Configurar en vite.config.js
# Crear tests en src/**/*.spec.js
```

## 🚀 Build para Producción

### Con Docker

```bash
# Build de la imagen de producción
docker build -f frontend.Dockerfile -t mochila-frontend:latest .

# Ejecutar
docker run -p 80:80 mochila-frontend:latest
```

### Sin Docker

```bash
cd frontend
npm install
npm run build
# La carpeta dist/ está lista para servir
```

## ⚠️ Troubleshooting

### Puerto 5173 ya está en uso

```bash
# Cambiar puerto en vite.config.js
server: {
  port: 3000,
}

# O reconstruir sin cache
docker-compose down
docker-compose build --no-cache frontend
docker-compose up -d frontend
```

### HMR no funciona

Asegúrate de que en `vite.config.js`:

```js
hmr: {
  host: 'localhost',
  port: 5173,
}
```

### Node modules corruptos

```bash
docker-compose exec frontend rm -rf node_modules package-lock.json
docker-compose exec frontend npm install
```

### Errores de conexión a API

1. Verifica que el backend esté corriendo:
   ```bash
   curl http://localhost/health
   ```

2. Revisa los logs de Nginx:
   ```bash
   docker-compose logs nginx
   ```

3. Comprueba la configuración del proxy en `vite.config.js`

## 📚 Recursos Útiles

- [Vue.js Docs](https://vuejs.org/)
- [Vite Docs](https://vitejs.dev/)
- [Vue Router](https://router.vuejs.org/)
- [Pinia](https://pinia.vuejs.org/)
- [Axios](https://axios-http.com/)
- [Composition API](https://vuejs.org/guide/extras/composition-api-faq.html)

## 🎁 Próximos Pasos

- [ ] Agregar tests unitarios con Vitest
- [ ] Agregar E2E tests con Cypress/Playwright
- [ ] Configurar CI/CD con GitHub Actions
- [ ] Agregar i18n para multiidioma
- [ ] Agregar PWA capabilities