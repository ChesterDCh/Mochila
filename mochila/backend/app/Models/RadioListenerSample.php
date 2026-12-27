<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadioListenerSample extends Model
{
    // radio:sample corre cada minuto: cada muestra representa 60 s de emisión
    public const INTERVAL_SECONDS = 60;

    public $timestamps = false;

    protected $fillable = [
        'sampled_at',
        'listeners',
        'radio_track_id',
        'title',
    ];

    protected $casts = [
        'sampled_at' => 'datetime',
        'listeners' => 'integer',
    ];

    public function track(): BelongsTo
    {
        return $this->belongsTo(RadioTrack::class, 'radio_track_id');
    }
}
