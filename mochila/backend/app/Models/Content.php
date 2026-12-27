<?php

namespace App\Models;

use App\Casts\StorageUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Content extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'type',
        'description',
        'poster_url',
        'backdrop_url',
        'genre_id',
        'release_year',
        'duration',
        'rating',
        'views_count',
        'user_id',
        'is_active',
        'ads_enabled',
        'ad_id',
        'archive_password',
    ];

    protected $casts = [
        'genre_id' => 'integer',
        'is_active' => 'boolean',
        'ads_enabled' => 'boolean',
        'rating' => 'float',
        'views_count' => 'integer',
        'poster_url' => StorageUrl::class,
        'backdrop_url' => StorageUrl::class,
    ];

    /**
     * Al eliminar contenido (también con soft delete) se borran del disco los
     * archivos subidos. Las filas se conservan porque las estadísticas de
     * reproducciones y descargas consultan el contenido con withTrashed().
     */
    protected static function booted(): void
    {
        static::deleted(fn (Content $content) => $content->deleteStoredFiles());
    }

    /** Borra del disco público los videos, subtítulos e imágenes de este contenido. */
    public function deleteStoredFiles(): void
    {
        $this->mediaFiles->each->deleteStoredFiles();
        $this->subtitles->each->deleteStoredFiles();
        $this->songs->each(fn (Song $song) => $song->mediaFiles->each->deleteStoredFiles());
        $this->series?->seasons->each(fn (Season $season) => $season->episodes->each->deleteStoredFiles());

        $disk = Storage::disk('public');
        foreach ([$this->poster_url, $this->backdrop_url] as $url) {
            if ($path = self::storagePathFromUrl($url)) {
                $disk->delete($path);
            }
        }
        foreach (['videos', 'thumbnails', 'subtitles', 'music'] as $folder) {
            $disk->deleteDirectory("{$folder}/content_{$this->id}");
        }
        // Documentos y compactados viven en el disco privado
        Storage::disk('local')->deleteDirectory("documents/content_{$this->id}");
    }

    /**
     * Las imágenes se leen como URL absoluta (cast StorageUrl); devuelve la
     * ruta relativa al disco público, o null si la URL apunta fuera de él.
     * Acepta también la ruta tal como se guarda en la BD.
     */
    public static function storagePathFromUrl(?string $url): ?string
    {
        $url = StorageUrl::toUrl($url);
        $path = $url ? parse_url($url, PHP_URL_PATH) : null;

        return $path && str_starts_with($path, '/storage/') ? substr($path, strlen('/storage/')) : null;
    }

    /**
     * El panel de administración enlaza por id y el front público por slug
     * (/contenido/:slug), así que la misma ruta acepta ambos.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field === null && ctype_digit((string) $value)) {
            return $this->where('id', $value)->first()
                ?? $this->where('slug', $value)->first();
        }

        return $this->where($field ?? 'slug', $value)->first();
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    /** Anuncio fijo de este contenido (null = rota entre los activos). */
    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'content_genres')->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Nombre de quien creó el elemento, para mostrar en el panel de
     * administración. No se agrega automáticamente al JSON (no está en
     * $appends): cada controlador decide con ->append('created_by') dónde
     * exponerlo, para no filtrar esta información en endpoints públicos.
     */
    public function getCreatedByAttribute(): ?string
    {
        return $this->creator?->name;
    }

    public function series(): HasOne
    {
        return $this->hasOne(Series::class);
    }

    public function mediaFiles(): HasMany
    {
        return $this->hasMany(MediaFile::class);
    }

    public function subtitles(): HasMany
    {
        return $this->hasMany(Subtitle::class);
    }

    public function watchHistory(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(ContentReaction::class);
    }

    public function songs(): HasMany
    {
        return $this->hasMany(Song::class);
    }

    public function playlistItems(): HasMany
    {
        return $this->hasMany(PlaylistItem::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class, 'collection_contents')
            ->withPivot('position')
            ->withTimestamps();
    }
}
