# Docker Setup para Mochila

Guía completa para ejecutar el proyecto Mochila con Docker.

## Requisitos Previos

- Docker Desktop (v4.0+) o Docker Engine
- Docker Compose (v2.0+)
- Git
- Make (opcional pero recomendado)

## Estructura de Servicios

El `docker-compose.yml` incluye:

- **PHP 8.2-FPM**: Motor de aplicación Laravel
- **MySQL 8.0**: Base de datos
- **Nginx Alpine**: Servidor web y proxy reverso
- **Redis 7**: Cache y sesiones (opcional)

## Instalación Rápida

### 1. Clonar o preparar el proyecto

```bash
cd /var/www/html/mochila
```

### 2. Crear archivo .env

Si no existe, copiar desde .env.example o usar .env.docker:

```bash
cp .env.docker /var/www/html/mochila/backend/.env
```

### 3. Construir y ejecutar contenedores

#### Opción A: Con Make (Recomendado)

```bash
make build
make up
make migrate
```

#### Opción B: Con Docker Compose directamente

```bash
docker-compose build
docker-compose up -d
docker-compose exec php php artisan migrate
```

## Comandos Útiles

### Gestión de Contenedores

```bash
# Iniciar contenedores
make up
# o
docker-compose up -d

# Detener contenedores
make down
# o
docker-compose down

# Reiniciar contenedores
make restart
# o
docker-compose restart

# Ver estado de contenedores
make ps
# o
docker-compose ps

# Ver logs
make logs-follow
# o
docker-compose logs -f
```

### Artisan y Composer

```bash
# Ejecutar artisan
make artisan CMD='migrate'
make artisan CMD='db:seed'
make artisan CMD='tinker'

# Ejecutar composer
make composer CMD='require package/name'
make composer CMD='update'

# Acceso directo a shell PHP
make shell-php
```

### NPM y Assets

```bash
# Instalar dependencias frontend
make npm CMD='install'

# Build de assets
make npm CMD='run build'

# Watch mode (desarrollo)
make npm CMD='run dev'
```

### Base de Datos

```bash
# Ejecutar migraciones
make migrate

# Ejecutar seeders
make seed

# Reset completo (drop + migrate + seed)
make db-reset

# Acceso directo a MySQL
make shell-mysql
```

### Testing

```bash
# Ejecutar tests
make test

# Con opciones
docker-compose exec php php artisan test --filter=TestClass
```

## Acceso a la Aplicación

Después de ejecutar `make up`:

- **Frontend/API**: http://localhost
- **MySQL**: localhost:3306
  - Usuario: `mochila_user`
  - Contraseña: `mochila_password`
  - Base de datos: `mochila`
- **Redis**: localhost:6379

## Configuración de Variables de Entorno

El archivo `/var/www/html/mochila/.env.docker` contiene la configuración para Docker. Puedes modificar:

```env
DB_DATABASE=mochila
DB_USERNAME=mochila_user
DB_PASSWORD=mochila_password
DB_ROOT_PASSWORD=root_password
REDIS_HOST=redis
```

## Problemas Comunes

### Puerto 80 ya está en uso

```bash
# Cambiar el puerto en docker-compose.yml
# ports:
#   - "8080:80"  # Cambiar a 8080 u otro puerto disponible
```

### MySQL no inicia

```bash
# Ver logs de MySQL
docker-compose logs mysql

# Eliminar volumen de datos y reintentar
docker-compose down -v
docker-compose up -d
```

### Permisos de archivos

```bash
# Desde el contenedor PHP
make shell-php
chown -R www-data:www-data /var/www/backend
chmod -R 775 /var/www/backend/storage /var/www/backend/bootstrap/cache
```

### Cache no se limpia

```bash
make artisan CMD='config:clear'
make artisan CMD='cache:clear'
make artisan CMD='view:clear'
make artisan CMD='route:clear'
```

## Desarrollo Local

### Watch mode para Vite/NPM

```bash
make npm CMD='run dev'
```

### Modificar código

Los archivos en `./backend` se sincronizarán automáticamente en el contenedor gracias a los volúmenes.

### Xdebug (opcional)

Para activar Xdebug, edita `docker/php/php.ini` y cambia:

```ini
[Xdebug]
xdebug.mode = debug
xdebug.start_with_request = yes
xdebug.client_host = host.docker.internal
xdebug.client_port = 9003
```

Luego reconstruye:

```bash
make build
make restart
```

## Mantenimiento

### Backup de base de datos

```bash
docker-compose exec mysql mysqldump -u mochila_user -pmochila_password mochila > backup.sql
```

### Restaurar base de datos

```bash
docker-compose exec -T mysql mysql -u mochila_user -pmochila_password mochila < backup.sql
```

### Limpiar todo

```bash
make clean
# o
docker-compose down -v
```

## Producción

Para producción:

1. Cambiar `APP_DEBUG=false` en `.env`
2. Cambiar `APP_ENV=production` en `.env`
3. Usar HTTPS con certificados válidos
4. Configurar backups regulares de base de datos
5. Usar un load balancer
6. Considerar Redis en lugar de driver database

## Próximos Pasos

- [ ] Agregar frontend Vue.js
- [ ] Configurar HTTPS con Let's Encrypt
- [ ] Configurar CI/CD (GitHub Actions, GitLab CI)
- [ ] Agregar Mailhog para testing de emails
- [ ] Configurar Supervisor para queue workers