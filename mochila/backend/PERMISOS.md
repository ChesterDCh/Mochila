# Estructura de Permisos - API Streaming

## 🔐 Resumen de Permisos por Rol

### 👤 Usuario Normal (Autenticado)
**Puede:**
- ✅ **Ver todo el contenido** (GET en todos los endpoints)
- ✅ **Crear y gestionar sus propias playlists**
- ✅ **Crear comentarios y ratings** (cuando se implementen)
- ✅ **Ver archivos de media y subtítulos**
- ✅ **Gestionar su perfil**

**No puede:**
- ❌ Crear, editar o eliminar contenido (series, películas, música)
- ❌ Subir archivos de media
- ❌ Gestionar subtítulos
- ❌ Gestionar géneros

### 👨‍💼 Moderador
**Puede:**
- ✅ **Todo lo que puede un usuario normal**
- ✅ **Crear, editar y eliminar contenido** (series, películas, música)
- ✅ **Subir y gestionar archivos de media**
- ✅ **Gestionar subtítulos**
- ✅ **Crear y editar géneros**

**No puede:**
- ❌ Eliminar géneros (solo Admin)

### 👑 Administrador
**Puede:**
- ✅ **Acceso completo a todos los endpoints**
- ✅ **Eliminar géneros**
- ✅ **Gestionar usuarios y roles**

---

## 📊 Tabla de Permisos por Endpoint

| Endpoint | Usuario | Moderador | Admin |
|----------|---------|-----------|-------|
| **GÉNEROS** |
| GET /api/genres | ✅ | ✅ | ✅ |
| POST /api/genres | ❌ | ✅ | ✅ |
| PUT /api/genres/{id} | ❌ | ✅ | ✅ |
| DELETE /api/genres/{id} | ❌ | ✅ | ✅ |
| **SERIES** |
| GET /api/series | ✅ | ✅ | ✅ |
| GET /api/series/{id} | ✅ | ✅ | ✅ |
| POST /api/series | ❌ | ✅ | ✅ |
| PUT /api/series/{id} | ❌ | ✅ | ✅ |
| DELETE /api/series/{id} | ❌ | ✅ | ✅ |
| POST /api/series/{id}/seasons | ❌ | ✅ | ✅ |
| **TEMPORADAS** |
| PUT /api/seasons/{id} | ❌ | ✅ | ✅ |
| DELETE /api/seasons/{id} | ❌ | ✅ | ✅ |
| POST /api/seasons/{id}/episodes | ❌ | ✅ | ✅ |
| **EPISODIOS** |
| PUT /api/episodes/{id} | ❌ | ✅ | ✅ |
| DELETE /api/episodes/{id} | ❌ | ✅ | ✅ |
| **MÚSICA** |
| GET /api/songs | ✅ | ✅ | ✅ |
| GET /api/songs/{id} | ✅ | ✅ | ✅ |
| POST /api/songs | ❌ | ✅ | ✅ |
| PUT /api/songs/{id} | ❌ | ✅ | ✅ |
| DELETE /api/songs/{id} | ❌ | ✅ | ✅ |
| POST /api/songs/{id}/tracks | ❌ | ✅ | ✅ |
| **TRACKS** |
| PUT /api/tracks/{id} | ❌ | ✅ | ✅ |
| DELETE /api/tracks/{id} | ❌ | ✅ | ✅ |
| **ARCHIVOS DE MEDIA** |
| GET /api/content/{id}/media-files | ✅ | ✅ | ✅ |
| GET /api/episodes/{id}/media-files | ✅ | ✅ | ✅ |
| GET /api/tracks/{id}/media-files | ✅ | ✅ | ✅ |
| GET /api/media-files/{id} | ✅ | ✅ | ✅ |
| POST /api/content/{id}/media-files | ❌ | ✅ | ✅ |
| POST /api/episodes/{id}/media-files | ❌ | ✅ | ✅ |
| POST /api/tracks/{id}/media-files | ❌ | ✅ | ✅ |
| PUT /api/media-files/{id} | ❌ | ✅ | ✅ |
| DELETE /api/media-files/{id} | ❌ | ✅ | ✅ |
| PATCH /api/media-files/{id}/status | ❌ | ✅ | ✅ |
| **SUBTÍTULOS** |
| GET /api/content/{id}/subtitles | ✅ | ✅ | ✅ |
| GET /api/episodes/{id}/subtitles | ✅ | ✅ | ✅ |
| GET /api/subtitles/{id} | ✅ | ✅ | ✅ |
| POST /api/content/{id}/subtitles | ❌ | ✅ | ✅ |
| POST /api/episodes/{id}/subtitles | ❌ | ✅ | ✅ |
| PUT /api/subtitles/{id} | ❌ | ✅ | ✅ |
| DELETE /api/subtitles/{id} | ❌ | ✅ | ✅ |
| PATCH /api/subtitles/{id}/set-default | ❌ | ✅ | ✅ |
| **PLAYLISTS** |
| GET /api/playlists | ✅ | ✅ | ✅ |
| GET /api/playlists/my-playlists | ✅ | ✅ | ✅ |
| GET /api/playlists/{id} | ✅ | ✅ | ✅ |
| POST /api/playlists | ✅ | ✅ | ✅ |
| PUT /api/playlists/{id} | ✅* | ✅ | ✅ |
| DELETE /api/playlists/{id} | ✅* | ✅ | ✅ |
| POST /api/playlists/{id}/add-content | ✅* | ✅ | ✅ |
| DELETE /api/playlists/{id}/remove-content/{content} | ✅* | ✅ | ✅ |
| PUT /api/playlists/{id}/reorder | ✅* | ✅ | ✅ |

