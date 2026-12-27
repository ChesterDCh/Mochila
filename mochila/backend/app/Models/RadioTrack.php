<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RadioTrack extends Model
{
    protected $fillable = [
        'title',
        'artist',
        'filename',
        'original_name',
        'duration',
        'file_size',
        'position',
        'is_active',
    ];

    protected $casts = [
        'duration' => 'integer',
        'file_size' => 'integer',
        'position' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /** Ruta relativa dentro del disco "radio". */
    public function storagePath(): string
    {
        return 'music/'.$this->filename;
    }
}
