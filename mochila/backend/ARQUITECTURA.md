# Arquitectura de la API - Streaming Backend

## 📐 Diagrama de Relaciones de Modelos

```
┌─────────────────────────────────────────────────────────────────────┐
│                           CONTENIDO PRINCIPAL                        │
└─────────────────────────────────────────────────────────────────────┘

                              ┌──────────┐
                              │  Genre   │
                              │  (Género)│
                              └────┬─────┘
                                   │ 1:N
                                   │
                              ┌────▼─────┐
                              │ Content  │◄─────────┐
                              │(Contenido)│         │
                              └────┬─────┘         │
                                   │               │
                    ┌──────────────┼───────────────┼────────────┐
                    │              │               │            │
                    │ 1:1          │ 1:N           │ 1:N        │ 1:N
               ┌────▼────┐    ┌────▼────┐    ┌────▼────┐  ┌────▼────┐
               │ Series  │    │  Song   │    │MediaFile│  │Subtitle │
               │(Series) │    │(Canción)│    │(Archivo)│  │(Subtít.)│
               └────┬────┘    └─────────┘    └─────────┘  └─────────┘
                    │ 1:N
               ┌────▼────┐
               │ Season  │
               │(Tempor.)│
               └────┬────┘
                    │ 1:N
               ┌────▼────┐
               │ Episode │
               │(Episod.)│
               └────┬────┘
                    │
          ┌─────────┼─────────┐
          │ 1:N     │ 1:N     │ 1:N
     ┌────▼────┐ ┌──▼──────┐ ┌▼────────┐
     │MediaFile│ │Subtitle │ │WatchHist│
     └─────────┘ └─────────┘ └─────────┘

┌─────────────────────────────────────────────────────────────────────┐
│                        GESTIÓN DE USUARIOS                           │
└─────────────────────────────────────────────────────────────────────┘

                              ┌──────────┐
                              │   User   │
                              │(Usuario) │
                              └────┬─────┘
                                   │
        ┌──────────────┬───────────┼───────────┬──────────────┐
        │ 1:N          │ 1:N       │ 1:N       │ 1:N          │ 1:N
   ┌────▼────┐    ┌────▼────┐ ┌───▼────┐ ┌────▼────┐    ┌────▼────┐
   │Content  │    │Playlist │ │Favorite│ │ Rating  │    │ Comment │
   │(Creador)│    │(Listas) │ │(Favs)  │ │(Calific)│    │(Coment.)│
   └─────────┘    └────┬────┘ └────────┘ └─────────┘    └─────────┘
                       │ 1:N
                  ┌────▼────────┐
                  │PlaylistItem │
                  │(Items Lista)│
                  └─────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│                          COLECCIONES                                 │
└─────────────────────────────────────────────────────────────────────┘

                         ┌──────────────┐
                         │  Collection  │
                         │ (Colección)  │
                         └──────┬───────┘
                                │
                    ┌───────────┼───────────┐
                    │ N:M       │ N:M       │
            ┌───────▼──────┐ ┌──▼──────────────────┐
            │   Content    │ │CollectionCollaborator│
            │  (Contenido) │ │   (Colaboradores)    │
            └──────────────┘ └─────────────────────┘
```

## 🗂️ Estructura de Controladores

```
app/Http/Controllers/
│
├── AuthController.php           # Autenticación y autorización
├── UserController.php           # Gestión de usuarios
├── GenreController.php          # Gestión de géneros
├── ContentController.php        # Gestión general de contenido
├── SeriesController.php         # Series, temporadas y episodios
├── SongController.php           # Música y álbumes
├── MediaFileController.php      # Archivos multimedia
├── SubtitleController.php       # Subtítulos
├── PlaylistController.php       # Playlists de usuarios
└── CollectionController.php     # Colecciones curadas
```

## 🛣️ Estructura de Rutas

