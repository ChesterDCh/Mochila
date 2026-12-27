<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentReaction extends Model
{
    protected $fillable = ['user_id', 'content_id', 'episode_id', 'type'];

    /** episode_key replica episode_id (0 = sin episodio) para el índice único */
    protected static function booted(): void
    {
        static::saving(fn (ContentReaction $reaction) => $reaction->episode_key = $reaction->episode_id ?? 0);
    }

    /**
     * withCount de "Me gusta" / "No me gusta" para Content o Episode:
     * ->withCount(ContentReaction::counts()) añade likes_count y dislikes_count
     */
    public static function counts(): array
    {
        return [
            'reactions as likes_count' => fn ($q) => $q->where('type', 'like'),
            'reactions as dislikes_count' => fn ($q) => $q->where('type', 'dislike'),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }
}
