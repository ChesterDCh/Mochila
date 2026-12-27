# 🚀 Proyecto Mochila - Guía Completa

Tu proyecto full-stack con **Laravel 12** + **Vue.js 3** completamente dockerizado.

## 📊 Estructura del Proyecto

```
mochila/
├── backend/                     # 🔧 Backend Laravel
│   ├── app/                     # Código Laravel
│   ├── routes/
│   ├── database/
│   ├── tests/
│   ├── composer.json
│   └── ...
│
├── frontend/                    # 🎨 Frontend Vue.js
│   ├── src/
│   │   ├── components/          # Componentes Vue
│   │   ├── views/               # Páginas (Home, About, ApiTest)
│   │   ├── router/              # Vue Router
│   │   ├── stores/              # Pinia store
│   │   ├── App.vue              # Componente raíz
│   │   ├── main.js              # Entry point
│   │   └── style.css
│   ├── package.json
│   ├── vite.config.js
│   ├── index.html
│   └── README.md
│
├── docker/                      # 🐳 Configuración Docker
│   ├── nginx/
│   │   ├── conf.d/
│   │   │   └── default.conf     # Configuración Nginx Backend
│   │   └── frontend.conf        # Configuración Nginx Frontend
│   ├── php/
│   │   ├── php.ini
│   │   ├── php-fpm.conf
│   │   └── supervisord.conf
│   └── mysql/
│       └── my.cnf
│
├── docker-compose.yml           # Orquestación de servicios
├── docker-compose.override.yml  # Configuración desarrollo
├── Dockerfile                   # Imagen PHP 8.2
├── frontend.Dockerfile          # Imagen frontend (producción)
├── .dockerignore
├── .env.docker                  # Variables de entorno
├── Makefile                     # Comandos útiles
│
├── README_DOCKER.md             # Guía Docker
├── DOCKER_SETUP.md              # Setup detallado
├── DOCKER_QUICK_START.md        # Quick start 30s
├── FRONTEND_SETUP.md            # Guía Frontend
└── PROYECTO_COMPLETO.md         # Este archivo
```

## 🚀 Inicio Rápido

### Opción 1: Con Makefile (Recomendado)

```bash
cd /var/www/html/mochila

# Setup completo
make dev-setup

# O paso a paso:
make build          # Construir imágenes
make up             # Iniciar todos los servicios
make migrate        # Ejecutar migraciones
```

### Opción 2: Con Docker Compose

```bash
docker-compose build
docker-compose up -d
docker-compose exec php php artisan migrate
```

## 🌐 Acceso a Servicios

### Desarrollo

| Servicio | URL | Descripción |
|----------|-----|-------------|
| **Frontend** | http://localhost:5173 | Vue.js con HMR |
| **Backend API** | http://localhost/api | Laravel API |
| **Backend Health** | http://localhost/health | Health check |
| **MySQL** | localhost:3306 | Base de datos |
| **Redis** | localhost:6379 | Cache |

### Credenciales

- **MySQL User**: `mochila_user`
- **MySQL Password**: `mochila_password`
- **MySQL Database**: `mochila`
- **MySQL Root**: `root_password`

## 🎯 Comandos Principales

### Gestión General

```bash
make build          # Construir todas las imágenes
make up             # Iniciar contenedores
make down           # Detener contenedores
make restart        # Reiniciar
make ps             # Ver estado
make logs-follow    # Ver logs en tiempo real
make clean          # Limpiar todo
```

### Backend (Laravel/PHP)

```bash
make shell-php                      # Terminal PHP
make artisan CMD='migrate'          # Ejecutar migraciones
make artisan CMD='db:seed'          # Seed database
make artisan CMD='make:model Post'  # Crear modelo
make artisan CMD='tinker'           # Laravel Tinker
make composer CMD='require package' # Instalar paquete
make test                           # Ejecutar tests
```

### Frontend (Vue.js)

```bash
make shell-frontend         # Terminal Node.js
make npm CMD='install'      # Instalar dependencias
make npm CMD='install pkg'  # Instalar paquete
make npm CMD='run build'    # Build producción
make npm CMD='run dev'      # Dev server
make npm CMD='run lint'     # Linter
```

### Base de Datos

```bash
make shell-mysql            # MySQL CLI
make migrate                # Migraciones
make seed                   # Seeders
make db-reset               # Reset completo
```

## 🏗️ Arquitectura

```
┌─────────────────────────────────────────────────────────────┐
│                      Cliente Browser                         │
└────────────────────────────┬────────────────────────────────┘
                             │
                ┌────────────┴────────────┐
                │                         │
        (Desarrollo HMR)         (Producción)
        http://5173              http://80
                │                         │
    ┌───────────▼──────────┐    ┌────────▼─────────────┐
    │  Frontend Container  │    │   Nginx Container    │
    │  - Node.js 20        │    │   - Frontend (dist)  │
    │  - Vue.js 3          │    │   - Proxy API → PHP  │
    │  - Vite Dev Server   │    └────────┬─────────────┘
    └───────────┬──────────┘             │
                │                 ┌──────▼──────────┐
                │                 │   Backend API    │
                │    ┌────────────┤   http://80     │
                │    │            └──────────────────┘
                │    │                    │
        ┌───────▼────▼────────────────────┼─────────┐
        │        Nginx (Proxy)            │         │
        │  - Servir Frontend              │         │
        │  - Proxy /api → PHP-FPM         │         │
        └───────────────────────────────────────────┘
                        │
        ┌───────────────┼──────────────────┐
        │               │                  │
    ┌───▼────┐    ┌─────▼──────┐    ┌─────▼──────┐
    │ PHP-FPM│    │   MySQL    │    │   Redis    │
    │        │    │            │    │            │
    └────────┘    └────────────┘    └────────────┘
```