```
/api
│
├── /auth                        # Autenticación
│   ├── POST /register
│   ├── POST /login
│   ├── POST /logout
│   ├── GET  /me
│   └── POST /refresh
│
├── /users                       # Usuarios
│   ├── GET    /
│   ├── GET    /{user}
│   ├── PUT    /profile/update
│   ├── DELETE /account/delete
│   ├── PUT    /{user}/role
│   └── PATCH  /{user}/toggle-status
│
├── /genres                      # Géneros
│   ├── GET    /
│   ├── POST   /
│   ├── GET    /{genre}
│   ├── PUT    /{genre}
│   ├── DELETE /{genre}
│   └── GET    /{genre}/content
│
├── /series                      # Series
│   ├── GET    /
│   ├── POST   /
│   ├── GET    /{content}
│   ├── PUT    /{content}
│   ├── DELETE /{content}
│   └── POST   /{content}/seasons
│
├── /seasons                     # Temporadas
│   ├── PUT    /{season}
│   ├── DELETE /{season}
│   └── POST   /{season}/episodes
│
├── /episodes                    # Episodios
│   ├── PUT    /{episode}
│   ├── DELETE /{episode}
│   ├── GET    /{episode}/media-files
│   ├── POST   /{episode}/media-files
│   ├── GET    /{episode}/subtitles
│   └── POST   /{episode}/subtitles
│
├── /songs                       # Música
│   ├── GET    /
│   ├── POST   /
│   ├── GET    /{content}
│   ├── PUT    /{content}
│   ├── DELETE /{content}
│   └── POST   /{content}/tracks
│
├── /tracks                      # Canciones
│   ├── PUT    /{song}
│   ├── DELETE /{song}
│   ├── GET    /{song}/media-files
│   └── POST   /{song}/media-files
│
├── /media-files                 # Archivos de Media
│   ├── GET    /{mediaFile}
│   ├── PUT    /{mediaFile}
│   ├── DELETE /{mediaFile}
│   └── PATCH  /{mediaFile}/status
│
├── /subtitles                   # Subtítulos
│   ├── GET    /{subtitle}
│   ├── PUT    /{subtitle}
│   ├── DELETE /{subtitle}
│   └── PATCH  /{subtitle}/set-default
│
├── /playlists                   # Playlists
│   ├── GET    /
│   ├── POST   /
│   ├── GET    /my-playlists
│   ├── GET    /{playlist}
│   ├── PUT    /{playlist}
│   ├── DELETE /{playlist}
│   ├── POST   /{playlist}/add-content
│   ├── DELETE /{playlist}/remove-content/{content}
│   └── PUT    /{playlist}/reorder
│
├── /collections                 # Colecciones
│   ├── GET    /
│   ├── POST   /
│   ├── GET    /my-collections
│   ├── GET    /{collection}
│   ├── PUT    /{collection}
│   ├── DELETE /{collection}
│   ├── POST   /{collection}/add-content
│   ├── DELETE /{collection}/remove-content/{content}
│   ├── PUT    /{collection}/reorder-content
│   ├── POST   /{collection}/assign-collaborator
│   ├── PUT    /{collection}/update-collaborator/{user}
│   ├── DELETE /{collection}/remove-collaborator/{user}
│   └── GET    /{collection}/collaborators
│
└── /content                     # Contenido General
    ├── GET    /{content}
    ├── POST   /
    ├── PUT    /{content}
    ├── DELETE /{content}
    ├── GET    /my-content
    ├── GET    /{content}/media-files
    ├── POST   /{content}/media-files
    ├── GET    /{content}/subtitles
    └── POST   /{content}/subtitles
```

## 🔐 Capas de Seguridad

