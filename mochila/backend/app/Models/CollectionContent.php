<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionContent extends Model
{
    protected $fillable = ['collection_id', 'content_id', 'position'];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}