<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Genre extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'icon_url'];

    /**
     * El panel de administración enlaza por id y el front público por slug
     * (/genero/:slug), así que la misma ruta acepta ambos.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field === null && ctype_digit((string) $value)) {
            return $this->where('id', $value)->first()
                ?? $this->where('slug', $value)->first();
        }

        return $this->where($field ?? 'slug', $value)->first();
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    /**
     * Todos los contenidos que tienen este género (principal o secundario),
     * vía la tabla pivote content_genres.
     */
    public function taggedContents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_genres')->withTimestamps();
    }
}