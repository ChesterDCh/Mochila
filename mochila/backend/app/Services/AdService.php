<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\AdSetting;
use App\Models\Content;

class AdService
{
    /** Tipos de contenido con video: los álbumes y la música no llevan anuncios. */
    private const VIDEO_TYPES = ['movie', 'serie'];

    /**
     * Anuncio que toca mostrar en un corte publicitario de este contenido, o null si no
     * corresponde. Los episodios usan el contenido de su serie, así que
     * heredan su ajuste.
     */
    public function resolveForContent(Content $content): ?array
    {
        $settings = AdSetting::current();

        if (! $settings->enabled || ! in_array($content->type, self::VIDEO_TYPES) || $content->ads_enabled === false) {
            return null;
        }

        // El anuncio fijo solo se usa si sigue activo y vigente; si no, se rota
        $ad = ($content->ad_id ? Ad::servable()->find($content->ad_id) : null)
            ?? Ad::servable()->inRandomOrder()->first();

        if (! $ad) {
            return null;
        }

        return [
            'id' => $ad->id,
            'title' => $ad->title,
            'description' => $ad->description,
            'media_type' => $ad->media_type,
            'media_url' => $ad->media_url,
            'target_url' => $ad->target_url,
            'cta_label' => $ad->cta_label,
            'display_seconds' => $ad->display_seconds,
            'skip_after_seconds' => $ad->skip_after_seconds ?? $settings->default_skip_seconds,
        ];
    }
}
