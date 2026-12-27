# Documentación de Endpoints - API Streaming

Esta es la documentación completa de todos los endpoints disponibles en la API de la aplicación de streaming.

## Autenticación

Todos los endpoints (excepto login y register) requieren autenticación mediante token Bearer.

```
Authorization: Bearer {token}
```

## Roles de Usuario

- **administrador**: Acceso completo a todos los recursos
- **moderador**: Puede gestionar contenido pero con algunas restricciones
- **usuario**: Acceso básico (ver contenido, crear playlists)

---

## 📁 GÉNEROS

### Listar todos los géneros
**GET** `/api/genres`
- **Público**: ✅
- **Query params**: sin `page`/`per_page` devuelve el listado completo; si se envía alguno de los dos, se pagina (`per_page` default: 15)
- **Respuesta**: Lista de géneros (completa o paginada) con contador de contenido

### Ver género específico
**GET** `/api/genres/{id}`
- **Público**: ✅
- **Respuesta**: Detalles del género

### Obtener contenido de un género
**GET** `/api/genres/{id}/content`
- **Público**: ✅
- **Query params**: `per_page` (default: 15)
- **Respuesta**: Contenido paginado del género

### Crear género
**POST** `/api/genres`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "name": "Acción",
  "slug": "accion",
  "description": "Películas de acción",
  "icon_url": "https://example.com/icon.png"
}
```

### Actualizar género
**PUT** `/api/genres/{id}`
- **Roles**: Admin, Moderador
- **Body**: Campos a actualizar

### Eliminar género
**DELETE** `/api/genres/{id}`
- **Roles**: Solo Admin
- **Nota**: No se puede eliminar si tiene contenido asociado

---

## 🎬 SERIES, TEMPORADAS Y EPISODIOS

### Listar todas las series
**GET** `/api/series`
- **Público**: ✅
- **Query params**: `per_page` (default: 15)

### Ver serie específica
**GET** `/api/series/{content_id}`
- **Público**: ✅
- **Respuesta**: Serie con todas sus temporadas y episodios

### Crear serie
**POST** `/api/series`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "title": "Breaking Bad",
  "description": "Un profesor de química...",
  "genre_id": 1,
  "poster_url": "https://example.com/poster.jpg",
  "backdrop_url": "https://example.com/backdrop.jpg",
  "release_year": 2008,
  "rating": 9.5,
  "is_active": true
}
```

### Actualizar serie
**PUT** `/api/series/{content_id}`
- **Roles**: Admin, Moderador (o propietario)

### Eliminar serie
**DELETE** `/api/series/{content_id}`
- **Roles**: Admin (o propietario)

### Agregar temporada a serie
**POST** `/api/series/{content_id}/seasons`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "season_number": 1,
  "title": "Temporada 1",
  "description": "Primera temporada",
  "poster_url": "https://example.com/season1.jpg"
}
```

### Actualizar temporada
**PUT** `/api/seasons/{season_id}`
- **Roles**: Admin, Moderador

### Eliminar temporada
**DELETE** `/api/seasons/{season_id}`
- **Roles**: Admin, Moderador

### Agregar episodio a temporada
**POST** `/api/seasons/{season_id}/episodes`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "episode_number": 1,
  "title": "Pilot",
  "description": "Primer episodio",
  "thumbnail_url": "https://example.com/ep1.jpg",
  "duration": 3600
}
```

### Actualizar episodio
**PUT** `/api/episodes/{episode_id}`
- **Roles**: Admin, Moderador

### Eliminar episodio
**DELETE** `/api/episodes/{episode_id}`
- **Roles**: Admin, Moderador

---

## 🎵 MÚSICA Y CANCIONES

### Listar música/álbumes
**GET** `/api/songs`
- **Público**: ✅
- **Query params**: 
  - `per_page` (default: 20)
  - `type` (music|album)

### Ver álbum o canción
**GET** `/api/songs/{content_id}`
- **Público**: ✅

### Crear música/álbum
**POST** `/api/songs`
- **Roles**: Admin, Moderador
- `type` (por defecto `album`) y `genre_id` son opcionales; el `slug` se genera solo. Admite multipart con `poster` (imagen) para subir la portada.
- **Body**:
```json
{
  "title": "Abbey Road",
  "description": "Álbum de The Beatles",
  "type": "album",
  "genre_id": 2,
  "poster_url": "https://example.com/cover.jpg",
  "release_year": 1969,
  "rating": 9.0,
  "is_active": true
}
```

