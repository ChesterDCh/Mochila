<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\AdSetting;
use App\Models\Content;
use App\Services\AdService;
use App\Services\VideoInspectorService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Anuncios que se muestran en cortes a mitad de los videos (como en YouTube).
 * La gestión es de Admin/Moderador; forContent, impression y click son
 * públicos porque los usa el reproductor del front.
 */
class AdController extends Controller
{
    private const MAX_MEDIA_KB = 204800;

    private const VIDEO_EXTENSIONS = ['mp4', 'webm'];

    public function __construct(
        private AdService $ads,
        private VideoInspectorService $videoInspector,
    ) {}

    /**
     * Listar anuncios
     * GET /api/ads
     *
     * Sin `page` ni `per_page` devuelve el listado completo (lo usa el selector
     * de "anuncio fijo" del formulario de contenido).
     */
    public function index(Request $request)
    {
        $query = Ad::withCount('contents')->latest();

        $ads = $request->has('page') || $request->filled('per_page')
            ? $query->paginate($request->input('per_page', 15))
            : $query->get();

        return response()->json([
            'message' => 'Anuncios obtenidos exitosamente',
            'data' => $ads,
        ]);
    }

    /**
     * Ver un anuncio
     * GET /api/ads/{ad}
     */
    public function show(Ad $ad)
    {
        return response()->json([
            'message' => 'Anuncio obtenido exitosamente',
            'data' => $ad->loadCount('contents'),
        ]);
    }

    /**
     * Crear un anuncio (video o imagen)
     * POST /api/ads
     */
    public function store(Request $request)
    {
        $validated = $request->validate(array_merge($this->rules($request), [
            'media' => 'required|file|mimes:mp4,webm,jpg,jpeg,png,webp|max:'.self::MAX_MEDIA_KB,
        ]));

        $duration = $this->videoDuration($request->file('media'));
        $validated = $this->storeMedia($request->file('media'), $validated, $duration);
        $validated['user_id'] = $request->user()->id;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['display_seconds'] = $validated['display_seconds'] ?? 8;

        $ad = Ad::create($validated);

        return response()->json([
            'message' => 'Anuncio creado exitosamente',
            'data' => $ad,
        ], 201);
    }

    /**
     * Actualizar un anuncio. Con archivo nuevo se reemplaza el anterior.
     * PUT /api/ads/{ad} (o POST con _method=PUT desde un formulario multipart)
     */
    public function update(Request $request, Ad $ad)
    {
        $rules = array_map(fn ($rule) => ['sometimes', ...$rule], $this->rules($request));
        $validated = $request->validate(array_merge($rules, [
            'media' => 'sometimes|file|mimes:mp4,webm,jpg,jpeg,png,webp|max:'.self::MAX_MEDIA_KB,
        ]));

        if ($request->hasFile('media')) {
            // Se valida (y se lee la duración) antes de borrar el archivo anterior
            $duration = $this->videoDuration($request->file('media'));
            $ad->deleteStoredFile();
            $validated = $this->storeMedia($request->file('media'), $validated, $duration);
        }
        if (array_key_exists('display_seconds', $validated)) {
            $validated['display_seconds'] = $validated['display_seconds'] ?? 8;
        }
        if (array_key_exists('is_active', $validated)) {
            $validated['is_active'] = $validated['is_active'] ?? true;
        }

        $ad->update($validated);

        return response()->json([
            'message' => 'Anuncio actualizado exitosamente',
            'data' => $ad->fresh(),
        ]);
    }

    /**
     * Eliminar un anuncio
     * DELETE /api/ads/{ad}
     */
    public function destroy(Ad $ad)
    {
        // Los contenidos que lo tenían fijado vuelven a rotar
        Content::where('ad_id', $ad->id)->update(['ad_id' => null]);
        $ad->delete();

        return response()->json(['message' => 'Anuncio eliminado exitosamente']);
    }

    /**
     * Configuración global de los anuncios
     * GET /api/ads/settings
     */
    public function settings()
    {
        return response()->json([
            'message' => 'Configuración de anuncios obtenida exitosamente',
            'data' => AdSetting::current(),
        ]);
    }

    /**
     * Activar/desactivar los anuncios en todo el sitio y el tiempo para saltar por defecto
     * PUT /api/ads/settings
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'enabled' => 'sometimes|boolean',
            'default_skip_seconds' => 'sometimes|integer|min:0|max:300',
            'max_video_seconds' => 'sometimes|integer|min:5|max:600',
        ]);

        $settings = AdSetting::current();
        $settings->update($validated);

        return response()->json([
            'message' => 'Configuración de anuncios actualizada',
            'data' => $settings,
        ]);
    }

    /**
     * Anuncio a mostrar antes de un contenido (null si no corresponde)
     * GET /api/content/{content}/ad
     */
    public function forContent(Content $content)
    {
        return response()->json([
            'message' => 'Anuncio obtenido exitosamente',
            'data' => $content->is_active ? $this->ads->resolveForContent($content) : null,
        ]);
    }

    /**
     * El reproductor empezó a mostrar el anuncio
     * POST /api/ads/{ad}/impression
     */
    public function impression(Ad $ad)
    {
        $ad->increment('impressions_count');

        return response()->json(['message' => 'Impresión registrada']);
    }

    /**
     * El visitante abrió el enlace del anuncio
     * POST /api/ads/{ad}/click
     */
    public function click(Ad $ad)
    {
        $ad->increment('clicks_count');

        return response()->json(['message' => 'Clic registrado']);
    }

    private function rules(Request $request): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:150'],
            'target_url' => ['nullable', 'url', 'max:2048'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'skip_after_seconds' => ['nullable', 'integer', 'min:0', 'max:300'],
            'display_seconds' => ['nullable', 'integer', 'min:1', 'max:300'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', Rule::when($request->filled('starts_at'), 'after_or_equal:starts_at')],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function isVideo(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), self::VIDEO_EXTENSIONS);
    }

    /**
     * Duración en segundos de un video (null si es imagen). Rechaza los videos
     * que superan la duración máxima de la configuración global o cuya
     * duración no se puede leer.
     */
    private function videoDuration(UploadedFile $file): ?int
    {
        if (! $this->isVideo($file)) {
            return null;
        }

        $max = AdSetting::current()->max_video_seconds;
        $duration = $this->videoInspector->getDuration($file->getRealPath());

        if ($duration === null) {
            throw ValidationException::withMessages([
                'media' => 'No se pudo leer la duración del video. Verifica que el archivo no esté dañado.',
            ]);
        }

        if ($duration > $max) {
            throw ValidationException::withMessages([
                'media' => sprintf(
                    'El video dura %s y el máximo permitido para anuncios es %s.',
                    $this->formatSeconds($duration),
                    $this->formatSeconds($max),
                ),
            ]);
        }

        return $duration;
    }

    private function formatSeconds(int $seconds): string
    {
        return sprintf('%d:%02d min', intdiv($seconds, 60), $seconds % 60);
    }

    private function storeMedia(UploadedFile $file, array $validated, ?int $duration): array
    {
        $validated['media_type'] = $this->isVideo($file) ? 'video' : 'image';
        $validated['duration_seconds'] = $duration;
        $validated['media_path'] = $file->store('ads', 'public');
        unset($validated['media']);

        return $validated;
    }
}
