<?php

namespace App\Models;

use App\Casts\StorageUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collection extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'content_types',
        'description',
        'image_url',
        'banner_url',
        'user_id',
        'is_active',
        'position',
        'views_count',
    ];

    protected $casts = [
        'content_types' => 'array',
        'is_active' => 'boolean',
        'views_count' => 'integer',
        'image_url' => StorageUrl::class,
        'banner_url' => StorageUrl::class,
    ];

    // Relaciones
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(CollectionVisit::class);
    }

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'collection_contents')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('collection_contents.position');
    }

    public function collectionContents(): HasMany
    {
        return $this->hasMany(CollectionContent::class);
    }

    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collection_collaborators')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function collaboratorRecords(): HasMany
    {
        return $this->hasMany(CollectionCollaborator::class);
    }

    // Helpers
    public function isOwner(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function isEditor(User $user): bool
    {
        return $this->isOwner($user) || 
            $this->collaborators()->wherePivot('user_id', $user->id)->wherePivot('role', 'editor')->exists();
    }

    public function isViewer(User $user): bool
    {
        return $this->isOwner($user) || 
            $this->collaborators()->where('users.id', $user->id)->exists();
    }

    public function canUserEdit(User $user): bool
    {
        // El administrador gestiona todas las colecciones, aunque no sea su dueño
        return $user->hasRole('administrador') || $this->isEditor($user);
    }

    public function canUserView(User $user): bool
    {
        return $this->isViewer($user);
    }
}