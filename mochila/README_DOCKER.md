# 🐳 Configuración Docker - Mochila

## ✅ Se ha creado la siguiente estructura

```
mochila/
├── docker/
│   ├── nginx/conf.d/
│   │   └── default.conf          # Configuración Nginx (Laravel rewrite rules)
│   ├── php/
│   │   ├── php.ini               # Configuración PHP (memory_limit, etc.)
│   │   ├── php-fpm.conf          # Configuración PHP-FPM (workers, timeouts)
│   │   └── supervisord.conf      # Supervisor (queue workers, php-fpm)
│   └── mysql/
│       └── my.cnf                # Configuración MySQL (InnoDB, charset utf8mb4)
├── docker-compose.yml             # Orquestación de servicios (PHP, MySQL, Nginx, Redis)
├── docker-compose.override.yml    # Configuración development (hot reload)
├── Dockerfile                      # Imagen Docker para PHP 8.2-FPM
├── .dockerignore                   # Archivos a ignorar en build
├── .env.docker                     # Variables de entorno para Docker
├── docker-entrypoint.sh            # Script de inicialización
├── Makefile                        # Comandos útiles (make build, make up, etc.)
├── DOCKER_SETUP.md                 # Guía completa de setup
└── DOCKER_QUICK_START.md           # Quick start (30 segundos)
```

## 🚀 Iniciar el proyecto

### Opción A: Con Makefile (Recomendado)

```bash
make build          # Construir imágenes
make up             # Iniciar contenedores
make migrate        # Ejecutar migraciones
```

Luego visita: **http://localhost**

### Opción B: Con Docker Compose directamente

```bash
docker-compose build
docker-compose up -d
docker-compose exec php php artisan migrate
```

## 📦 Servicios incluidos

| Servicio | Puerto | Usuario/Pass | Notas |
|----------|--------|--------------|-------|
| **Frontend (Node.js)** | 5173 | - | Vue.js + Vite (desarrollo) |
| **Nginx** | 80 | - | HTTP server + proxy reverso |
| **PHP-FPM** | 9000 | - | Motor Laravel |
| **MySQL** | 3306 | mochila_user / mochila_password | Base de datos InnoDB |
| **Redis** | 6379 | - | Cache y sesiones |

## 🎯 Comandos más útiles

```bash
# Gestión de contenedores
make up              # Iniciar todos (Backend + Frontend)
make down            # Detener todos
make restart         # Reiniciar
make ps              # Ver estado
make logs-follow     # Ver logs en tiempo real

# Backend (Laravel/PHP)
make artisan CMD='migrate'
make artisan CMD='db:seed'
make artisan CMD='tinker'
make composer CMD='require package/name'

# Frontend (Vue.js)
make npm CMD='install'
make npm CMD='install package-name'
make npm CMD='run build'
make npm CMD='run dev'
make shell-frontend  # Terminal en contenedor frontend

# Base de datos
make migrate         # Ejecutar migraciones
make seed            # Ejecutar seeders
make db-reset        # Reset completo

# Terminales
make shell-php       # Terminal PHP
make shell-mysql     # MySQL shell
make shell-frontend  # Terminal Node.js

# Comodidad
make dev-setup       # Setup completo (build + up + migrate + instrucciones)
```

## 🔧 Variables de Entorno (Docker)

En `/var/www/html/mochila/.env.docker`:

```env
DB_HOST=mysql
DB_USERNAME=mochila_user
DB_PASSWORD=mochila_password
REDIS_HOST=redis
```

Estas se copian automáticamente a `backend/.env`

## ⚠️ Solucionar problemas

**Puerto 80 en uso:**
```bash
# Editar docker-compose.yml:
# ports:
#   - "8080:80"  # Cambiar a otro puerto
```

**MySQL no conecta:**
```bash
docker-compose logs mysql
docker-compose down -v
docker-compose up -d
```

**Reconstruir todo desde cero:**
```bash
make clean           # Elimina contenedores y volúmenes
docker-compose build --no-cache
make up
make migrate
```

## 📖 Documentación

- **DOCKER_SETUP.md** - Guía completa con todas las opciones
- **DOCKER_QUICK_START.md** - Iniciar en 30 segundos
- **Makefile** - Todos los comandos disponibles

## ✨ Características

✅ Vue.js 3 + Vite con HMR (Hot Module Reload)  
✅ PHP 8.2 con todas las extensiones necesarias (Redis, GD, PDO MySQL, etc.)  
✅ MySQL 8.0 optimizado con InnoDB y utf8mb4  
✅ Nginx Alpine optimizado para Laravel + SPA  
✅ Redis para cache y sesiones  
✅ Node.js 20 Alpine para frontend  
✅ Supervisor para queue workers  
✅ Proxy API integrado (frontend → backend)  
✅ Health checks en todos los servicios  
✅ Logs centralizados  
✅ Permisos automáticos  

## 🌐 Acceso a los Servicios

### Desarrollo

- **Frontend (con HMR)**: http://localhost:5173
- **Backend API**: http://localhost/api
- **Backend Health**: http://localhost/health

### Producción

- **Frontend + Backend**: http://localhost (ambos servidos por Nginx)
- **API**: http://localhost/api

## 📚 Documentación Adicional

- **FRONTEND_SETUP.md** - Guía completa del frontend Vue.js
- **frontend/README.md** - Documentación específica del proyecto Vue
- **DOCKER_SETUP.md** - Guía detallada de Docker
- **DOCKER_QUICK_START.md** - Iniciar en 30 segundos

## 🎁 Próximos pasos

1. **HTTPS**: Configurar Let's Encrypt para producción
2. **CI/CD**: GitHub Actions o GitLab CI
3. **Tests**: Tests unitarios y E2E (backend + frontend)
4. **Backups**: Estrategia de backups de BD

## 🔗 Enlaces útiles

- [Vue.js Docs](https://vuejs.org/)
- [Laravel Docs](https://laravel.com/docs)
- [Vite Docs](https://vitejs.dev/)
- [Docker Docs](https://docs.docker.com/)

¿Necesitas ayuda con algo específico?
