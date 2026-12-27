<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CollectionStatsController;
use App\Http\Controllers\CollectionVisitController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\ContentReactionController;
use App\Http\Controllers\DiskUsageController;
use App\Http\Controllers\DownloadBasketController;
use App\Http\Controllers\DownloadChallengeController;
use App\Http\Controllers\DownloadStatsController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\MediaFileController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PlaybackController;
use App\Http\Controllers\PlaybackStatsController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\RadioController;
use App\Http\Controllers\RadioStatsController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SongController;
use App\Http\Controllers\SubtitleController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Rutas públicas (sin autenticación)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // ¿Olvidaste tu contraseña? (ver PasswordResetController)
    Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');

    // Registro / inicio de sesión con Google o Facebook (ver SocialAuthController)
    Route::get('/social/providers', [SocialAuthController::class, 'providers']);
    Route::get('/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->whereIn('provider', SocialAuthController::PROVIDERS);
    Route::post('/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->whereIn('provider', SocialAuthController::PROVIDERS)
        ->middleware('throttle:10,1');
});

// Colecciones públicas: la portada del front las muestra a cualquier
// visitante, esté o no logueado, así que no pueden vivir dentro del grupo
// auth:sanctum (que devuelve 500 en invitados por no existir la ruta "login").
Route::prefix('collections')->group(function () {
    Route::get('/', [CollectionController::class, 'index']);
    // :slug (no el {collection} genérico por id que usan las rutas de admin
    // más abajo) porque el front público navega a /coleccion/:slug.
    Route::get('/{collection:slug}', [CollectionController::class, 'show']);
    // Contador de visitas: lo llama la página pública de la colección (no el
    // GET de arriba, que también usa el panel y no debe sumar visitas)
    Route::post('/{collection:slug}/visit', [CollectionVisitController::class, 'visit'])
        ->middleware('throttle:60,1');
});

// Catálogo público: el front (portada, listados, fichas, búsqueda) se navega
// sin sesión. Las rutas aceptan id (panel) o slug (front) — ver
// Content::resolveRouteBinding. Los controladores leen al usuario con
// $request->user('sanctum') para personalizar si el visitante manda token.
Route::get('/catalog', [ContentController::class, 'catalog']);
Route::get('/content/{content}', [ContentController::class, 'show']);
Route::get('/content/{content}/comments', [CommentController::class, 'index']);
Route::get('/content/{content}/reactions', [ContentReactionController::class, 'show']);
// Anuncio pre-roll del reproductor y sus métricas (impresiones y clics)
Route::get('/content/{content}/ad', [AdController::class, 'forContent']);
Route::post('/ads/{ad}/impression', [AdController::class, 'impression'])->whereNumber('ad')->middleware('throttle:60,1');
Route::post('/ads/{ad}/click', [AdController::class, 'click'])->whereNumber('ad')->middleware('throttle:60,1');
Route::get('/genres', [GenreController::class, 'index']);
Route::get('/genres/{genre}', [GenreController::class, 'show']);
Route::get('/genres/{genre}/content', [GenreController::class, 'getContent']);
Route::get('/series', [SeriesController::class, 'index']);
Route::get('/series/{content}', [SeriesController::class, 'show']);
Route::get('/songs', [SongController::class, 'index']);
Route::get('/songs/{content}', [SongController::class, 'show']);
// whereNumber: que /playlists/my-playlists siga llegando a su ruta autenticada
Route::get('/playlists/{playlist}', [PlaylistController::class, 'show'])->whereNumber('playlist');

// Chatbot del front: si no encuentra respuesta, el visitante (logueado o no)
// puede mandar su consulta por correo al buzón de soporte
Route::post('/support/contact', [SupportController::class, 'contact'])
    ->middleware('throttle:5,1');

// Descarga de video: la autenticación se comprueba al generar el enlace
// (GET /content/{content}/download, más abajo); aquí basta con la firma
// temporal porque el navegador descarga sin poder mandar el Bearer token.
Route::get('/media-files/{mediaFile}/download', [MediaFileController::class, 'download'])
    ->middleware('signed:relative')
    ->name('media-files.download');
Route::get('/seasons/{season}/download', [MediaFileController::class, 'downloadSeason'])
    ->middleware('signed:relative')
    ->name('seasons.download');
