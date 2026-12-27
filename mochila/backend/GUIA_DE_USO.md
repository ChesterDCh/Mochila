# Guía de Uso - API Streaming Backend

## 🚀 Inicio Rápido

### 1. Configuración Inicial

Asegúrate de que tu servidor Laravel esté corriendo:

```bash
php artisan serve
```

La API estará disponible en: `http://localhost:8000/api`

### 2. Autenticación

Primero necesitas autenticarte para obtener un token:

```bash
# Registrar un nuevo usuario
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Admin User",
    "email": "admin@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'

# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "password123"
  }'
```

Guarda el token que recibes en la respuesta. Lo necesitarás para todas las demás peticiones.

---

## 📋 Flujo de Trabajo Típico

### Escenario 1: Crear una Serie Completa

#### Paso 1: Crear un género
```bash
curl -X POST http://localhost:8000/api/genres \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Drama",
    "slug": "drama",
    "description": "Series y películas dramáticas"
  }'
```

#### Paso 2: Crear la serie
```bash
curl -X POST http://localhost:8000/api/series \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Breaking Bad",
    "description": "Un profesor de química se convierte en fabricante de metanfetaminas",
    "genre_id": 1,
    "poster_url": "https://example.com/poster.jpg",
    "release_year": 2008,
    "rating": 9.5,
    "is_active": true
  }'
```

#### Paso 3: Agregar temporada
```bash
curl -X POST http://localhost:8000/api/series/1/seasons \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "season_number": 1,
    "title": "Temporada 1",
    "description": "Primera temporada"
  }'
```

#### Paso 4: Agregar episodio
```bash
curl -X POST http://localhost:8000/api/seasons/1/episodes \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "episode_number": 1,
    "title": "Pilot",
    "description": "Primer episodio",
    "duration": 3480
  }'
```

#### Paso 5: Agregar archivo de video
```bash
curl -X POST http://localhost:8000/api/episodes/1/media-files \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "file_path": "/storage/videos/bb_s01e01_1080p.mp4",
    "file_size": 2147483648,
    "file_format": "mp4",
    "quality": "1080p",
    "codec": "h264",
    "status": "completed",
    "duration": 3480
  }'
```

#### Paso 6: Agregar subtítulos
```bash
curl -X POST http://localhost:8000/api/episodes/1/subtitles \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "language": "es",
    "file_path": "/storage/subtitles/bb_s01e01_es.srt",
    "format": "srt",
    "is_default": true
  }'
```

---

### Escenario 2: Crear un Álbum Musical

#### Paso 1: Crear género musical
```bash
curl -X POST http://localhost:8000/api/genres \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Rock",
    "slug": "rock",
    "description": "Música rock"
  }'
```

#### Paso 2: Crear álbum
```bash
curl -X POST http://localhost:8000/api/songs \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Abbey Road",
    "description": "Álbum de The Beatles",
    "type": "album",
    "genre_id": 2,
    "poster_url": "https://example.com/abbey-road.jpg",
    "release_year": 1969,
    "rating": 9.0,
    "is_active": true
  }'
```

#### Paso 3: Agregar canciones
```bash
curl -X POST http://localhost:8000/api/songs/1/tracks \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Come Together",
    "artist": "The Beatles",
    "track_number": 1,
    "duration": 259
  }'
```

#### Paso 4: Agregar archivo de audio
```bash
curl -X POST http://localhost:8000/api/tracks/1/media-files \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "file_path": "/storage/music/come_together.mp3",
    "file_size": 5242880,
    "file_format": "mp3",
    "quality": "320kbps",
    "codec": "mp3",
    "status": "completed",
    "duration": 259
  }'
```

---

### Escenario 3: Gestión de Playlists de Usuario

#### Paso 1: Crear playlist
```bash
curl -X POST http://localhost:8000/api/playlists \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Mis Favoritas",
    "description": "Mis películas y series favoritas",
    "is_public": false
  }'
```

#### Paso 2: Agregar contenido
```bash
curl -X POST http://localhost:8000/api/playlists/1/add-content \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "content_id": 1,
    "position": 0
  }'
```

#### Paso 3: Reordenar
```bash
curl -X PUT http://localhost:8000/api/playlists/1/reorder \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "items": [
      { "id": 1, "position": 0 },
      { "id": 2, "position": 1 },
      { "id": 3, "position": 2 }
    ]
  }'
```

---

## 🔍 Consultas Comunes

### Listar todo el contenido de un género
```bash
curl -X GET "http://localhost:8000/api/genres/1/content?per_page=20" \
  -H "Authorization: Bearer TU_TOKEN"
```

### Ver serie completa con temporadas y episodios
```bash
curl -X GET http://localhost:8000/api/series/1 \
  -H "Authorization: Bearer TU_TOKEN"
```

