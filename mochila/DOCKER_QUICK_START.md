# Quick Start - Mochila Docker

## 30 segundos para empezar

```bash
# 1. Asegúrate de estar en el directorio raíz del proyecto
cd /var/www/html/mochila

# 2. Construir imágenes
docker-compose build

# 3. Iniciar contenedores
docker-compose up -d

# 4. Ejecutar migraciones
docker-compose exec php php artisan migrate

# ¡Listo! Abre http://localhost en tu navegador
```

## Comandos más comunes

```bash
# Ver logs en tiempo real
docker-compose logs -f

# Acceder a terminal PHP
docker-compose exec php sh

# Acceder a MySQL
docker-compose exec mysql mysql -u mochila_user -pmochila_password mochila

# Ejecutar tests
docker-compose exec php php artisan test

# Detener contenedores
docker-compose down

# Usar Makefile (si prefieres)
make up
make logs-follow
make shell-php
```

## Variables de Entorno

Base de datos (en `.env.docker`):
- **Host**: `mysql`
- **Usuario**: `mochila_user`
- **Contraseña**: `mochila_password`
- **Base de datos**: `mochila`

Redis:
- **Host**: `redis`
- **Puerto**: `6379`

## Puertos

- **HTTP**: http://localhost:80
- **MySQL**: localhost:3306
- **Redis**: localhost:6379
- **PHP-FPM**: localhost:9000

## Solucionar problemas

Si algo no funciona:

```bash
# Reconstruir todo
docker-compose down -v
docker-compose build --no-cache
docker-compose up -d
docker-compose exec php php artisan migrate
```

Ver logs completos:
```bash
docker-compose logs
```