```
┌─────────────────────────────────────────────────────────────┐
│                    REQUEST DEL CLIENTE                       │
└───────────────────────────┬─────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────┐
│              MIDDLEWARE: auth:sanctum                        │
│              Verifica token Bearer                           │
└───────────────────────────┬─────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────┐
│         MIDDLEWARE: role:administrador|moderador             │
│         Verifica permisos de rol (si aplica)                 │
└───────────────────────────┬─────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────┐
│                    CONTROLLER                                │
│         - Validación de datos                                │
│         - Verificación de propiedad                          │
│         - Lógica de negocio                                  │
└───────────────────────────┬─────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────┐
│                      MODEL                                   │
│         - Interacción con base de datos                      │
│         - Relaciones Eloquent                                │
└───────────────────────────┬─────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────┐
│                  RESPONSE JSON                               │
└─────────────────────────────────────────────────────────────┘
```

## 📊 Flujo de Datos

### Creación de Serie Completa

```
1. POST /api/genres
   └─► Crear género "Drama"
       
2. POST /api/series
   └─► Crear contenido tipo "serie"
       └─► Auto-crear registro Series
       
3. POST /api/series/{id}/seasons
   └─► Crear Season
       └─► Actualizar contador en Series
       
4. POST /api/seasons/{id}/episodes
   └─► Crear Episode
       └─► Actualizar contador en Series
       
5. POST /api/episodes/{id}/media-files
   └─► Crear MediaFile vinculado a Episode
   
6. POST /api/episodes/{id}/subtitles
   └─► Crear Subtitle vinculado a Episode
```

### Creación de Álbum Musical

```
1. POST /api/genres
   └─► Crear género "Rock"
   
2. POST /api/songs
   └─► Crear contenido tipo "album"
   
3. POST /api/songs/{id}/tracks
   └─► Crear Song vinculada al Content
   
4. POST /api/tracks/{id}/media-files
   └─► Crear MediaFile vinculado a Song
```

## 🎯 Tipos de Contenido y sus Relaciones

```
Content (type: movie)
└─► MediaFile (1:N)
└─► Subtitle (1:N)

Content (type: serie)
└─► Series (1:1)
    └─► Season (1:N)
        └─► Episode (1:N)
            ├─► MediaFile (1:N)
            └─► Subtitle (1:N)

Content (type: album)
└─► Song (1:N)
    └─► MediaFile (1:N)

Content (type: music)
└─► Song (1:1)
    └─► MediaFile (1:N)
```

## 🔄 Estados de Procesamiento

```
MediaFile.status:
┌─────────┐
│ pending │ ──► Archivo subido, esperando procesamiento
└────┬────┘
     │
     ▼
┌────────────┐
│ processing │ ──► Archivo en proceso de conversión
└────┬───────┘
     │
     ├──► ┌───────────┐
     │    │ completed │ ──► Procesamiento exitoso
     │    └───────────┘
     │
     └──► ┌────────┐
          │ failed │ ──► Error en procesamiento
          └────────┘
```

## 📦 Dependencias Principales

```
Laravel Framework
├── Sanctum (Autenticación API)
├── Spatie Permissions (Roles y Permisos)
├── Eloquent ORM (Base de datos)
└── Validation (Validación de datos)
```

## 🎨 Patrones de Diseño Utilizados

1. **Repository Pattern**: A través de Eloquent Models
2. **Middleware Pattern**: Para autenticación y autorización
3. **RESTful API**: Estructura de rutas y métodos HTTP
4. **Eager Loading**: Optimización de consultas
5. **Soft Deletes**: Eliminación lógica de contenido
6. **Mass Assignment Protection**: Seguridad en asignación masiva

## 📈 Escalabilidad

### Optimizaciones Implementadas
- ✅ Paginación en listados
- ✅ Eager loading de relaciones
- ✅ Índices en base de datos
- ✅ Soft deletes para recuperación

### Optimizaciones Futuras Sugeridas
- [ ] Caché de consultas frecuentes
- [ ] Queue para procesamiento de media
- [ ] CDN para archivos estáticos
- [ ] Búsqueda con Elasticsearch
- [ ] Rate limiting por usuario
- [ ] Compresión de respuestas
