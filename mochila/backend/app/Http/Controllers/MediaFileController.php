<?php

namespace App\Http\Controllers;

use App\Jobs\TranscodeToHls;
use App\Models\Content;
use App\Models\ContentDownload;
use App\Models\DownloadBasketItem;
use App\Models\Episode;
use App\Models\MediaFile;
use App\Models\Season;
use App\Models\Song;
use App\Services\HlsTranscoderService;
use App\Services\VideoInspectorService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipStream\CompressionMethod;
use ZipStream\ZipStream;

class MediaFileController extends Controller
{
    /** Límite de subida de video en KB (4 GB) — debe coincidir con upload_max_filesize/post_max_size en php.ini y client_max_body_size en nginx. */
    private const MAX_VIDEO_KB = 4194304;

    /** Formatos de pista de música: audio (mp3 y demás) o video musical (va al reproductor de video, con HLS). */
    private const SONG_AUDIO_EXTENSIONS = ['mp3', 'm4a', 'ogg', 'oga', 'wav', 'flac', 'aac', 'opus'];

    private const SONG_VIDEO_EXTENSIONS = ['mp4', 'webm', 'mkv', 'mov', 'm4v'];

    /** Formatos aceptados para documentos y compactados (estos se suben ya protegidos con contraseña). */
    private const DOCUMENT_EXTENSIONS = [
        'document' => ['pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'epub', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp'],
        'archive' => ['zip', 'rar', '7z', 'tar', 'gz', 'tgz'],
    ];

    public function __construct(
        private readonly VideoInspectorService $videoInspector,
        private readonly HlsTranscoderService $transcoder,
    ) {}

    /**
     * Rechaza los videos de más de 480p antes de guardarlos: solo se publican
     * en 480p, 360p, 240p y 144p. También los que ffprobe no puede leer (dañados
     * o sin pista de video): no se podrían convertir a HLS ni reproducir.
     * Devuelve los datos del video (ver HlsTranscoderService::probe()).
     */
    private function ensureAllowedResolution(UploadedFile $file, string $field): array
    {
        $info = $this->transcoder->probe($file->getRealPath());
        $max = HlsTranscoderService::MAX_SOURCE_HEIGHT;

        if (! $info) {
            throw ValidationException::withMessages([
                $field => 'No se pudo leer el video: el archivo está dañado o no contiene una pista de video.',
            ]);
        }

        if ($info['height'] > $max) {
            throw ValidationException::withMessages([
                $field => "El video es de {$info['height']}p y la resolución máxima permitida es {$max}p. Redúcelo a {$max}p o menos antes de subirlo.",
            ]);
        }

        return $info;
    }

    /** Valor de la columna codec: "video/audio" (p. ej. "mpeg4/mp3"), o solo el video si no tiene audio. */
    private function codecLabel(array $info): ?string
    {
        $label = implode('/', array_filter([$info['video_codec'], $info['audio_codec']]));

        return $label !== '' ? mb_substr($label, 0, 50) : null;
    }

    /** Convierte segundos (duración real del video) a minutos redondeados, para los campos duration de Content/Episode. */
    private function secondsToMinutes(?int $seconds): ?int
    {
        return $seconds ? max(1, (int) round($seconds / 60)) : null;
    }

    /** Encola la conversión a HLS multi-calidad; mientras tanto se reproduce el MP4 original. */
    private function queueHlsTranscode(MediaFile $mediaFile): void
    {
        $mediaFile->update(['hls_path' => null, 'hls_status' => 'pending']);
        TranscodeToHls::dispatch($mediaFile);
    }

    /**
     * Listar archivos de media de un contenido
     * GET /api/content/{content}/media-files
     */
    public function getContentMediaFiles(Content $content)
    {
        $mediaFiles = $content->mediaFiles()->get();

        return response()->json([
            'message' => 'Archivos de media obtenidos exitosamente',
            'data' => $mediaFiles,
        ]);
    }

    /**
     * Listar archivos de media de un episodio
     * GET /api/episodes/{episode}/media-files
     */
    public function getEpisodeMediaFiles(Episode $episode)
    {
        $mediaFiles = $episode->mediaFiles()->get();

        return response()->json([
            'message' => 'Archivos de media del episodio obtenidos exitosamente',
            'data' => $mediaFiles,
        ]);
    }

    /**
     * Listar archivos de media de una canción
     * GET /api/tracks/{song}/media-files
     */
    public function getSongMediaFiles(Song $song)
    {
        $mediaFiles = $song->mediaFiles()->get();

        return response()->json([
            'message' => 'Archivos de media de la canción obtenidos exitosamente',
            'data' => $mediaFiles,
        ]);
    }

    /**
     * Ver un archivo de media específico
     * GET /api/media-files/{mediaFile}
     */
    public function show(MediaFile $mediaFile)
    {
        $mediaFile->load(['content', 'episode', 'song']);

        return response()->json([
            'message' => 'Archivo de media obtenido exitosamente',
            'data' => $mediaFile,
        ]);
    }

