# 🎒 Mochila

Plataforma de streaming de contenido multimedia (videos con calidad adaptativa HLS, colecciones, géneros, radio 24/7) compuesta por:

| Carpeta     | Descripción                                                              |
|-------------|--------------------------------------------------------------------------|
| `backend/`  | API REST en **Laravel 12 / PHP 8.2** (Sanctum, colas, tareas programadas) |
| `frontend/` | Sitio público en **Vue 3 + Vite** (Pinia, Element Plus, Axios, Capacitor) |
| `admin/`    | Panel de administración en **Vue 3 + Vite**                              |
| `radio/`    | Biblioteca y control de la radio (Icecast2 + ices2)                      |
| `docker/`   | Configuración de nginx, PHP-FPM, MySQL y radio                           |

> ⚠️ Proyecto en desarrollo. Esta guía describe el entorno **local con Docker**.

---

## 📋 Requisitos

- **Docker** 24+ y **Docker Compose** (el `Makefile` usa el comando `docker-compose`)
- **make**
- **Git**
- Puertos libres en el host: `5173`, `5174`, `9502`, `9000`, `3307`, `6379`, `8000`, `8025`, `1025`, `443`

---

## 🐳 Servicios Docker

| Servicio    | Contenedor          | Puerto host | Función                                                    |
|-------------|---------------------|-------------|------------------------------------------------------------|
| `php`       | `mochila_php`       | 9000        | PHP-FPM con Laravel (incluye ffmpeg y Composer)            |
| `nginx`     | `mochila_nginx`     | 9502, 443   | Servidor web de la API                                     |
| `queue`     | `mochila_queue`     | —           | Worker de colas (conversión de videos a HLS, correos…)     |
| `scheduler` | `mochila_scheduler` | —           | Tareas programadas (`disk:check` cada hora)                |
| `mysql`     | `mochila_mysql`     | 3307        | Base de datos MySQL 8.0                                    |
| `redis`     | `mochila_redis`     | 6379        | Redis 7                                                    |
| `frontend`  | `mochila_frontend`  | 5173        | Sitio público (Vite con recarga en caliente)               |
| `admin`     | `mochila_admin`     | 5174        | Panel de administración (Vite con recarga en caliente)     |
| `icecast`   | `mochila_icecast`   | 8000        | Servidor de streaming de la radio                          |
| `ices`      | `mochila_ices`      | —           | Emisor de las pistas de la radio hacia Icecast             |
| `mailpit`   | `mochila_mailpit`   | 8025, 1025  | Captura los correos en desarrollo (solo `override`)        |

`docker-compose.override.yml` se aplica automáticamente en desarrollo: activa `APP_DEBUG`, desactiva la caché de opcache y agrega Mailpit.

---

## 🚀 Instalación

### 1. Clonar el repositorio

```bash
git clone <url-del-repositorio> mochila
cd mochila
```

### 2. Configurar las variables de entorno

```bash
# Backend (Laravel)
cp backend/.env.example backend/.env

# Frontend y panel (opcional, ya traen valores por defecto)
cp frontend/.env.example frontend/.env
```

No hace falta cambiar `DB_HOST`, `DB_*` ni `REDIS_HOST` en `backend/.env`: `docker-compose.yml` ya los inyecta en los contenedores (`mysql`, `redis`, usuario `mochila_user`).

