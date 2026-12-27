<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaybackSession extends Model
{
    protected $fillable = [
        'user_id',
        'content_id',
        'episode_id',
        'song_id',
        'seconds_watched',
        'last_position',
        'completed',
        'started_at',
    ];

    protected $casts = [
        'completed' => 'boolean',
        'seconds_watched' => 'integer',
        'last_position' => 'integer',
        'started_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class)->withTrashed();
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }
}