### Ver mis playlists
```bash
curl -X GET http://localhost:8000/api/playlists/my-playlists \
  -H "Authorization: Bearer TU_TOKEN"
```

### Listar música por tipo
```bash
# Solo álbumes
curl -X GET "http://localhost:8000/api/songs?type=album" \
  -H "Authorization: Bearer TU_TOKEN"

# Solo música individual
curl -X GET "http://localhost:8000/api/songs?type=music" \
  -H "Authorization: Bearer TU_TOKEN"
```

---

## 🛠️ Gestión de Archivos de Media

### Actualizar estado de procesamiento
```bash
curl -X PATCH http://localhost:8000/api/media-files/1/status \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "status": "completed"
  }'
```

Estados disponibles:
- `pending` - En espera
- `processing` - Procesando
- `completed` - Completado
- `failed` - Fallido

### Ver archivos de media de un episodio
```bash
curl -X GET http://localhost:8000/api/episodes/1/media-files \
  -H "Authorization: Bearer TU_TOKEN"
```

---

## 📝 Gestión de Subtítulos

### Establecer subtítulo como predeterminado
```bash
curl -X PATCH http://localhost:8000/api/subtitles/1/set-default \
  -H "Authorization: Bearer TU_TOKEN"
```

### Listar subtítulos de un episodio
```bash
curl -X GET http://localhost:8000/api/episodes/1/subtitles \
  -H "Authorization: Bearer TU_TOKEN"
```

---

## 🎯 Tips y Mejores Prácticas

### 1. Paginación
La mayoría de los endpoints de listado soportan paginación:
```bash
curl -X GET "http://localhost:8000/api/series?per_page=10&page=2" \
  -H "Authorization: Bearer TU_TOKEN"
```

### 2. Calidades de Video Soportadas
- `360p`
- `480p`
- `720p`
- `1080p`
- `1440p`
- `2160p`
- `4K`
- `original`

### 3. Calidades de Audio Soportadas
- `128kbps`
- `192kbps`
- `256kbps`
- `320kbps`
- `FLAC`
- `original`

### 4. Formatos de Subtítulos Soportados
- `srt` - SubRip
- `vtt` - WebVTT
- `ass` - Advanced SubStation Alpha
- `ssa` - SubStation Alpha

### 5. Tipos de Contenido
- `movie` - Película
- `serie` - Serie de TV
- `album` - Álbum musical
- `music` - Música individual

---

## 🔐 Roles y Permisos

### Administrador
- ✅ Acceso completo a todos los endpoints
- ✅ Puede eliminar géneros
- ✅ Puede gestionar cualquier contenido

### Moderador
- ✅ Puede crear, editar y eliminar contenido
- ✅ Puede gestionar series, temporadas y episodios
- ✅ Puede gestionar archivos de media y subtítulos
- ❌ No puede eliminar géneros

### Usuario
- ✅ Puede ver contenido
- ✅ Puede crear y gestionar sus propias playlists
- ❌ No puede crear contenido
- ❌ No puede gestionar archivos de media

---

## 📊 Respuestas de Error

### 401 - No autenticado
```json
{
  "message": "Unauthenticated."
}
```

### 403 - Sin permisos
```json
{
  "message": "No tienes permiso para realizar esta acción"
}
```

### 422 - Error de validación
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "title": ["El campo título es obligatorio."]
  }
}
```

### 404 - No encontrado
```json
{
  "message": "No query results for model [App\\Models\\Content] 1"
}
```

---

## 🧪 Testing con Postman

1. Importa el archivo `Streaming_API.postman_collection.json`
2. Configura las variables de entorno:
   - `base_url`: `http://localhost:8000/api`
   - `token`: Tu token de autenticación
3. Ejecuta primero las peticiones de Auth para obtener el token
4. Copia el token y pégalo en la variable `token`
5. Ahora puedes probar todos los endpoints

---

## 📞 Soporte

Si encuentras algún error o tienes preguntas:
1. Revisa los logs de Laravel: `storage/logs/laravel.log`
2. Verifica que las migraciones estén ejecutadas: `php artisan migrate`
3. Verifica que los roles estén configurados correctamente

---

## ✨ Próximas Funcionalidades Sugeridas

- [ ] Sistema de búsqueda avanzada
- [ ] Filtros por múltiples criterios
- [ ] Sistema de recomendaciones
- [ ] Estadísticas de visualización
- [ ] Sistema de comentarios y ratings
- [ ] Notificaciones push
- [ ] Sistema de favoritos mejorado
- [ ] Historial de reproducción
- [ ] Compartir playlists
- [ ] Exportar/Importar playlists
