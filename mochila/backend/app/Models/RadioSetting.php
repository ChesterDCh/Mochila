<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RadioSetting extends Model
{
    protected $fillable = ['on_air', 'shuffle'];

    protected $casts = [
        'on_air' => 'boolean',
        'shuffle' => 'boolean',
    ];

    /** La emisora tiene una sola fila de configuración. */
    public static function current(): self
    {
        return static::firstOrCreate([], ['on_air' => true, 'shuffle' => true]);
    }
}