Route::get('/albums/{content}/download', [MediaFileController::class, 'downloadAlbum'])
    ->middleware('signed:relative')
    ->name('albums.download');
Route::get('/download-basket/download', [MediaFileController::class, 'downloadBasket'])
    ->middleware('signed:relative')
    ->name('download-basket.download');
// Reproducción de los originales (videos y música): nginx bloquea su acceso
// directo en /storage/, así que se piden con la URL firmada de MediaFile::$url
Route::get('/media-files/{mediaFile}/stream', [MediaFileController::class, 'stream'])
    ->middleware(['signed:relative', 'throttle:600,1'])
    ->name('media-files.stream');

// Rutas protegidas (requieren autenticación)
Route::middleware('auth:sanctum')->group(function () {
    // Rutas de autenticación
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });

    // Rutas de usuarios
    Route::prefix('users')->group(function () {
        // Biblioteca propia (antes de /{user} para que "me" no se tome como id)
        Route::get('/me/favorites', [FavoriteController::class, 'index']);
        Route::get('/me/watch-history', [PlaybackController::class, 'history']);
        // Cesta de descargas: guardar contenidos, canciones o temporadas para bajarlos después
        Route::get('/me/download-basket', [DownloadBasketController::class, 'index']);
        Route::post('/me/download-basket', [DownloadBasketController::class, 'store']);
        // Varios elementos seleccionados en un solo ZIP (mismas protecciones que cualquier descarga)
        Route::get('/me/download-basket/download-link', [MediaFileController::class, 'basketDownloadLink'])
            ->middleware(['throttle:downloads', 'pow']);
        Route::delete('/me/download-basket/{item}', [DownloadBasketController::class, 'destroy'])->whereNumber('item');
        Route::get('/', [UserController::class, 'index']);                    // Listar usuarios (Admin)
        Route::post('/', [UserController::class, 'store']);                  // Crear usuario (Admin)
        Route::put('/profile/update', [UserController::class, 'updateProfile']); // Editar perfil propio
        Route::put('/profile/password', [UserController::class, 'updatePassword']); // Cambiar contraseña propia
        Route::delete('/account/delete', [UserController::class, 'deleteAccount']); // Eliminar cuenta
        Route::get('/{user}', [UserController::class, 'show']);              // Ver usuario (Admin)
        Route::put('/{user}', [UserController::class, 'update']);            // Editar usuario (Admin)
        Route::delete('/{user}', [UserController::class, 'destroy']);        // Eliminar usuario (Admin)
        Route::post('/{user}/reset-password', [UserController::class, 'resetPassword']); // Enviar enlace de reset (Admin)
        Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus']); // Bloquear usuario (Admin)
    });

    // Rutas solo para Administrador
    Route::middleware('role:administrador')->group(function () {
        Route::get('/admin/usuarios', function (Request $request) {
            return response()->json(['message' => 'Panel de Administrador']);
        });

        // Bitácora de actividad del panel: solo el administrador puede verla
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);

        // Estadísticas de reproducción para el dashboard del panel
        Route::get('/playback-stats', [PlaybackStatsController::class, 'index']);
        Route::get('/playback-stats/sessions', [PlaybackStatsController::class, 'sessions']);
        Route::get('/collection-stats', [CollectionStatsController::class, 'index']);
        Route::get('/download-stats', [DownloadStatsController::class, 'index']);
        Route::get('/download-stats/downloads', [DownloadStatsController::class, 'downloads']);
        Route::get('/radio-stats', [RadioStatsController::class, 'index']);
    });

    // Rutas para Administrador y Moderador
    Route::middleware('role:administrador|moderador')->group(function () {
        // Moderación de comentarios
        Route::get('/moderacion/comentarios', [CommentController::class, 'moderationIndex']);
        Route::patch('/comments/{comment}/approve', [CommentController::class, 'approve']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

        // Ocupación del disco (NAS) frente a LIMIT_DISK
        Route::get('/disk-usage', [DiskUsageController::class, 'index']);
    });

    // ============================================
    // RUTAS DE COLECCIONES
    // ============================================
    Route::prefix('collections')->group(function () {
        // Mis colecciones
        Route::get('/my-collections', [CollectionController::class, 'myCollections']);

        // Admin/Moderador - Crear, editar, eliminar
        Route::middleware('role:administrador|moderador')->group(function () {
            Route::post('/', [CollectionController::class, 'store']);
            Route::put('/{collection}', [CollectionController::class, 'update']);
            Route::delete('/{collection}', [CollectionController::class, 'destroy']);

            // Gestionar contenido
            Route::post('/{collection}/add-content', [CollectionController::class, 'addContent']);
            Route::delete('/{collection}/remove-content/{content}', [CollectionController::class, 'removeContent']);
            Route::put('/{collection}/reorder-content', [CollectionController::class, 'reorderContent']);

            // Gestionar colaboradores
            Route::post('/{collection}/assign-collaborator', [CollectionController::class, 'assignCollaborator']);
            Route::put('/{collection}/update-collaborator/{user}', [CollectionController::class, 'updateCollaborator']);
            Route::delete('/{collection}/remove-collaborator/{user}', [CollectionController::class, 'removeCollaborator']);
            Route::get('/{collection}/collaborators', [CollectionController::class, 'getCollaborators']);
        });
    });

    // ============================================
    // RUTAS DE CONTENIDO
    // ============================================
    Route::prefix('content')->group(function () {
        // Mi contenido (usuario autenticado)
        Route::get('/my-content', [ContentController::class, 'myContent']);

        // Valoraciones por estrellas (cualquier usuario autenticado)
        Route::post('/{content}/ratings', [RatingController::class, 'store']);
        Route::get('/{content}/ratings/me', [RatingController::class, 'myRating']);
        Route::delete('/{content}/ratings', [RatingController::class, 'destroy']);

        // Comentarios (el listado de aprobados es público, arriba; cualquier usuario autenticado puede comentar)
        Route::post('/{content}/comments', [CommentController::class, 'store']);

        // Me gusta / No me gusta
        Route::post('/{content}/reactions', [ContentReactionController::class, 'store']);

        // Favoritos: marca o desmarca
        Route::post('/{content}/favorite', [FavoriteController::class, 'toggle']);

        // Admin/Moderador - Listar todo, crear, editar, eliminar
        Route::middleware('role:administrador|moderador')->group(function () {
            Route::get('/', [ContentController::class, 'index']);
            Route::post('/', [ContentController::class, 'store']);
            Route::put('/{content}', [ContentController::class, 'update']);
            Route::delete('/{content}', [ContentController::class, 'destroy']);
        });
    });

    // Ver contenido de un usuario específico
    Route::get('/users/{user}/content', [ContentController::class, 'userContent']);

    // ============================================
    // RUTAS DE GÉNEROS (GET público, resto Admin/Moderador)
    // ============================================
    Route::prefix('genres')->group(function () {
        // Las consultas (GET) son públicas, arriba

        // Solo Admin/Moderador
        Route::middleware('role:administrador|moderador')->group(function () {
            Route::post('/', [GenreController::class, 'store']);
            Route::put('/{genre}', [GenreController::class, 'update']);
            Route::delete('/{genre}', [GenreController::class, 'destroy']);
        });
    });

    // ============================================
    // RUTAS DE SERIES, TEMPORADAS Y EPISODIOS
    // ============================================
    Route::prefix('series')->group(function () {
        // Las consultas (GET) son públicas, arriba

        // Solo Admin/Moderador
        Route::middleware('role:administrador|moderador')->group(function () {
            Route::post('/', [SeriesController::class, 'store']);
            Route::put('/{content}', [SeriesController::class, 'update']);
            Route::delete('/{content}', [SeriesController::class, 'destroy']);
            Route::post('/{content}/seasons', [SeriesController::class, 'addSeason']);
        });
    });

    // Temporadas - Solo Admin/Moderador
    Route::prefix('seasons')->middleware('role:administrador|moderador')->group(function () {
        Route::put('/{season}', [SeriesController::class, 'updateSeason']);
        Route::delete('/{season}', [SeriesController::class, 'destroySeason']);
        Route::post('/{season}/episodes', [SeriesController::class, 'addEpisode']);
    });

    // Episodios - Solo Admin/Moderador
    Route::prefix('episodes')->middleware('role:administrador|moderador')->group(function () {
        Route::put('/{episode}', [SeriesController::class, 'updateEpisode']);
        Route::delete('/{episode}', [SeriesController::class, 'destroyEpisode']);
    });

    // ============================================
    // RUTAS DE MÚSICA Y CANCIONES
    // ============================================
    Route::prefix('songs')->group(function () {
        // Las consultas (GET) son públicas, arriba

        // Solo Admin/Moderador
        Route::middleware('role:administrador|moderador')->group(function () {
            Route::post('/', [SongController::class, 'store']);
            Route::put('/{content}', [SongController::class, 'update']);
            Route::delete('/{content}', [SongController::class, 'destroy']);
            Route::post('/{content}/tracks', [SongController::class, 'addTrack']);
            // Subir una pista (mp3 o video musical) creando la canción y su archivo
            Route::post('/{content}/tracks/upload', [MediaFileController::class, 'uploadTrack']);
        });
    });

    // Tracks - Solo Admin/Moderador
    Route::prefix('tracks')->middleware('role:administrador|moderador')->group(function () {
        Route::put('/{song}', [SongController::class, 'updateTrack']);
        Route::delete('/{song}', [SongController::class, 'destroyTrack']);
    });

    // ============================================
    // RUTAS DE ARCHIVOS DE MEDIA - Solo Admin/Moderador
    // ============================================
    // Consultar archivos de media (GET) - Público para usuarios autenticados
    Route::get('/content/{content}/media-files', [MediaFileController::class, 'getContentMediaFiles']);
    Route::get('/episodes/{episode}/media-files', [MediaFileController::class, 'getEpisodeMediaFiles']);
    Route::get('/tracks/{song}/media-files', [MediaFileController::class, 'getSongMediaFiles']);
    Route::get('/media-files/{mediaFile}', [MediaFileController::class, 'show']);
    // Anti-robot: el front resuelve este desafío y manda la solución en X-Pow-Solution
    Route::get('/downloads/challenge', [DownloadChallengeController::class, 'challenge'])->middleware('throttle:30,1');
    // Descargar película, álbum, documento o compactado - cualquier usuario autenticado
    // que pase la prueba anti-robot (devuelve un enlace firmado temporal)
    Route::get('/content/{content}/download', [MediaFileController::class, 'downloadLink'])
        ->middleware(['throttle:downloads', 'pow']);
    // Descargar una temporada de una serie en ZIP - mismas protecciones
    Route::get('/seasons/{season}/download-link', [MediaFileController::class, 'seasonDownloadLink'])
        ->middleware(['throttle:downloads', 'pow']);
    // Descargar un solo episodio - mismas protecciones
    Route::get('/episodes/{episode}/download-link', [MediaFileController::class, 'episodeDownloadLink'])
        ->middleware(['throttle:downloads', 'pow']);
    // Descargar un álbum completo en ZIP o una sola canción - mismas protecciones
    Route::get('/albums/{content}/download-link', [MediaFileController::class, 'albumDownloadLink'])
        ->middleware(['throttle:downloads', 'pow']);
    Route::get('/tracks/{song}/download-link', [MediaFileController::class, 'songDownloadLink'])
        ->middleware(['throttle:downloads', 'pow']);

    // Gestión de archivos de media - Solo Admin/Moderador
    Route::middleware('role:administrador|moderador')->group(function () {
        Route::post('/content/{content}/media-files', [MediaFileController::class, 'storeForContent']);
        // Documentos y compactados (disco privado)
        Route::post('/content/{content}/document-file', [MediaFileController::class, 'storeForDocument']);
        Route::get('/downloads/config', [DownloadChallengeController::class, 'config']);
        Route::post('/episodes/{episode}/media-files', [MediaFileController::class, 'storeForEpisode']);
        Route::post('/tracks/{song}/media-files', [MediaFileController::class, 'storeForSong']);

        Route::prefix('media-files')->group(function () {
            Route::put('/{mediaFile}', [MediaFileController::class, 'update']);
            Route::delete('/{mediaFile}', [MediaFileController::class, 'destroy']);
            Route::patch('/{mediaFile}/status', [MediaFileController::class, 'updateStatus']);
            Route::post('/{mediaFile}/transcode', [MediaFileController::class, 'retryTranscode']);
        });
    });

    // ============================================
    // RUTAS DE SUBTÍTULOS
    // ============================================
    // Consultar subtítulos (GET) - Público para usuarios autenticados
    Route::get('/content/{content}/subtitles', [SubtitleController::class, 'getContentSubtitles']);
    Route::get('/episodes/{episode}/subtitles', [SubtitleController::class, 'getEpisodeSubtitles']);
    Route::get('/subtitles/{subtitle}', [SubtitleController::class, 'show']);

    // Gestión de subtítulos - Solo Admin/Moderador
    Route::middleware('role:administrador|moderador')->group(function () {
        Route::post('/content/{content}/subtitles', [SubtitleController::class, 'storeForContent']);
        Route::post('/episodes/{episode}/subtitles', [SubtitleController::class, 'storeForEpisode']);

        Route::prefix('subtitles')->group(function () {
            Route::put('/{subtitle}', [SubtitleController::class, 'update']);
            Route::delete('/{subtitle}', [SubtitleController::class, 'destroy']);
            Route::patch('/{subtitle}/set-default', [SubtitleController::class, 'setDefault']);
        });
    });

    // ============================================
    // RUTAS DE PLAYLISTS - Todos los usuarios autenticados
    // ============================================
    Route::prefix('playlists')->group(function () {
        // Consultas públicas
        Route::get('/', [PlaylistController::class, 'index']);
        Route::get('/my-playlists', [PlaylistController::class, 'myPlaylists']);
        // GET /{playlist} es público (arriba)

        // Gestión de playlists - Cualquier usuario autenticado
        Route::post('/', [PlaylistController::class, 'store']);
        Route::put('/{playlist}', [PlaylistController::class, 'update']);
        Route::delete('/{playlist}', [PlaylistController::class, 'destroy']);
        Route::post('/{playlist}/add-content', [PlaylistController::class, 'addContent']);
        Route::delete('/{playlist}/remove-content/{content}', [PlaylistController::class, 'removeContent']);
        Route::put('/{playlist}/reorder', [PlaylistController::class, 'reorder']);
        // Playlists de música (kind = music): guardan canciones
        Route::post('/{playlist}/songs', [PlaylistController::class, 'addSong']);
        Route::delete('/{playlist}/songs/{song}', [PlaylistController::class, 'removeSong']);
        Route::put('/{playlist}/songs/reorder', [PlaylistController::class, 'reorderSongs']);
    });

    // ============================================
    // RUTAS DE RADIO EN VIVO - Solo Admin/Moderador
    // ============================================
    // Gestiona las pistas y el estado de la emisora Icecast2/ices2
    Route::prefix('radio')->middleware('role:administrador|moderador')->group(function () {
        Route::get('/status', [RadioController::class, 'status']);
        Route::put('/settings', [RadioController::class, 'updateSettings']);
        Route::post('/skip', [RadioController::class, 'skip']);
        Route::get('/tracks', [RadioController::class, 'index']);
        Route::post('/tracks', [RadioController::class, 'store']);
        // Antes de /tracks/{radioTrack} para que "reorder" no se tome como id
        Route::put('/tracks/reorder', [RadioController::class, 'reorder']);
        Route::put('/tracks/{radioTrack}', [RadioController::class, 'update']);
        Route::delete('/tracks/{radioTrack}', [RadioController::class, 'destroy']);
    });

    // ============================================
    // RUTAS DE ANUNCIOS - Solo Admin/Moderador
    // ============================================
    // Anuncios pre-roll de los videos y su activación global
    Route::prefix('ads')->middleware('role:administrador')->group(function () {
        // Antes de /{ad} para que "settings" no se tome como id
        Route::get('/settings', [AdController::class, 'settings']);
        Route::put('/settings', [AdController::class, 'updateSettings']);
        Route::get('/', [AdController::class, 'index']);
        Route::post('/', [AdController::class, 'store']);
        Route::get('/{ad}', [AdController::class, 'show']);
        Route::put('/{ad}', [AdController::class, 'update']);
        Route::delete('/{ad}', [AdController::class, 'destroy']);
    });

    // ============================================
    // RUTAS DE REPRODUCCIÓN - Todos los usuarios autenticados
    // ============================================
    // El reproductor registra cada reproducción para las estadísticas del panel
    Route::prefix('playback')->group(function () {
        Route::post('/start', [PlaybackController::class, 'start']);
        Route::put('/{playbackSession}', [PlaybackController::class, 'progress']);
    });

    // Rutas para todos los usuarios autenticados
    Route::get('/user/perfil', function (Request $request) {
        return response()->json(['user' => $request->user()]);
    });
});