**\* Solo puede gestionar sus propias playlists**

---

## 🎯 Reglas de Negocio

### Playlists
- **Cualquier usuario autenticado** puede crear playlists
- Solo el **propietario** de la playlist puede editarla o eliminarla
- Las playlists pueden ser **públicas** o **privadas**
- Las playlists públicas son visibles para todos
- Las playlists privadas solo son visibles para el propietario

### Contenido (Series, Películas, Música)
- Solo **Admin y Moderador** pueden crear contenido
- Solo **Admin y Moderador** pueden editar contenido
- Solo **Admin y Moderador** pueden eliminar contenido
- Todos los usuarios autenticados pueden **ver** el contenido

### Archivos de Media
- Todos los usuarios pueden **ver** los archivos de media disponibles
- Solo **Admin y Moderador** pueden **subir** archivos de media
- Solo **Admin y Moderador** pueden **actualizar** o **eliminar** archivos

### Subtítulos
- Todos los usuarios pueden **ver** los subtítulos disponibles
- Solo **Admin y Moderador** pueden **agregar** subtítulos
- Solo **Admin y Moderador** pueden **editar** o **eliminar** subtítulos

### Géneros
- Todos los usuarios pueden **ver** géneros
- Solo **Admin y Moderador** pueden **crear** y **editar** géneros
- Solo **Admin y Moderador** pueden **eliminar** géneros

---

## 🔒 Implementación Técnica

### Middleware en Rutas
Los permisos se controlan mediante middleware en `routes/api.php`:

```php
// Público para usuarios autenticados
Route::get('/series', [SeriesController::class, 'index']);

// Solo Admin/Moderador
Route::middleware('role:administrador|moderador')->group(function () {
    Route::post('/series', [SeriesController::class, 'store']);
    Route::put('/series/{content}', [SeriesController::class, 'update']);
    Route::delete('/series/{content}', [SeriesController::class, 'destroy']);
});
```

### Verificación en Controladores
Los controladores verifican la **propiedad** de recursos cuando es necesario:

```php
// En PlaylistController
if ($playlist->user_id !== $request->user()->id) {
    return response()->json([
        'message' => 'No tienes permiso para modificar esta playlist'
    ], 403);
}
```

---