    /**
     * Generar un enlace temporal para descargar la película (solo usuarios autenticados).
     * GET /api/content/{content}/download
     *
     * El navegador no puede mandar el Bearer token en una descarga nativa, así
     * que devolvemos una URL firmada de corta duración a la que el front navega
     * directamente; así el archivo (hasta 4 GB) se transmite sin pasar por memoria.
     */
    public function downloadLink(Request $request, Content $content)
    {
        $mediaFile = $this->contentMediaFile($content);

        if (! $mediaFile) {
            return response()->json([
                'message' => 'Este contenido no tiene un archivo disponible para descargar',
            ], 404);
        }

        // Se registra aquí (y no al servir el archivo) porque es el único punto
        // donde conocemos al usuario; alimenta GET /api/download-stats.
        ContentDownload::create([
            'user_id' => $request->user()->id,
            'content_id' => $content->id,
            'media_file_id' => $mediaFile->id,
            'file_size' => $mediaFile->file_size,
            'downloaded_at' => now(),
        ]);

        // Firma y URL relativas: detrás del proxy de Vite (changeOrigin) el
        // backend ve Host "nginx", que el navegador no resuelve. Con una ruta
        // relativa el navegador la completa con su propio origen.
        $expiresAt = now()->addMinutes(10);
        $relativeUrl = URL::temporarySignedRoute(
            'media-files.download',
            $expiresAt,
            ['mediaFile' => $mediaFile->id],
            absolute: false
        );

        return response()->json([
            'message' => 'Enlace de descarga generado exitosamente',
            'data' => [
                'url' => $relativeUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'file_size' => $mediaFile->file_size,
                // Compactados: el archivo ya viene protegido, el usuario necesita la contraseña
                'archive_password' => $content->type === 'archive' ? $content->archive_password : null,
            ],
        ]);
    }

    /** Último archivo completado de una película, documento o compactado que sigue en disco. */
    private function contentMediaFile(Content $content): ?MediaFile
    {
        $mediaFile = $content->mediaFiles()
            ->where('status', 'completed')
            ->latest()
            ->first();

        return $mediaFile && $mediaFile->file_path && $mediaFile->storage()->exists($mediaFile->file_path) ? $mediaFile : null;
    }

    /**
     * Descargar el archivo usando el enlace firmado generado por downloadLink().
     * GET /api/media-files/{mediaFile}/download?expires=...&signature=...
     */
    public function download(MediaFile $mediaFile)
    {
        $disk = $mediaFile->storage();
        abort_unless($mediaFile->file_path && $disk->exists($mediaFile->file_path), 404);

        $mediaFile->loadMissing(['content', 'episode.season.series.content', 'song']);
        $episode = $mediaFile->episode;
        $episodeTitle = $episode ? sprintf(
            '%s S%02dE%02d %s',
            $episode->season?->series?->content?->title,
            $episode->season?->season_number,
            $episode->episode_number,
            $episode->title
        ) : null;
        $title = $mediaFile->content?->title ?? $episodeTitle ?? $mediaFile->song?->title ?? 'archivo-'.$mediaFile->id;
        $extension = $mediaFile->file_format ?: pathinfo($mediaFile->file_path, PATHINFO_EXTENSION);

        return $disk->download($mediaFile->file_path, Str::slug($title).'.'.$extension);
    }

    /**
     * Reproducir el original (video o música) con la URL firmada de MediaFile::$url.
     * GET /api/media-files/{mediaFile}/stream?expires=...&signature=...
     *
     * nginx bloquea /storage/ para los originales; aquí se valida la firma y
     * se le devuelve el archivo con X-Accel-Redirect, así nginx lo sirve con
     * soporte de Range (adelantar el video) sin pasar los bytes por PHP.
     */
    public function stream(MediaFile $mediaFile)
    {
        $disk = Storage::disk('public');
        abort_unless($mediaFile->diskName() === 'public' && $mediaFile->file_path && $disk->exists($mediaFile->file_path), 404);

        $mimeType = $disk->mimeType($mediaFile->file_path) ?: 'application/octet-stream';

        // Tests y entornos sin nginx (php artisan serve): se sirve desde PHP
        if (! config('downloads.x_accel')) {
            return $disk->response($mediaFile->file_path, null, ['Content-Type' => $mimeType]);
        }

        return response('', 200, [
            'Content-Type' => $mimeType,
            'X-Accel-Redirect' => '/_protected/public/'.ltrim($mediaFile->file_path, '/'),
        ]);
    }

    /**
     * Último video completado de cada episodio de la temporada que sigue en disco.
     *
     * @return Collection<int, MediaFile>
     */
    private function seasonMediaFiles(Season $season): Collection
    {
        $disk = Storage::disk('public');

        return $season->episodes()
            ->orderBy('episode_number')
            ->with(['mediaFiles' => fn ($query) => $query->where('status', 'completed')->latest()])
            ->get()
            ->map(fn (Episode $episode) => $episode->mediaFiles->first(
                fn (MediaFile $mediaFile) => $mediaFile->file_path && $disk->exists($mediaFile->file_path)
            )?->setRelation('episode', $episode))
            ->filter()
            ->values();
    }