### Actualizar música/álbum
**PUT** `/api/songs/{content_id}`
- **Roles**: Admin, Moderador (o propietario)

### Eliminar música/álbum
**DELETE** `/api/songs/{content_id}`
- **Roles**: Admin (o propietario)

### Agregar canción a álbum
**POST** `/api/songs/{content_id}/tracks`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "title": "Come Together",
  "artist": "The Beatles",
  "track_number": 1,
  "duration": 259
}
```

### Subir pista (mp3 o video musical) a un álbum
**POST** `/api/songs/{content_id}/tracks/upload`
- **Roles**: Admin, Moderador
- **Body** (multipart/form-data):
  - `file` (requerido): mp3, m4a, ogg, oga, wav, flac, aac, opus, mp4, webm, mkv, mov o m4v
  - `title`, `artist` (opcionales; por defecto el nombre del archivo y "Artista desconocido")
  - `track_number` (opcional; por defecto, al final del álbum)
- Crea la canción y su archivo en una sola petición. La duración se lee con ffprobe; los videos se encolan para HLS. Así sube el panel cada archivo de una carpeta (carpeta = álbum).

### Actualizar canción
**PUT** `/api/tracks/{song_id}`
- **Roles**: Admin, Moderador

### Eliminar canción
**DELETE** `/api/tracks/{song_id}`
- **Roles**: Admin, Moderador

---

## 📹 ARCHIVOS DE MEDIA

### Obtener archivos de media de contenido
**GET** `/api/content/{content_id}/media-files`
- **Roles**: Admin, Moderador

### Obtener archivos de media de episodio
**GET** `/api/episodes/{episode_id}/media-files`
- **Roles**: Admin, Moderador

### Obtener archivos de media de canción
**GET** `/api/tracks/{song_id}/media-files`
- **Roles**: Admin, Moderador

### Ver archivo de media específico
**GET** `/api/media-files/{id}`
- **Roles**: Admin, Moderador

### Agregar archivo de media a contenido
**POST** `/api/content/{content_id}/media-files`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "file_path": "/storage/videos/movie_1080p.mp4",
  "file_size": 2147483648,
  "file_format": "mp4",
  "quality": "1080p",
  "codec": "h264",
  "status": "completed",
  "duration": 7200
}
```

### Agregar archivo de media a episodio
**POST** `/api/episodes/{episode_id}/media-files`
- **Roles**: Admin, Moderador
- **Body**: Similar al anterior

### Agregar archivo de media a canción
**POST** `/api/tracks/{song_id}/media-files`
- **Roles**: Admin, Moderador
- **Body**: multipart con `file` (mismos formatos que la subida de pistas) o JSON con un archivo ya alojado:
```json
{
  "file_path": "/storage/music/track.mp3",
  "file_size": 5242880,
  "file_format": "mp3",
  "quality": "320kbps",
  "codec": "mp3",
  "status": "completed",
  "duration": 259
}
```

### Actualizar archivo de media
**PUT** `/api/media-files/{id}`
- **Roles**: Admin, Moderador

### Eliminar archivo de media
**DELETE** `/api/media-files/{id}`
- **Roles**: Admin, Moderador

