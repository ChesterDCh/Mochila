<?php

namespace App\Models;

use App\Casts\StorageUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Season extends Model
{
    protected $fillable = ['series_id', 'season_number', 'title', 'description', 'poster_url'];

    protected $casts = [
        'poster_url' => StorageUrl::class,
    ];

    /** Los episodios caen por cascada en la BD; se eliminan uno a uno para borrar sus archivos. */
    protected static function booted(): void
    {
        static::deleting(fn (Season $season) => $season->episodes->each->delete());
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class);
    }
}
