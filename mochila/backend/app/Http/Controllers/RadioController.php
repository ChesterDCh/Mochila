<?php

namespace App\Http\Controllers;

use App\Models\RadioSetting;
use App\Models\RadioTrack;
use App\Services\RadioService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Administración de la radio en vivo (Icecast2 + ices2). Solo Admin/Moderador.
 */
class RadioController extends Controller
{
    public function __construct(private RadioService $radio) {}

    /**
     * Estado en vivo de la emisora
     * GET /api/radio/status
     */
    public function status()
    {
        return response()->json([
            'message' => 'Estado de la radio obtenido exitosamente',
            'data' => $this->radio->status(),
        ]);
    }

    /**
     * Encender/apagar la emisora y cambiar el modo aleatorio
     * PUT /api/radio/settings
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'on_air' => 'sometimes|boolean',
            'shuffle' => 'sometimes|boolean',
        ]);

        $settings = $this->radio->updateSettings($validated);

        return response()->json([
            'message' => 'Configuración de la radio actualizada',
            'data' => $settings,
        ]);
    }

    /**
     * Saltar a la siguiente pista
     * POST /api/radio/skip
     */
    public function skip()
    {
        if (! RadioSetting::current()->on_air) {
            return response()->json(['message' => 'La emisora está apagada'], 422);
        }

        $this->radio->skip();

        return response()->json(['message' => 'Saltando a la siguiente pista']);
    }

    /**
     * Listar las pistas en orden de emisión
     * GET /api/radio/tracks
     */
    public function index()
    {
        return response()->json([
            'message' => 'Pistas obtenidas exitosamente',
            'data' => RadioTrack::ordered()->get(),
        ]);
    }

    /**
     * Subir una pista (se convierte a Ogg Vorbis)
     * POST /api/radio/tracks
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|extensions:'.implode(',', config('radio.extensions'))
                .'|max:'.config('radio.max_upload_kb'),
            'title' => 'nullable|string|max:250',
            'artist' => 'nullable|string|max:250',
        ]);

        $file = $validated['file'];

        try {
            $track = $this->radio->import(
                $file->getRealPath(),
                $file->getClientOriginalName(),
                $validated['title'] ?? null,
                $validated['artist'] ?? null,
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Pista agregada a la radio',
            'data' => $track,
        ], 201);
    }

    /**
     * Editar título/artista o activar/desactivar una pista
     * PUT /api/radio/tracks/{radioTrack}
     */
    public function update(Request $request, RadioTrack $radioTrack)
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:250',
            'artist' => 'sometimes|nullable|string|max:250',
            'is_active' => 'sometimes|boolean',
        ]);

        $track = $this->radio->update($radioTrack, $validated);

        return response()->json([
            'message' => 'Pista actualizada exitosamente',
            'data' => $track,
        ]);
    }

    /**
     * Eliminar una pista (y su archivo)
     * DELETE /api/radio/tracks/{radioTrack}
     */
    public function destroy(RadioTrack $radioTrack)
    {
        $this->radio->delete($radioTrack);

        return response()->json(['message' => 'Pista eliminada exitosamente']);
    }

    /**
     * Cambiar el orden de emisión
     * PUT /api/radio/tracks/reorder
     */
    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|distinct|exists:radio_tracks,id',
        ]);

        $this->radio->reorder($validated['ids']);

        return response()->json([
            'message' => 'Orden de la radio actualizado',
            'data' => RadioTrack::ordered()->get(),
        ]);
    }
}
