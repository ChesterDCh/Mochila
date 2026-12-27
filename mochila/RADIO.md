# 📻 Radio Mochila (Icecast2 + ices2)

Emisora de música 24/7 integrada en el stack Docker y administrada desde el
panel (`admin/`, sección **Radio**).

```
Panel admin ──▶ Laravel (RadioController / RadioService)
                  │  sube y convierte a .ogg (ffmpeg)  ──▶ radio/music/
                  │  escribe playlist y estado         ──▶ radio/control/
                  ▼
           ices2 (supervisor + next-track.sh) ──▶ icecast2 :8000/radio.ogg
                                                        │
                       Vite proxy /icecast/* ──▶ reproductor en /radio (front) y en el panel
```

## Servicios

| Servicio  | Contenedor        | Descripción                                                       |
|-----------|-------------------|-------------------------------------------------------------------|
| `icecast` | `mochila_icecast` | Servidor de streaming, puerto **8000**                            |
| `ices`    | `mochila_ices`    | Emite las pistas activas; lo arranca/para el estado del panel     |
| `php`     | `mochila_php`     | Laravel: biblioteca de pistas (`radio_tracks`) y estado (`radio_settings`) |

Configuración en `docker/radio/`.

## Panel de administración (Admin y Moderador)

- **Subir pistas** (MP3, OGG, WAV, FLAC, M4A, AAC, Opus — varias a la vez). Se
  convierten a Ogg Vorbis; título y artista se toman de las etiquetas del archivo.
- **Activar/desactivar**, **reordenar** (↑/↓), **editar** título/artista y **eliminar** pistas.
- **Encender/apagar** la emisora y elegir orden **aleatorio** o **secuencial**.
- **Siguiente pista**, oyentes en vivo, pista que suena resaltada y reproductor de escucha.

Los cambios se aplican sin cortar la emisión: ices2 consulta la playlist cada vez
que termina una pista.

## Carpeta `radio/`

| Carpeta    | Contenido                                                                 |
|------------|---------------------------------------------------------------------------|
| `music/`   | Pistas `.ogg` que emite la radio (las gestiona Laravel)                   |
| `control/` | `playlist.txt`, `state`, `skip`, `current` — comunicación Laravel ↔ ices2 |
| `import/`  | Entrada para importación masiva                                           |

### Importación masiva

```bash
cp ~/Música/*.mp3 radio/import/
make radio-import      # convierte e incorpora a la biblioteca (salta las ya importadas)
```

También registra los `.ogg` sueltos de `radio/music/` sin volver a convertirlos.
Con `php artisan radio:import --delete` se borran los originales tras importarlos.

## API (`auth:sanctum` + `role:administrador|moderador`)

| Método | Ruta                          | Acción                              |
|--------|-------------------------------|-------------------------------------|
| GET    | `/api/radio/status`           | Estado en vivo                      |
| PUT    | `/api/radio/settings`         | `on_air`, `shuffle`                 |
| POST   | `/api/radio/skip`             | Siguiente pista                     |
| GET    | `/api/radio/tracks`           | Pistas en orden                     |
| POST   | `/api/radio/tracks`           | Subir (`file`, `title?`, `artist?`) |
| PUT    | `/api/radio/tracks/reorder`   | `ids` en el nuevo orden             |
| PUT    | `/api/radio/tracks/{id}`      | `title`, `artist`, `is_active`      |
| DELETE | `/api/radio/tracks/{id}`      | Eliminar pista y archivo            |

## URLs

- Stream: http://localhost:8000/radio.ogg (VLC, navegador, etc.)
- Reproductor web: http://localhost:5173/radio
- Panel: http://localhost:5174/radio
- Administración de Icecast: http://localhost:8000/admin/ (usuario `admin`)

## Variables de entorno (`.env`)

| Variable                  | Por defecto      |
|---------------------------|------------------|
| `ICECAST_SOURCE_PASSWORD` | `hackme`         |
| `ICECAST_ADMIN_PASSWORD`  | `hackme`         |
| `ICECAST_HOSTNAME`        | `localhost`      |
| `RADIO_NAME`              | `Radio Mochila`  |
| `RADIO_DESCRIPTION`       | `Música 24/7`    |
| `RADIO_GENRE`             | `Variado`        |
| `RADIO_MAX_UPLOAD_KB`     | `512000`         |

⚠️ Cambia las contraseñas antes de exponer el puerto 8000 fuera de tu máquina.

## Comandos

- `make radio-import` — importación masiva desde `radio/import/`
- `make radio-sync` — reescribe playlist y estado (p. ej. tras restaurar la base de datos)
- `make radio-logs` — logs de icecast e ices

## Limitaciones

- Safari / iOS no reproducen Ogg Vorbis; el reproductor muestra un aviso. Usa Chrome o Firefox.
- El proxy `/icecast` solo existe en los servidores de desarrollo de Vite; en producción
  habría que añadir un `location /icecast/` equivalente en nginx.
- La conversión ocurre dentro de la petición de subida (≈10 s por cada 8 MB de MP3).
