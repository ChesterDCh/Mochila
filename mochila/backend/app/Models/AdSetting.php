<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdSetting extends Model
{
    protected $fillable = ['enabled', 'default_skip_seconds', 'max_video_seconds'];

    protected $casts = [
        'enabled' => 'boolean',
        'default_skip_seconds' => 'integer',
        'max_video_seconds' => 'integer',
    ];

    /** Los anuncios tienen una sola fila de configuración global. */
    public static function current(): self
    {
        return static::firstOrCreate([], ['enabled' => false, 'default_skip_seconds' => 5, 'max_video_seconds' => 180]);
    }
}
