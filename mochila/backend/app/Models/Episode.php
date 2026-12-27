<?php

namespace App\Models;

use App\Casts\StorageUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Episode extends Model
{
    protected $fillable = ['season_id', 'episode_number', 'title', 'description', 'thumbnail_url', 'duration', 'views_count'];

    protected $casts = [
        'thumbnail_url' => StorageUrl::class,
    ];

    /** Sus media_files y subtitles caen por cascada en la BD, así que los archivos se borran antes. */
    protected static function booted(): void
    {
        static::deleting(fn (Episode $episode) => $episode->deleteStoredFiles());
    }

    public function deleteStoredFiles(): void
    {
        $this->mediaFiles->each->deleteStoredFiles();
        $this->subtitles->each->deleteStoredFiles();

        $disk = Storage::disk('public');
        if ($path = Content::storagePathFromUrl($this->thumbnail_url)) {
            $disk->delete($path);
        }
        foreach (['videos', 'thumbnails', 'subtitles'] as $folder) {
            $disk->deleteDirectory("{$folder}/episode_{$this->id}");
        }
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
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

    public function reactions(): HasMany
    {
        return $this->hasMany(ContentReaction::class);
    }
}