    /**
     * Generar un enlace temporal para descargar una temporada completa en ZIP (solo usuarios autenticados).
     * GET /api/seasons/{season}/download-link
     *
     * Mismo esquema que downloadLink(): los videos de una serie cuelgan de cada
     * episodio, así que se entrega una URL firmada que sirve todos en un ZIP.
     */
    public function seasonDownloadLink(Request $request, Season $season)
    {
        $mediaFiles = $this->seasonMediaFiles($season);

        if ($mediaFiles->isEmpty()) {
            return response()->json([
                'message' => 'Esta temporada no tiene episodios disponibles para descargar',
            ], 404);
        }

        $fileSize = (int) $mediaFiles->sum('file_size');

        ContentDownload::create([
            'user_id' => $request->user()->id,
            'content_id' => $season->series->content_id,
            'media_file_id' => null,
            'file_size' => $fileSize,
            'downloaded_at' => now(),
        ]);

        $expiresAt = now()->addMinutes(10);
        $relativeUrl = URL::temporarySignedRoute(
            'seasons.download',
            $expiresAt,
            ['season' => $season->id],
            absolute: false
        );

        return response()->json([
            'message' => 'Enlace de descarga generado exitosamente',
            'data' => [
                'url' => $relativeUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'file_size' => $fileSize,
            ],
        ]);
    }

    /** Último video completado del episodio que sigue en disco (con la relación episode cargada). */
    private function episodeMediaFile(Episode $episode): ?MediaFile
    {
        $disk = Storage::disk('public');

        return $episode->mediaFiles()
            ->where('status', 'completed')
            ->latest()
            ->get()
            ->first(fn (MediaFile $mediaFile) => $mediaFile->file_path && $disk->exists($mediaFile->file_path))
            ?->setRelation('episode', $episode);
    }

    /**
     * Generar un enlace temporal para descargar un solo episodio (solo usuarios autenticados).
     * GET /api/episodes/{episode}/download-link
     *
     * Reutiliza la descarga firmada de un archivo (media-files.download).
     */
    public function episodeDownloadLink(Request $request, Episode $episode)
    {
        $mediaFile = $this->episodeMediaFile($episode);

        if (! $mediaFile) {
            return response()->json([
                'message' => 'Este episodio no tiene un video disponible para descargar',
            ], 404);
        }

        $episode->loadMissing('season.series');

        ContentDownload::create([
            'user_id' => $request->user()->id,
            'content_id' => $episode->season->series->content_id,
            'media_file_id' => $mediaFile->id,
            'file_size' => $mediaFile->file_size,
            'downloaded_at' => now(),
        ]);

        $expiresAt = now()->addMinutes(10);
        $relativeUrl = URL::temporarySignedRoute(
            'media-files.download',
            $expiresAt,
            ['mediaFile' => $mediaFile->id],
            absolute: false
        );

        return response()->json([
            'message' => 'Enlace de descarga generado exitosamente',
            'data' => [
                'url' => $relativeUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'file_size' => $mediaFile->file_size,
            ],
        ]);
    }

    /**
     * Descargar la temporada en ZIP usando el enlace firmado generado por seasonDownloadLink().
     * GET /api/seasons/{season}/download?expires=...&signature=...
     */
    public function downloadSeason(Season $season)
    {
        $mediaFiles = $this->seasonMediaFiles($season);
        abort_if($mediaFiles->isEmpty(), 404);

        $season->loadMissing('series.content');
        $seriesTitle = $season->series->content?->title ?? 'serie';
        $zipName = Str::slug("{$seriesTitle} temporada {$season->season_number}").'.zip';

        return $this->zipResponse($this->seasonEntries($season, $mediaFiles), $zipName);
    }

    /** @return Collection<string, MediaFile> nombre dentro del ZIP => archivo */
    private function seasonEntries(Season $season, Collection $mediaFiles, string $folder = ''): Collection
    {
        return $mediaFiles->mapWithKeys(fn (MediaFile $mediaFile) => [
            $folder.sprintf(
                'S%02dE%02d - %s.%s',
                $season->season_number,
                $mediaFile->episode->episode_number,
                Str::slug($mediaFile->episode->title),
                $this->fileExtension($mediaFile)
            ) => $mediaFile,
        ]);
    }

    /**
     * Último archivo completado de cada canción del álbum que sigue en disco, en orden de pista.
     *
     * @return Collection<int, MediaFile>
     */
    private function albumMediaFiles(Content $content): Collection
    {
        return $content->songs()
            ->orderBy('track_number')
            ->with(['mediaFiles' => fn ($query) => $query->where('status', 'completed')->latest()])
            ->get()
            ->map(fn (Song $song) => $this->availableSongFile($song)?->setRelation('song', $song))
            ->filter()
            ->values();
    }

    private function availableSongFile(Song $song): ?MediaFile
    {
        return $song->mediaFiles->first(
            fn (MediaFile $mediaFile) => $mediaFile->status === 'completed'
                && $mediaFile->file_path
                && $mediaFile->storage()->exists($mediaFile->file_path)
        );
    }