### Actualizar estado de procesamiento
**PATCH** `/api/media-files/{id}/status`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "status": "completed"
}
```
- **Estados**: pending, processing, completed, failed

---

## 📝 SUBTÍTULOS

### Obtener subtítulos de contenido
**GET** `/api/content/{content_id}/subtitles`
- **Roles**: Admin, Moderador

### Obtener subtítulos de episodio
**GET** `/api/episodes/{episode_id}/subtitles`
- **Roles**: Admin, Moderador

### Ver subtítulo específico
**GET** `/api/subtitles/{id}`
- **Roles**: Admin, Moderador

### Agregar subtítulo a contenido
**POST** `/api/content/{content_id}/subtitles`
- **Roles**: Admin, Moderador
- **Body**:
```json
{
  "language": "es",
  "file_path": "/storage/subtitles/movie_es.srt",
  "format": "srt",
  "is_default": false
}
```
- **Formatos**: srt, vtt, ass, ssa

### Agregar subtítulo a episodio
**POST** `/api/episodes/{episode_id}/subtitles`
- **Roles**: Admin, Moderador
- **Body**: Similar al anterior

### Actualizar subtítulo
**PUT** `/api/subtitles/{id}`
- **Roles**: Admin, Moderador

### Eliminar subtítulo
**DELETE** `/api/subtitles/{id}`
- **Roles**: Admin, Moderador

### Establecer subtítulo como predeterminado
**PATCH** `/api/subtitles/{id}/set-default`
- **Roles**: Admin, Moderador

---

## ⭐ VALORACIONES (Rating por estrellas)

### Valorar contenido (crear o actualizar mi valoración)
**POST** `/api/content/{content_id}/ratings`
- **Autenticado**: ✅
- **Body**:
```json
{
  "rating": 8
}
```
- **Escala**: entero de 1 a 10 (el frontend lo representa como 5 estrellas, 2 puntos por estrella)
- **Nota**: Un usuario solo puede tener una valoración por contenido; volver a valorar actualiza la existente. Tras guardar, `contents.rating` se recalcula como el promedio de todas las valoraciones.
- **Respuesta**:
```json
{
  "message": "Valoración registrada exitosamente",
  "data": {
    "rating": { "id": 1, "user_id": 2, "content_id": 5, "rating": 8 },
    "content_rating": 8.2,
    "ratings_count": 14
  }
}
```

### Ver mi valoración de un contenido
**GET** `/api/content/{content_id}/ratings/me`
- **Autenticado**: ✅
- **Respuesta**: `data` es el registro `Rating` del usuario actual, o `null` si no ha valorado

### Eliminar mi valoración
**DELETE** `/api/content/{content_id}/ratings`
- **Autenticado**: ✅
- **Nota**: Recalcula `contents.rating` tras eliminar

---

## 📋 PLAYLISTS

### Listar playlists públicas
**GET** `/api/playlists`
- **Público**: ✅
- **Query params**: `per_page` (default: 15)

### Mis playlists
**GET** `/api/playlists/my-playlists`
- **Autenticado**: ✅

### Ver playlist específica
**GET** `/api/playlists/{id}`
- **Autenticado**: ✅
- **Nota**: Solo públicas o propias

### Crear playlist
**POST** `/api/playlists`
- **Autenticado**: ✅
- **Body**:
```json
{
  "title": "Mis favoritas",
  "description": "Playlist de mis películas favoritas",
  "is_public": false
}
```

### Actualizar playlist
**PUT** `/api/playlists/{id}`
- **Autenticado**: ✅ (solo propietario)

### Eliminar playlist
**DELETE** `/api/playlists/{id}`
- **Autenticado**: ✅ (solo propietario)

### Agregar contenido a playlist
**POST** `/api/playlists/{id}/add-content`
- **Autenticado**: ✅ (solo propietario)
- **Body**:
```json
{
  "content_id": 1,
  "position": 0
}
```

### Eliminar contenido de playlist
**DELETE** `/api/playlists/{id}/remove-content/{content_id}`
- **Autenticado**: ✅ (solo propietario)

### Reordenar contenido en playlist
**PUT** `/api/playlists/{id}/reorder`
- **Autenticado**: ✅ (solo propietario)
- **Body**:
```json
{
  "items": [
    { "id": 1, "position": 0 },
    { "id": 2, "position": 1 },
    { "id": 3, "position": 2 }
  ]
}
```

### Playlists de música
Las playlists tienen `kind`: `content` (películas/series, por defecto) o `music` (canciones). Se indica al crearla (`POST /api/playlists` con `"kind": "music"`) y se filtra con `GET /api/playlists/my-playlists?kind=music`. `GET /api/playlists/{id}` incluye `songs` (con `media_files` y su álbum en `content`).

**POST** `/api/playlists/{id}/songs` — Body: `{ "song_id": 12 }`
**DELETE** `/api/playlists/{id}/songs/{song_id}`
**PUT** `/api/playlists/{id}/songs/reorder` — Body: `{ "song_ids": [12, 7, 30] }` (orden nuevo)
- **Autenticado**: ✅ (solo propietario). Responden 422 si la playlist no es de música (y `add-content` responde 422 en una playlist de música).
