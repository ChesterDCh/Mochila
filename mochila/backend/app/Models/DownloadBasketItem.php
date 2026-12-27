<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadBasketItem extends Model
{
    protected $fillable = ['user_id', 'content_id', 'song_id', 'season_id', 'episode_id'];

    protected $appends = ['kind', 'download_path'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    /** song | season | episode | album | content (película, documento o compactado) */
    public function getKindAttribute(): string
    {
        return match (true) {
            $this->song_id !== null => 'song',
            $this->season_id !== null => 'season',
            $this->episode_id !== null => 'episode',
            in_array($this->content?->type, ['music', 'album'], true) => 'album',
            default => 'content',
        };
    }

    /** Endpoint (bajo /api) que entrega el enlace firmado de descarga de este elemento. */
    public function getDownloadPathAttribute(): string
    {
        return match ($this->kind) {
            'song' => "/tracks/{$this->song_id}/download-link",
            'season' => "/seasons/{$this->season_id}/download-link",
            'episode' => "/episodes/{$this->episode_id}/download-link",
            'album' => "/albums/{$this->content_id}/download-link",
            default => "/content/{$this->content_id}/download",
        };
    }
}