    /**
     * Generar un enlace temporal para descargar un álbum completo en ZIP (solo usuarios autenticados).
     * GET /api/albums/{content}/download-link
     *
     * Mismo esquema que seasonDownloadLink(): los archivos de un álbum cuelgan
     * de cada canción, así que la URL firmada sirve todas las pistas en un ZIP.
     */
    public function albumDownloadLink(Request $request, Content $content)
    {
        abort_unless(in_array($content->type, ['music', 'album'], true), 404);

        $mediaFiles = $this->albumMediaFiles($content);

        if ($mediaFiles->isEmpty()) {
            return response()->json([
                'message' => 'Este álbum no tiene canciones disponibles para descargar',
            ], 404);
        }

        $fileSize = (int) $mediaFiles->sum('file_size');

        ContentDownload::create([
            'user_id' => $request->user()->id,
            'content_id' => $content->id,
            'media_file_id' => null,
            'file_size' => $fileSize,
            'downloaded_at' => now(),
        ]);

        $expiresAt = now()->addMinutes(10);
        $relativeUrl = URL::temporarySignedRoute(
            'albums.download',
            $expiresAt,
            ['content' => $content->id],
            absolute: false
        );

        return response()->json([
            'message' => 'Enlace de descarga generado exitosamente',
            'data' => [
                'url' => $relativeUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'file_size' => $fileSize,
            ],
        ]);
    }

    /**
     * Descargar el álbum en ZIP usando el enlace firmado generado por albumDownloadLink().
     * GET /api/albums/{content}/download?expires=...&signature=...
     */
    public function downloadAlbum(Content $content)
    {
        $mediaFiles = $this->albumMediaFiles($content);
        abort_if($mediaFiles->isEmpty(), 404);

        return $this->zipResponse($this->albumEntries($mediaFiles), Str::slug($content->title).'.zip');
    }

    /** @return Collection<string, MediaFile> nombre dentro del ZIP => archivo (con la relación song cargada) */
    private function albumEntries(Collection $mediaFiles, string $folder = ''): Collection
    {
        return $mediaFiles->mapWithKeys(fn (MediaFile $mediaFile) => [
            $folder.sprintf(
                '%02d - %s.%s',
                $mediaFile->song->track_number,
                Str::slug($mediaFile->song->title),
                $this->fileExtension($mediaFile)
            ) => $mediaFile,
        ]);
    }

    /**
     * Generar un enlace temporal para descargar una sola canción (solo usuarios autenticados).
     * GET /api/tracks/{song}/download-link
     *
     * Reutiliza la descarga firmada de un archivo (media-files.download).
     */
    public function songDownloadLink(Request $request, Song $song)
    {
        $mediaFile = $this->songMediaFile($song);

        if (! $mediaFile) {
            return response()->json([
                'message' => 'Esta canción no tiene un archivo disponible para descargar',
            ], 404);
        }

        ContentDownload::create([
            'user_id' => $request->user()->id,
            'content_id' => $song->content_id,
            'media_file_id' => $mediaFile->id,
            'file_size' => $mediaFile->file_size,
            'downloaded_at' => now(),
        ]);

        $expiresAt = now()->addMinutes(10);
        $relativeUrl = URL::temporarySignedRoute(
            'media-files.download',
            $expiresAt,
            ['mediaFile' => $mediaFile->id],
            absolute: false
        );

        return response()->json([
            'message' => 'Enlace de descarga generado exitosamente',
            'data' => [
                'url' => $relativeUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'file_size' => $mediaFile->file_size,
            ],
        ]);
    }

    private function songMediaFile(Song $song): ?MediaFile
    {
        $song->load(['mediaFiles' => fn ($query) => $query->where('status', 'completed')->latest()]);

        return $this->availableSongFile($song)?->setRelation('song', $song);
    }

    /**
     * Elementos activos de la cesta del usuario entre los ids pedidos.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, DownloadBasketItem>
     */
    private function basketItems(int $userId, array $ids): Collection
    {
        return DownloadBasketItem::where('user_id', $userId)
            ->whereIn('id', $ids)
            ->whereHas('content', fn ($q) => $q->where('is_active', true))
            ->with(['content', 'song', 'season', 'episode.season'])
            ->oldest()
            ->get();
    }

    /**
     * Archivos de un elemento de la cesta con su nombre dentro del ZIP: cada
     * álbum, canción, temporada o episodio va en una carpeta con el nombre del contenido.
     *
     * @return Collection<string, MediaFile>
     */
    private function basketItemEntries(DownloadBasketItem $item): Collection
    {
        $folder = Str::slug($item->content->title).'/';

        switch ($item->kind) {
            case 'song':
                $mediaFile = $this->songMediaFile($item->song);

                return $mediaFile ? $this->albumEntries(collect([$mediaFile]), $folder) : collect();
            case 'album':
                return $this->albumEntries($this->albumMediaFiles($item->content), $folder);
            case 'season':
                return $this->seasonEntries($item->season, $this->seasonMediaFiles($item->season), $folder);
            case 'episode':
                $mediaFile = $this->episodeMediaFile($item->episode);

                return $mediaFile ? $this->seasonEntries($item->episode->season, collect([$mediaFile]), $folder) : collect();
            default:
                $mediaFile = $this->contentMediaFile($item->content);

                return $mediaFile
                    ? collect([Str::slug($item->content->title).'.'.$this->fileExtension($mediaFile) => $mediaFile])
                    : collect();
        }
    }

