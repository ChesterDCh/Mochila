<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\Content;

/**
 * Cada contenido pertenece a una sola colección, elegida al subirlo (en las
 * series se elige en la serie, no por episodio). Lo usan el alta/edición de
 * contenido y álbumes y el "Agregar contenido" del panel de colecciones.
 * Se puede elegir cualquier colección: si no tenía la sección del tipo
 * (content_types), se le agrega para que aparezca también en esa sección.
 */
class CollectionAssignmentService
{
    /** Sección de colección (content_types) a la que corresponde cada tipo de contenido. */
    public static function sectionFor(string $contentType): string
    {
        return in_array($contentType, ['album', 'music'], true) ? 'music' : $contentType;
    }

    /** Agrega a la colección la sección del tipo si le faltaba (sin tipos = mixta, admite todo). */
    private function includeSection(Collection $collection, string $contentType): void
    {
        $types = $collection->content_types;
        $section = self::sectionFor($contentType);
        if ($types && ! in_array($section, $types, true)) {
            $collection->update(['content_types' => [...$types, $section]]);
        }
    }

    /** Deja el contenido solo en $collection (al final, o en $position). */
    public function assign(Content $content, Collection $collection, ?int $position = null): void
    {
        $this->includeSection($collection, $content->type);

        $content->collections()->where('collections.id', '!=', $collection->id)->detach();
        if ($content->collections()->where('collections.id', $collection->id)->exists()) {
            return;
        }

        $position ??= ((int) $collection->collectionContents()->max('position')) + 1;
        $collection->contents()->attach($content->id, ['position' => $position]);
    }
}
