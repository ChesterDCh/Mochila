<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class MediaFile extends Model
{
    protected $fillable = [
        'content_id',
        'episode_id',
        'song_id',
        'disk',
        'file_path',
        'hls_path',
        'hls_status',
        'file_size',
        'file_format',
        'quality',
        'codec',
        'status',
        'duration',
    ];

    protected $appends = ['url', 'hls_url', 'web_playable'];

    /** Contenedores y códecs que cualquier navegador reproduce sin convertir. */
    private const WEB_CONTAINERS = ['mp4', 'm4v', 'mov', 'webm'];

    private const WEB_VIDEO_CODECS = ['h264', 'vp8', 'vp9', 'av1'];

    private const WEB_AUDIO_CODECS = ['aac', 'mp3', 'opus', 'vorbis'];

    // nginx bloquea el acceso directo a los originales (anti-robot); la ruta
    // en disco no se expone y se reproducen por una URL firmada temporal.
    protected $hidden = ['file_path'];

    /**
     * URL firmada de reproducción del original (GET /api/media-files/{id}/stream).
     * Firma relativa, como las descargas, para no depender del Host con que
     * llega la petición; se completa con APP_URL igual que Storage::url().
     * Los documentos y compactados (disco privado) solo salen por la descarga protegida.
     */
    public function getUrlAttribute(): ?string
    {
        if (! $this->file_path || $this->diskName() !== 'public' || ! $this->id) {
            return null;
        }

        return rtrim(config('app.url'), '/').URL::temporarySignedRoute(
            'media-files.stream',
            // Redondeada a la hora: la URL no cambia en cada petición (el reproductor compara URLs)
            now()->addHours(config('downloads.stream_ttl_hours') + 1)->startOfHour(),
            ['mediaFile' => $this->id],
            absolute: false
        );
    }

    /** Disco donde está el archivo; las consultas con select parcial no traen la columna. */
    public function diskName(): string
    {
        return $this->disk ?? 'public';
    }

    public function storage(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk($this->diskName());
    }

    /** Playlist maestra HLS (calidad adaptativa), solo cuando la transcodificación terminó. */
    public function getHlsUrlAttribute(): ?string
    {
        return $this->hls_path && $this->hls_status === 'completed'
            ? Storage::disk('public')->url($this->hls_path)
            : null;
    }

    /**
     * Si el original se reproduce tal cual en el navegador mientras no hay HLS
     * (un AVI o un MKV no). codec es "video/audio" (p. ej. "h264/aac"), lo
     * guarda la subida; null si no se sabe (subidas anteriores, audio, documentos).
     */
    public function getWebPlayableAttribute(): ?bool
    {
        $format = strtolower((string) $this->file_format);
        if (in_array($format, ['avi', 'mkv'], true)) {
            return false;
        }
        if (! $this->codec) {
            return null;
        }

        [$video, $audio] = array_pad(explode('/', $this->codec, 2), 2, null);

        return in_array($format, self::WEB_CONTAINERS, true)
            && in_array($video, self::WEB_VIDEO_CODECS, true)
            && ($audio === null || in_array($audio, self::WEB_AUDIO_CODECS, true));
    }

    /** Carpeta donde TranscodeToHls deja la playlist maestra y los segmentos de este archivo. */
    public function hlsDirectory(): string
    {
        return dirname($this->file_path).'/hls_'.$this->id;
    }

    /** Borra del disco el video original y su carpeta HLS. */
    public function deleteStoredFiles(): void
    {
        if (! $this->file_path) {
            return;
        }

        $this->storage()->delete($this->file_path);
        if ($this->diskName() === 'public') {
            Storage::disk('public')->deleteDirectory($this->hlsDirectory());
        }
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    public function conversionJobs(): HasMany
    {
        return $this->hasMany(ConversionJob::class);
    }
}