    /**
     * Generar un enlace temporal para descargar en un solo ZIP los elementos seleccionados de la cesta.
     * GET /api/users/me/download-basket/download-link?items[]=1&items[]=2
     *
     * Una sola prueba anti-robot para toda la selección; se registra una
     * descarga por cada elemento que tenga archivos.
     */
    public function basketDownloadLink(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1|max:50',
            'items.*' => 'integer|distinct',
        ]);
        $userId = $request->user()->id;

        $selection = $this->basketItems($userId, $validated['items'])
            ->map(fn (DownloadBasketItem $item) => ['item' => $item, 'entries' => $this->basketItemEntries($item)])
            ->filter(fn (array $row) => $row['entries']->isNotEmpty())
            ->values();

        if ($selection->isEmpty()) {
            return response()->json([
                'message' => 'Los elementos seleccionados no tienen archivos disponibles para descargar',
            ], 404);
        }

        foreach ($selection as $row) {
            ContentDownload::create([
                'user_id' => $userId,
                'content_id' => $row['item']->content_id,
                // Un solo archivo (película, documento, canción, episodio): se guarda cuál fue
                'media_file_id' => $row['entries']->count() === 1 && in_array($row['item']->kind, ['content', 'song', 'episode'], true)
                    ? $row['entries']->first()->id
                    : null,
                'file_size' => (int) $row['entries']->sum('file_size'),
                'downloaded_at' => now(),
            ]);
        }

        $expiresAt = now()->addMinutes(10);
        $relativeUrl = URL::temporarySignedRoute(
            'download-basket.download',
            $expiresAt,
            ['user' => $userId, 'items' => $selection->pluck('item.id')->implode(',')],
            absolute: false
        );

        return response()->json([
            'message' => 'Enlace de descarga generado exitosamente',
            'data' => [
                'url' => $relativeUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'file_size' => (int) $selection->sum(fn (array $row) => $row['entries']->sum('file_size')),
                'items_count' => $selection->count(),
                // Compactados: el ZIP los incluye tal cual, el usuario necesita sus contraseñas
                'archive_passwords' => $selection
                    ->pluck('item.content')
                    ->filter(fn (Content $content) => $content->type === 'archive' && $content->archive_password)
                    ->unique('id')
                    ->map(fn (Content $content) => ['title' => $content->title, 'password' => $content->archive_password])
                    ->values(),
            ],
        ]);
    }

    /**
     * Descargar la selección de la cesta en ZIP usando el enlace firmado de basketDownloadLink().
     * GET /api/download-basket/download?user=...&items=1,2&expires=...&signature=...
     */
    public function downloadBasket(Request $request)
    {
        $ids = array_map('intval', explode(',', (string) $request->query('items')));

        $entries = collect();
        foreach ($this->basketItems((int) $request->query('user'), $ids) as $item) {
            // put(): conserva los nombres aunque una canción ya venga en su álbum (se repite el mismo archivo)
            $this->basketItemEntries($item)->each(fn (MediaFile $mediaFile, string $name) => $entries->put($name, $mediaFile));
        }
        abort_if($entries->isEmpty(), 404);

        return $this->zipResponse($entries, 'cesta-de-descargas.zip');
    }

    private function fileExtension(MediaFile $mediaFile): string
    {
        return $mediaFile->file_format ?: pathinfo($mediaFile->file_path, PATHINFO_EXTENSION);
    }

    /**
     * ZIP armado al vuelo sin comprimir (audio y video ya vienen comprimidos):
     * cada archivo se lee del disco por streaming, sin pasar por memoria.
     *
     * @param  Collection<string, MediaFile>  $files  nombre dentro del ZIP => archivo
     */
    private function zipResponse(Collection $files, string $zipName): StreamedResponse
    {
        return new StreamedResponse(function () use ($files) {
            set_time_limit(0);

            $zip = new ZipStream(
                defaultCompressionMethod: CompressionMethod::STORE,
                sendHttpHeaders: false,
                flushOutput: true,
            );

            foreach ($files as $name => $mediaFile) {
                $stream = $mediaFile->storage()->readStream($mediaFile->file_path);
                $zip->addFileFromStream($name, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $zip->finish();
        }, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$zipName.'"',
            // Que nginx no acumule el ZIP en búfer antes de mandarlo
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Subir el archivo de video de una película/contenido
     * POST /api/content/{content}/media-files (multipart/form-data)
     */
    public function storeForContent(Request $request, Content $content)
    {
        // Una película tiene un único video: para cambiarlo se reemplaza (PUT /api/media-files/{mediaFile})
        if ($content->mediaFiles()->exists()) {
            return response()->json([
                'message' => 'Esta película ya tiene un video. Reemplázalo o elimínalo antes de subir otro.',
            ], 409);
        }

        $validated = $request->validate([
            'video' => 'required|file|mimes:mp4,mov,avi,mkv,webm,m4v|max:'.self::MAX_VIDEO_KB,
            'quality' => 'nullable|string|in:144p,240p,360p,480p,original',
        ]);

        $file = $validated['video'];
        $info = $this->ensureAllowedResolution($file, 'video');
        $path = $file->store('videos/content_'.$content->id, 'public');
        $absolutePath = Storage::disk('public')->path($path);

        $duration = $this->videoInspector->getDuration($absolutePath);
        $thumbnailPath = $this->videoInspector->extractThumbnail(
            $absolutePath,
            'thumbnails/content_'.$content->id,
            $duration
        );

        $mediaFile = MediaFile::create([
            'content_id' => $content->id,
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'file_format' => $file->getClientOriginalExtension(),
            'codec' => $this->codecLabel($info),
            'quality' => $validated['quality'] ?? 'original',
            'status' => 'completed',
            'duration' => $duration,
        ]);
        $this->queueHlsTranscode($mediaFile);

        $contentUpdates = [];
        if ($thumbnailPath && ! $content->poster_url) {
            $contentUpdates['poster_url'] = $thumbnailPath;
        }
        if (! $content->duration) {
            $contentUpdates['duration'] = $this->secondsToMinutes($duration);
        }
        if ($contentUpdates) {
            $content->update($contentUpdates);
        }

        return response()->json([
            'message' => 'Video subido exitosamente',
            'data' => $mediaFile,
        ], 201);
    }

    /**
     * Subir el archivo de un documento (PDF, Word…) o de un compactado (ZIP/RAR/7z ya protegido).
     * POST /api/content/{content}/document-file (multipart/form-data con "file")
     *
     * Va al disco privado "local": no tiene URL pública, solo se baja con el
     * enlace protegido (prueba anti-robot + límites). Subir otro lo reemplaza.
     */
    public function storeForDocument(Request $request, Content $content)
    {
        if (! in_array($content->type, ['document', 'archive'], true)) {
            return response()->json([
                'message' => 'Solo los documentos y compactados aceptan este tipo de archivo',
            ], 400);
        }

        $validated = $request->validate([
            'file' => 'required|file|extensions:'
                .implode(',', self::DOCUMENT_EXTENSIONS[$content->type])
                .'|max:'.self::MAX_VIDEO_KB,
        ]);

        $file = $validated['file'];
        $path = $file->store('documents/content_'.$content->id, 'local');

        $content->mediaFiles->each(function (MediaFile $old) {
            $old->deleteStoredFiles();
            $old->delete();
        });

        $mediaFile = MediaFile::create([
            'content_id' => $content->id,
            'disk' => 'local',
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'file_format' => strtolower($file->getClientOriginalExtension()),
            'quality' => 'original',
            'status' => 'completed',
        ]);

        return response()->json([
            'message' => 'Archivo subido exitosamente',
            'data' => $mediaFile,
        ], 201);
    }

    /**
     * Agregar archivo de media a episodio
     * POST /api/episodes/{episode}/media-files (multipart/form-data con "video",
     * o JSON con file_path/file_format ya alojados por otro proceso)
     */
    public function storeForEpisode(Request $request, Episode $episode)
    {
        if ($request->hasFile('video')) {
            $validated = $request->validate([
                'video' => 'required|file|mimes:mp4,mov,avi,mkv,webm,m4v|max:'.self::MAX_VIDEO_KB,
                'quality' => 'nullable|string|in:144p,240p,360p,480p,original',
            ]);

            $file = $validated['video'];
            $info = $this->ensureAllowedResolution($file, 'video');
            $path = $file->store('videos/episode_'.$episode->id, 'public');
            $absolutePath = Storage::disk('public')->path($path);

            $duration = $this->videoInspector->getDuration($absolutePath);
            $thumbnailPath = $this->videoInspector->extractThumbnail(
                $absolutePath,
                'thumbnails/episode_'.$episode->id,
                $duration
            );

            $mediaFile = MediaFile::create([
                'episode_id' => $episode->id,
                'file_path' => $path,
                'file_size' => $file->getSize(),
                'file_format' => $file->getClientOriginalExtension(),
                'codec' => $this->codecLabel($info),
                'quality' => $validated['quality'] ?? 'original',
                'status' => 'completed',
                'duration' => $duration,
            ]);
            $this->queueHlsTranscode($mediaFile);

            $episodeUpdates = [];
            if ($thumbnailPath && ! $episode->thumbnail_url) {
                $episodeUpdates['thumbnail_url'] = $thumbnailPath;
            }
            if (! $episode->duration) {
                $episodeUpdates['duration'] = $this->secondsToMinutes($duration);
            }
            if ($episodeUpdates) {
                $episode->update($episodeUpdates);
            }
        } else {
            $validated = $request->validate([
                'file_path' => 'required|string|max:500',
                'file_size' => 'nullable|integer|min:0',
                'file_format' => 'required|string|max:50',
                'quality' => 'required|string|in:360p,480p,720p,1080p,1440p,2160p,4K,original',
                'codec' => 'nullable|string|max:50',
                'status' => 'nullable|string|in:pending,processing,completed,failed',
                'duration' => 'nullable|integer|min:0',
            ]);

            $validated['episode_id'] = $episode->id;
            $validated['status'] = $validated['status'] ?? 'pending';

            $mediaFile = MediaFile::create($validated);
        }

        return response()->json([
            'message' => 'Archivo de media agregado al episodio exitosamente',
            'data' => $mediaFile,
        ], 201);
    }

    /**
     * Agregar archivo de media a canción
     * POST /api/tracks/{song}/media-files (multipart/form-data con "file",
     * o JSON con file_path/file_format ya alojados por otro proceso)
     */
    public function storeForSong(Request $request, Song $song)
    {
        if ($request->hasFile('file')) {
            $validated = $request->validate(['file' => $this->songFileRules()]);
            $videoInfo = $this->ensureSongVideoResolution($validated['file']);

            $mediaFile = $this->storeSongFile($validated['file'], $song, $videoInfo);
        } else {
            $validated = $request->validate([
                'file_path' => 'required|string|max:500',
                'file_size' => 'nullable|integer|min:0',
                'file_format' => 'required|string|max:50',
                'quality' => 'required|string|in:128kbps,192kbps,256kbps,320kbps,FLAC,original',
                'codec' => 'nullable|string|max:50',
                'status' => 'nullable|string|in:pending,processing,completed,failed',
                'duration' => 'nullable|integer|min:0',
            ]);

            $validated['song_id'] = $song->id;
            $validated['status'] = $validated['status'] ?? 'pending';

            $mediaFile = MediaFile::create($validated);
        }

        return response()->json([
            'message' => 'Archivo de media agregado a la canción exitosamente',
            'data' => $mediaFile,
        ], 201);
    }

    /**
     * Subir una pista (mp3 o video musical) a un álbum: crea la canción y su
     * archivo en una sola petición. El panel sube así, uno a uno, los
     * archivos de una carpeta (carpeta = álbum).
     * POST /api/songs/{content}/tracks/upload
     */
    public function uploadTrack(Request $request, Content $content)
    {
        if ($content->type !== 'album') {
            return response()->json([
                'message' => 'Solo se pueden agregar canciones a álbumes',
            ], 400);
        }

        $validated = $request->validate([
            'file' => $this->songFileRules(),
            'title' => 'nullable|string|max:255',
            'artist' => 'nullable|string|max:255',
            'track_number' => 'nullable|integer|min:1',
        ]);

        $videoInfo = $this->ensureSongVideoResolution($validated['file']);

        $trackNumber = $validated['track_number'] ?? ((int) $content->songs()->max('track_number') + 1);
        if ($content->songs()->where('track_number', $trackNumber)->exists()) {
            return response()->json([
                'message' => 'Ya existe una canción con ese número de track',
            ], 422);
        }

        $file = $validated['file'];
        $song = Song::create([
            'content_id' => $content->id,
            'title' => $validated['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'artist' => $validated['artist'] ?? 'Artista desconocido',
            'track_number' => $trackNumber,
            'views_count' => 0,
        ]);
        $this->storeSongFile($file, $song, $videoInfo);

        return response()->json([
            'message' => 'Pista subida exitosamente',
            'data' => $song->unsetRelation('content')->load('mediaFiles'),
        ], 201);
    }

    private function songFileRules(): string
    {
        return 'required|file|extensions:'
            .implode(',', [...self::SONG_AUDIO_EXTENSIONS, ...self::SONG_VIDEO_EXTENSIONS])
            .'|max:'.self::MAX_VIDEO_KB;
    }

    /**
     * Los videos musicales tienen el mismo tope de resolución que las películas; el audio no se revisa.
     * Devuelve los datos del video, o null si es una pista de audio.
     */
    private function ensureSongVideoResolution(UploadedFile $file): ?array
    {
        if (in_array(strtolower($file->getClientOriginalExtension()), self::SONG_VIDEO_EXTENSIONS, true)) {
            return $this->ensureAllowedResolution($file, 'file');
        }

        return null;
    }

    /** Guarda el archivo de una pista; los videos musicales se convierten a HLS como las películas. */
    private function storeSongFile(UploadedFile $file, Song $song, ?array $videoInfo = null): MediaFile
    {
        $path = $file->store('music/content_'.$song->content_id, 'public');
        $absolutePath = Storage::disk('public')->path($path);
        $extension = strtolower($file->getClientOriginalExtension());
        $isVideo = in_array($extension, self::SONG_VIDEO_EXTENSIONS, true);

        // ffprobe lee la duración igual de un mp3 que de un video
        $duration = $this->videoInspector->getDuration($absolutePath);

        $mediaFile = MediaFile::create([
            'song_id' => $song->id,
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'file_format' => $extension,
            'codec' => $videoInfo ? $this->codecLabel($videoInfo) : null,
            'quality' => 'original',
            'status' => 'completed',
            'duration' => $duration,
        ]);
        if ($isVideo) {
            $this->queueHlsTranscode($mediaFile);
        }

        if ($duration && ! $song->duration) {
            $song->update(['duration' => $duration]);
        }

        // Álbum sin portada: se usa un frame del primer video musical
        $album = $song->content;
        if ($isVideo && $album && ! $album->poster_url) {
            $thumbnailPath = $this->videoInspector->extractThumbnail($absolutePath, 'thumbnails/content_'.$album->id, $duration);
            if ($thumbnailPath) {
                $album->update(['poster_url' => $thumbnailPath]);
            }
        }

        return $mediaFile;
    }

    /**
     * Actualizar archivo de media (metadatos, o reemplazar el video subiendo uno nuevo)
     * PUT /api/media-files/{mediaFile}
     */
    public function update(Request $request, MediaFile $mediaFile)
    {
        $validated = $request->validate([
            'video' => 'sometimes|file|mimes:mp4,mov,avi,mkv,webm,m4v|max:'.self::MAX_VIDEO_KB,
            'quality' => 'sometimes|string',
            'status' => 'sometimes|string|in:pending,processing,completed,failed',
        ]);

        if ($request->hasFile('video')) {
            $info = $this->ensureAllowedResolution($validated['video'], 'video');
            $folder = 'videos/content_'.($mediaFile->content_id ?? $mediaFile->episode_id ?? $mediaFile->song_id);
            $newPath = $validated['video']->store($folder, 'public');
            $oldPath = $mediaFile->file_path;
            $oldHlsDirectory = $oldPath ? $mediaFile->hlsDirectory() : null;
            $absolutePath = Storage::disk('public')->path($newPath);

            $duration = $this->videoInspector->getDuration($absolutePath);
            $thumbnailPath = $this->videoInspector->extractThumbnail(
                $absolutePath,
                'thumbnails/'.str_replace('videos/', '', $folder),
                $duration
            );

            $validated['file_path'] = $newPath;
            $validated['file_size'] = $validated['video']->getSize();
            $validated['file_format'] = $validated['video']->getClientOriginalExtension();
            $validated['codec'] = $this->codecLabel($info);
            $validated['status'] = 'completed';
            $validated['duration'] = $duration;
            unset($validated['video']);

            $mediaFile->update($validated);
            Storage::disk('public')->delete($oldPath);
            if ($oldHlsDirectory) {
                Storage::disk('public')->deleteDirectory($oldHlsDirectory);
            }
            $this->queueHlsTranscode($mediaFile);

            $mediaFile->loadMissing(['content', 'episode']);

            if ($mediaFile->content) {
                $contentUpdates = [];
                if ($thumbnailPath && ! $mediaFile->content->poster_url) {
                    $contentUpdates['poster_url'] = $thumbnailPath;
                }
                if (! $mediaFile->content->duration) {
                    $contentUpdates['duration'] = $this->secondsToMinutes($duration);
                }
                if ($contentUpdates) {
                    $mediaFile->content->update($contentUpdates);
                }
            } elseif ($mediaFile->episode) {
                $episodeUpdates = [];
                if ($thumbnailPath && ! $mediaFile->episode->thumbnail_url) {
                    $episodeUpdates['thumbnail_url'] = $thumbnailPath;
                }
                if (! $mediaFile->episode->duration) {
                    $episodeUpdates['duration'] = $this->secondsToMinutes($duration);
                }
                if ($episodeUpdates) {
                    $mediaFile->episode->update($episodeUpdates);
                }
            }
        } else {
            $mediaFile->update($validated);
        }

        return response()->json([
            'message' => 'Archivo de media actualizado exitosamente',
            'data' => $mediaFile,
        ]);
    }

    /**
     * Eliminar archivo de media
     * DELETE /api/media-files/{mediaFile}
     */
    public function destroy(MediaFile $mediaFile)
    {
        $mediaFile->deleteStoredFiles();
        $mediaFile->delete();

        return response()->json([
            'message' => 'Archivo de media eliminado exitosamente',
        ]);
    }

    /**
     * Volver a encolar la conversión a HLS (p. ej. después de que fallara)
     * POST /api/media-files/{mediaFile}/transcode
     */
    public function retryTranscode(MediaFile $mediaFile)
    {
        $isVideo = ! in_array(strtolower($this->fileExtension($mediaFile)), self::SONG_AUDIO_EXTENSIONS, true);
        if ($mediaFile->diskName() !== 'public' || ! $isVideo
            || ! $mediaFile->file_path || ! Storage::disk('public')->exists($mediaFile->file_path)) {
            return response()->json(['message' => 'Este archivo no es un video que se pueda convertir'], 422);
        }

        if (in_array($mediaFile->hls_status, ['pending', 'processing'], true)) {
            return response()->json(['message' => 'La conversión de este video ya está en curso'], 409);
        }

        $this->queueHlsTranscode($mediaFile);

        return response()->json([
            'message' => 'Conversión encolada',
            'data' => $mediaFile,
        ]);
    }

    /**
     * Actualizar estado de procesamiento
     * PATCH /api/media-files/{mediaFile}/status
     */
    public function updateStatus(Request $request, MediaFile $mediaFile)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:pending,processing,completed,failed',
        ]);

        $mediaFile->update($validated);

        return response()->json([
            'message' => 'Estado actualizado exitosamente',
            'data' => $mediaFile,
        ]);
    }
}
