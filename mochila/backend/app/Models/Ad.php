<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Ad extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'media_type',
        'media_path',
        'duration_seconds',
        'target_url',
        'cta_label',
        'skip_after_seconds',
        'display_seconds',
        'starts_at',
        'ends_at',
        'is_active',
        'user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'skip_after_seconds' => 'integer',
        'display_seconds' => 'integer',
        'duration_seconds' => 'integer',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected $appends = ['media_url'];

    protected $hidden = ['media_path'];

    /** Al eliminar el anuncio se borra del disco su video o imagen. */
    protected static function booted(): void
    {
        static::deleted(fn (Ad $ad) => $ad->deleteStoredFile());
    }

    public function getMediaUrlAttribute(): ?string
    {
        return $this->media_path ? Storage::disk('public')->url($this->media_path) : null;
    }

    public function deleteStoredFile(): void
    {
        if ($this->media_path) {
            Storage::disk('public')->delete($this->media_path);
        }
    }

    /** Anuncios activos y dentro de su periodo de vigencia. */
    public function scopeServable(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }
}