Para ver los correos en Mailpit, ajusta en `backend/.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

Variables opcionales (en un archivo `.env` en la raíz del proyecto, leídas por `docker-compose`):

```dotenv
DB_DATABASE=mochila
DB_USERNAME=mochila_user
DB_PASSWORD=mochila_password
DB_ROOT_PASSWORD=root_password
ICECAST_SOURCE_PASSWORD=hackme
ICECAST_ADMIN_PASSWORD=hackme
RADIO_NAME="Radio Mochila"
```

### 3. Construir e iniciar los contenedores

```bash
make build      # construye las imágenes
make up         # inicia todos los contenedores
```

La primera vez, los contenedores `frontend` y `admin` ejecutan `npm install` automáticamente; puede tardar unos minutos (sigue el progreso con `make logs-follow`).

### 4. Preparar Laravel

```bash
make composer CMD='install'            # dependencias PHP
make artisan CMD='key:generate'        # clave de la aplicación
make migrate                           # crea las tablas
make seed                              # roles, usuarios, géneros y colecciones de prueba
make artisan CMD='storage:link'        # enlace público para videos e imágenes subidas
```

> 💡 Atajo para la primera instalación: `make dev-setup` (equivale a `build` + `up` + `migrate`). Después ejecuta igualmente `composer install`, `key:generate`, `seed` y `storage:link`.

### 5. Verificar

```bash
make ps              # estado de los contenedores
make health-check    # comprueba PHP, MySQL, Redis, frontend y nginx
```

---

## 🌐 Accesos

| Recurso                 | URL                                |
|-------------------------|------------------------------------|
| Sitio público           | http://localhost:5173              |
| Panel de administración | http://localhost:5174              |
| API (Laravel)           | http://localhost:9502/api          |
| Radio en vivo           | http://localhost:8000/radio.ogg    |
| Mailpit (correos)       | http://localhost:8025              |
| MySQL                   | `localhost:3307`                   |
| Redis                   | `localhost:6379`                   |

El frontend y el panel reenvían `/api` a nginx y `/icecast` a Icecast mediante el proxy de Vite, por lo que no hay problemas de CORS en desarrollo.

### Usuarios de prueba (creados por `make seed`)

| Rol        | Correo                  | Contraseña |
|------------|-------------------------|------------|
| Admin      | `admin@example.com`     | `pass123`  |
| Moderador  | `moderator@example.com` | `pass123`  |
| Cliente    | `user@example.com`      | `pass123`  |

---

## 🛠️ Comandos de uso diario

Ejecuta `make help` para ver la lista completa.

### Contenedores

| Comando             | Descripción                                   |
|---------------------|-----------------------------------------------|
| `make up`           | Inicia todos los contenedores                 |
| `make down`         | Detiene los contenedores                      |
| `make restart`      | Reinicia los contenedores                     |
| `make ps`           | Muestra el estado de los contenedores         |
| `make logs`         | Muestra los logs                              |
| `make logs-follow`  | Sigue los logs en vivo                        |
| `make fresh`        | `down` + `up` + `migrate`                     |
| `make clean`        | ⚠️ Elimina contenedores **y volúmenes** (borra la base de datos) |

Logs de un servicio concreto: `docker-compose logs -f queue` (o `php`, `nginx`, `frontend`…).

### Backend (Laravel)

| Comando                              | Descripción                              |
|--------------------------------------|------------------------------------------|
| `make shell-php`                     | Abre una shell en el contenedor PHP      |
| `make artisan CMD='<comando>'`       | Ejecuta un comando artisan               |
| `make composer CMD='<comando>'`      | Ejecuta Composer                         |
| `make tinker`                        | Abre Laravel Tinker                      |
| `make test`                          | Ejecuta las pruebas (PHPUnit)            |

Ejemplos:

```bash
make artisan CMD='route:list'
make artisan CMD='optimize:clear'
make composer CMD='require vendor/paquete'
docker-compose exec php ./vendor/bin/pint     # formatear el código PHP
```

### Base de datos

| Comando             | Descripción                                        |
|---------------------|----------------------------------------------------|
| `make migrate`      | Ejecuta las migraciones pendientes                 |
| `make seed`         | Ejecuta los seeders                                |
| `make db-reset`     | ⚠️ Revierte todas las migraciones, migra y siembra de nuevo |
| `make shell-mysql`  | Abre la consola de MySQL                           |

### Frontend y panel (Vue)

| Comando                           | Descripción                                    |
|-----------------------------------|------------------------------------------------|
| `make shell-frontend`             | Abre una shell en el contenedor del frontend   |
| `make npm CMD='<comando>'`        | Ejecuta npm en el frontend                     |
| `make frontend-build`             | Compila el frontend para producción (`dist/`)  |
| `make frontend-preview`           | Previsualiza la compilación                    |
| `docker-compose exec admin npm <comando>` | Ejecuta npm en el panel de administración |

Lint del frontend: `make npm CMD='run lint'`.

> Si agregas un paquete npm, reinicia el contenedor (`docker-compose restart frontend`) para que Vite lo detecte.

### Videos (conversión a HLS)

Los videos subidos se convierten a HLS multi-calidad en segundo plano por el servicio `queue`. Para reprocesarlos manualmente:

```bash
make artisan CMD='media:transcode-hls --all'        # todos los videos sin HLS completado
make artisan CMD='media:transcode-hls --id=5'       # un video concreto
make artisan CMD='media:transcode-hls --id=5 --force'  # reconvertir aunque ya tenga HLS
docker-compose logs -f queue                         # seguir el progreso
```

Si cambias código usado por los jobs, reinicia el worker: `docker-compose restart queue`.

### Radio (Icecast2 + ices2)

| Comando              | Descripción                                                |
|----------------------|------------------------------------------------------------|
| `make radio-import`  | Importa los audios de `radio/import/` a la biblioteca      |
| `make radio-sync`    | Regenera la playlist y el estado que lee ices2             |
| `make radio-logs`    | Sigue los logs de Icecast e ices                           |

```bash
cp ~/Música/*.mp3 radio/import/
make radio-import
```

La radio se administra desde el panel (sección **Radio**). Más detalles en [`RADIO.md`](RADIO.md).

### Tareas programadas

El servicio `scheduler` ejecuta `php artisan schedule:work`. Actualmente corre `disk:check` cada hora, que avisa por correo cuando el disco alcanza `LIMIT_DISK` (por defecto 90 %, configurable en `backend/.env`).

```bash
make artisan CMD='disk:check'          # ejecutarlo manualmente
make artisan CMD='schedule:list'       # ver las tareas programadas
```

---

## 📱 App móvil (Android)

El frontend se empaqueta como app Android con Capacitor (fuera de Docker, en el host):

```bash
cd frontend
npm install
npm run build:mobile    # compila con .env.mobile y sincroniza con Android
npm run android         # abre el proyecto en Android Studio
```

---

## 🧯 Solución de problemas

- **Puerto ocupado**: cambia el puerto del lado del host en `docker-compose.yml` (por ejemplo `"9503:80"`).
- **Errores de permisos en `storage/`**:
  ```bash
  docker-compose exec php chown -R www-data:www-data storage bootstrap/cache
  docker-compose exec php chmod -R 775 storage bootstrap/cache
  ```
- **Los cambios de configuración no se aplican**: `make artisan CMD='optimize:clear'`.
- **`npm` se queda colgado / `ETIMEDOUT` / "Exit handler never called!"** (VPN sin IPv6): fuerza IPv4 con
  `NODE_OPTIONS="--dns-result-order=ipv4first --no-network-family-autoselection" npm install`.
- **Los videos no se convierten**: revisa `docker-compose logs -f queue` y que el contenedor `queue` esté en ejecución.
- **Empezar de cero**: `make clean && make dev-setup` (⚠️ borra la base de datos).

---

## 📚 Documentación adicional

- [`START_HERE.md`](START_HERE.md) / [`INICIO_RAPIDO.md`](INICIO_RAPIDO.md) — guías de inicio
- [`DOCKER_SETUP.md`](DOCKER_SETUP.md) — detalles de Docker y redes
- [`FRONTEND_SETUP.md`](FRONTEND_SETUP.md) — configuración del frontend
- [`RADIO.md`](RADIO.md) — radio Icecast2 + ices2
- [`backend/API_ENDPOINTS.md`](backend/API_ENDPOINTS.md) — endpoints de la API
- [`backend/GUIA_DE_USO.md`](backend/GUIA_DE_USO.md) — guía de uso del backend
- [`backend/PERMISOS.md`](backend/PERMISOS.md) — roles y permisos