## 📝 Estructura Típica de Desarrollo

### Crear nueva página Frontend

```bash
# 1. Crear componente en src/views/
nano frontend/src/views/Products.vue

# 2. Registrar ruta en router
nano frontend/src/router/index.js

# 3. Agregar link en App.vue
# Los cambios se reflejan automáticamente (HMR)
```

### Crear nueva API en Backend

```bash
# 1. Crear modelo y migration
make artisan CMD='make:model Post -m'

# 2. Crear controller
make artisan CMD='make:controller API/PostController'

# 3. Registrar ruta en routes/api.php
nano backend/routes/api.php

# 4. Ejecutar migrations
make migrate
```

### Llamar API desde Frontend

```vue
<script setup>
import axios from 'axios'
import { ref } from 'vue'

const posts = ref([])

const fetchPosts = async () => {
  const response = await axios.get('/api/posts')
  posts.value = response.data
}

fetchPosts()
</script>

<template>
  <div>
    <div v-for="post in posts" :key="post.id">
      {{ post.title }}
    </div>
  </div>
</template>
```

## 🔐 Seguridad

### CORS (Preflight Requests)

Laravel ya está configurado, pero puedes ajustar en:
```php
// backend/config/cors.php
'allowed_origins' => ['http://localhost:5173', 'http://localhost']
```

### Autenticación

```bash
# Generar scaffolding de autenticación
make artisan CMD='breeze:install api'

# Frontend consume auth API
# Ver FRONTEND_SETUP.md para ejemplo
```

## 📦 Dependencias Instaladas

### Backend
- Laravel 12
- PHP 8.2 con: PDO MySQL, Redis, GD, XML, etc.
- Composer

### Frontend
- Vue.js 3
- Vite
- Vue Router
- Pinia
- Axios
- TypeScript
- ESLint

### Infraestructura
- Docker & Docker Compose
- Nginx Alpine
- MySQL 8.0
- Redis 7
- Node.js 20 Alpine

## 🚢 Deployar a Producción

### Build Frontend

```bash
# Construir app Vue.js optimizada
docker build -f frontend.Dockerfile -t mochila-frontend:1.0 .

# O simplemente:
make frontend-build
```

### Build Backend

```bash
# Dockerfile ya optimizado para producción
docker build -t mochila-backend:1.0 .
```

### Usar en Producción

```bash
# docker-compose.prod.yml
version: '3.8'
services:
  backend:
    image: mochila-backend:1.0
    # ... configuración para producción

  frontend:
    image: mochila-frontend:1.0
    # ... configuración para producción
```

## 🧪 Testing

### Backend (Laravel)

```bash
# Ejecutar tests
make test

# Con filtro
make artisan CMD='test --filter=PostTest'

# Ver coverage
make artisan CMD='test --coverage'
```

### Frontend (próximamente)

```bash
# Instalar Vitest
make npm CMD='install -D vitest'

# Crear test
nano frontend/src/__tests__/Home.spec.js

# Ejecutar
make npm CMD='run test'
```

## 📚 Documentación

### Completa
- **README_DOCKER.md** - Todo sobre Docker
- **DOCKER_SETUP.md** - Setup detallado
- **FRONTEND_SETUP.md** - Guía frontend
- **frontend/README.md** - Docs Vue.js

### Rápida
- **DOCKER_QUICK_START.md** - 30 segundos

## 🔗 Recursos Útiles

### Documentación
- [Laravel Docs](https://laravel.com/docs/12)
- [Vue.js Docs](https://vuejs.org/)
- [Vite Docs](https://vitejs.dev/)
- [Docker Docs](https://docs.docker.com/)

### Cursos
- [Laravel From Scratch](https://laracasts.com/series/laravel-from-scratch)
- [Vue.js Essentials](https://vueschool.io/)

## ⚠️ Troubleshooting Común

### "Port already in use"
```bash
# Cambiar puerto en docker-compose.yml
# O:
docker ps
docker stop container_id
```

### "node_modules corrupted"
```bash
make shell-frontend
rm -rf node_modules package-lock.json
npm install
```

### "MySQL won't start"
```bash
docker-compose logs mysql
docker-compose down -v
docker-compose up -d mysql
```

### Frontend no conecta a Backend
```bash
# Verificar proxy en vite.config.js
# Verificar Nginx en docker/nginx/conf.d/
# Verificar CORS en backend/config/cors.php
curl http://localhost/health
```

## 📞 Soporte

Para problemas:

1. Revisar logs:
   ```bash
   make logs-follow
   ```

2. Verificar health:
   ```bash
   make health-check
   ```

3. Reconstruir:
   ```bash
   make clean
   make build
   make up
   make migrate
   ```

4. Consultar documentación en:
   - `README_DOCKER.md`
   - `DOCKER_SETUP.md`
   - `FRONTEND_SETUP.md`

## 🎉 ¡Listo!

Tu proyecto full-stack está completamente funcional:

✅ Frontend Vue.js con HMR en http://localhost:5173  
✅ Backend Laravel API en http://localhost  
✅ MySQL con migrations automáticas  
✅ Redis para cache  
✅ Nginx como proxy  
✅ Todo en Docker

**¡A programar! 🚀**

```bash
# Para empezar:
make up
# Tu frontend estará en http://localhost:5173
# Tu backend API estará en http://localhost
```

---

**Última actualización:** 2024
**Stack:** Vue.js 3 + Laravel 12 + Docker
**Versión:** 1.0.0