## 📝 Ejemplos de Uso

### Usuario Normal

```bash
# ✅ Puede ver series
curl -X GET http://localhost:8000/api/series \
  -H "Authorization: Bearer TOKEN_USUARIO"

# ✅ Puede crear playlist
curl -X POST http://localhost:8000/api/playlists \
  -H "Authorization: Bearer TOKEN_USUARIO" \
  -H "Content-Type: application/json" \
  -d '{"title": "Mis Favoritas", "is_public": false}'

# ❌ No puede crear serie
curl -X POST http://localhost:8000/api/series \
  -H "Authorization: Bearer TOKEN_USUARIO" \
  -H "Content-Type: application/json" \
  -d '{"title": "Nueva Serie", "genre_id": 1}'
# Respuesta: 403 Forbidden
```

### Moderador

```bash
# ✅ Puede crear serie
curl -X POST http://localhost:8000/api/series \
  -H "Authorization: Bearer TOKEN_MODERADOR" \
  -H "Content-Type: application/json" \
  -d '{"title": "Nueva Serie", "genre_id": 1}'

# ✅ Puede subir archivo de media
curl -X POST http://localhost:8000/api/episodes/1/media-files \
  -H "Authorization: Bearer TOKEN_MODERADOR" \
  -H "Content-Type: application/json" \
  -d '{
    "file_path": "/storage/videos/episode.mp4",
    "quality": "1080p",
    "file_format": "mp4"
  }'

# ✅ Puede crear y editar géneros
curl -X POST http://localhost:8000/api/genres \
  -H "Authorization: Bearer TOKEN_MODERADOR" \
  -H "Content-Type: application/json" \
  -d '{"name": "Acción", "slug": "accion"}'
```

### Administrador

```bash
# ✅ Puede eliminar géneros
curl -X DELETE http://localhost:8000/api/genres/1 \
  -H "Authorization: Bearer TOKEN_ADMIN"

# ✅ Acceso completo a todo
```

---

## 🚨 Códigos de Error

### 401 - No autenticado
```json
{
  "message": "Unauthenticated."
}
```
**Solución**: Incluir token Bearer válido en el header

### 403 - Sin permisos
```json
{
  "message": "No tienes permiso para realizar esta acción"
}
```
**Solución**: El usuario no tiene el rol necesario

### 404 - No encontrado
```json
{
  "message": "No query results for model..."
}
```
**Solución**: El recurso no existe

---

## 📋 Checklist de Permisos

### Para Usuarios Normales
- [x] Ver contenido (series, películas, música)
- [x] Ver archivos de media
- [x] Ver subtítulos
- [x] Crear playlists propias
- [x] Gestionar playlists propias
- [ ] Crear comentarios (por implementar)
- [ ] Crear ratings (por implementar)

### Para Moderadores
- [x] Todo lo de usuarios normales
- [x] Crear contenido
- [x] Editar contenido
- [x] Eliminar contenido
- [x] Subir archivos de media
- [x] Gestionar subtítulos
- [x] Crear y editar géneros

### Para Administradores
- [x] Todo lo de moderadores
- [x] Eliminar géneros
- [x] Gestionar usuarios
- [x] Cambiar roles de usuarios

---

## 🔄 Cambios Recientes

### ✅ Ajustes Realizados

1. **GET endpoints públicos**: Todos los endpoints GET son accesibles para usuarios autenticados
2. **POST/PUT/DELETE restringidos**: Solo Admin y Moderador pueden crear/editar/eliminar contenido
3. **Playlists para todos**: Cualquier usuario autenticado puede gestionar sus propias playlists
4. **Eliminación de verificaciones redundantes**: Los controladores ya no verifican roles, solo el middleware

### 📝 Notas Importantes

- Los middlewares en las rutas son la **primera línea de defensa**
- Los controladores verifican la **propiedad** de recursos cuando es necesario
- Todos los endpoints requieren **autenticación** (token Bearer)
- Las playlists tienen verificación de **propiedad** en el controlador
