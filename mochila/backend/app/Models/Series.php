<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Series extends Model
{
    protected $fillable = ['content_id', 'total_seasons', 'total_episodes'];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class);
    }
}