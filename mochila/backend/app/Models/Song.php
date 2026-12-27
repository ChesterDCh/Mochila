<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Song extends Model
{
    protected $fillable = ['content_id', 'title', 'artist', 'track_number', 'duration', 'views_count'];

    protected static function booted(): void
    {
        static::deleting(fn (Song $song) => $song->mediaFiles->each->deleteStoredFiles());
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function mediaFiles(): HasMany
    {
        return $this->hasMany(MediaFile::class);
    }

    public function watchHistory(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class, 'playlist_songs')->withPivot('position');
    }
}
