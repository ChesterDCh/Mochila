<?php

namespace App\Http\Controllers;

use App\Models\Subtitle;
use App\Models\Content;
use App\Models\Episode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubtitleController extends Controller
{
    /**
     * Listar subtítulos de un contenido
     * GET /api/content/{content}/subtitles
     */
    public function getContentSubtitles(Content $content)
    {
        $subtitles = $content->subtitles()->get();

        return response()->json([
            'message' => 'Subtítulos obtenidos exitosamente',
            'data' => $subtitles
        ]);
    }

    /**
     * Listar subtítulos de un episodio
     * GET /api/episodes/{episode}/subtitles
     */
    public function getEpisodeSubtitles(Episode $episode)
    {
        $subtitles = $episode->subtitles()->get();

        return response()->json([
            'message' => 'Subtítulos del episodio obtenidos exitosamente',
            'data' => $subtitles
        ]);
    }

    /**
     * Ver un subtítulo específico
     * GET /api/subtitles/{subtitle}
     */
    public function show(Subtitle $subtitle)
    {
        $subtitle->load(['content', 'episode']);

        return response()->json([
            'message' => 'Subtítulo obtenido exitosamente',
            'data' => $subtitle
        ]);
    }

    /**
     * Agregar subtítulo a contenido
     * POST /api/content/{content}/subtitles
     */
    public function storeForContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'language' => 'required|string|max:10',
            'subtitle' => 'required|file|extensions:srt,vtt,ass,ssa,txt|max:2048',
            'is_default' => 'nullable|boolean',
        ]);

        $file = $validated['subtitle'];
        $format = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('subtitles/content_' . $content->id, Str::random(40) . '.' . $format, 'public');

        $isDefault = $validated['is_default'] ?? false;
        if ($isDefault) {
            $content->subtitles()->update(['is_default' => false]);
        }

        $subtitle = Subtitle::create([
            'content_id' => $content->id,
            'language' => $validated['language'],
            'file_path' => $path,
            'format' => $format,
            'is_default' => $isDefault,
        ]);

        return response()->json([
            'message' => 'Subtítulo agregado exitosamente',
            'data' => $subtitle
        ], 201);
    }

    /**
     * Agregar subtítulo a episodio
     * POST /api/episodes/{episode}/subtitles (multipart/form-data con "subtitle",
     * o JSON con file_path/format ya alojados por otro proceso)
     */
    public function storeForEpisode(Request $request, Episode $episode)
    {
        $isDefault = $request->boolean('is_default');

        if ($request->hasFile('subtitle')) {
            $validated = $request->validate([
                'language' => 'required|string|max:10',
                'subtitle' => 'required|file|extensions:srt,vtt,ass,ssa,txt|max:2048',
                'is_default' => 'nullable|boolean',
            ]);

            $file = $validated['subtitle'];
            $format = strtolower($file->getClientOriginalExtension());
            $path = $file->storeAs('subtitles/episode_' . $episode->id, Str::random(40) . '.' . $format, 'public');

            $data = [
                'episode_id' => $episode->id,
                'language' => $validated['language'],
                'file_path' => $path,
                'format' => $format,
                'is_default' => $isDefault,
            ];
        } else {
            $validated = $request->validate([
                'language' => 'required|string|max:10',
                'file_path' => 'required|string|max:500',
                'format' => 'required|string|in:srt,vtt,ass,ssa',
                'is_default' => 'nullable|boolean',
            ]);

            $data = $validated;
            $data['episode_id'] = $episode->id;
            $data['is_default'] = $isDefault;
        }

        // Si se marca como default, desmarcar otros
        if ($isDefault) {
            $episode->subtitles()->update(['is_default' => false]);
        }

        $subtitle = Subtitle::create($data);

        return response()->json([
            'message' => 'Subtítulo agregado al episodio exitosamente',
            'data' => $subtitle
        ], 201);
    }

    /**
     * Actualizar subtítulo
     * PUT /api/subtitles/{subtitle}
     */
    public function update(Request $request, Subtitle $subtitle)
    {
        $validated = $request->validate([
            'language' => 'sometimes|string|max:10',
            'subtitle' => 'sometimes|file|extensions:srt,vtt,ass,ssa,txt|max:2048',
            'is_default' => 'sometimes|boolean',
        ]);

        if ($request->hasFile('subtitle')) {
            $folder = 'subtitles/content_' . ($subtitle->content_id ?? $subtitle->episode_id);
            $format = strtolower($validated['subtitle']->getClientOriginalExtension());
            $newPath = $validated['subtitle']->storeAs($folder, Str::random(40) . '.' . $format, 'public');
            $oldPath = $subtitle->file_path;

            $validated['file_path'] = $newPath;
            $validated['format'] = $format;
            unset($validated['subtitle']);

            Storage::disk('public')->delete($oldPath);
        }

        // Si se marca como default, desmarcar otros del mismo contenido/episodio
        if (isset($validated['is_default']) && $validated['is_default']) {
            if ($subtitle->content_id) {
                Subtitle::where('content_id', $subtitle->content_id)
                    ->where('id', '!=', $subtitle->id)
                    ->update(['is_default' => false]);
            }
            if ($subtitle->episode_id) {
                Subtitle::where('episode_id', $subtitle->episode_id)
                    ->where('id', '!=', $subtitle->id)
                    ->update(['is_default' => false]);
            }
        }

        $subtitle->update($validated);

        return response()->json([
            'message' => 'Subtítulo actualizado exitosamente',
            'data' => $subtitle
        ]);
    }

    /**
     * Eliminar subtítulo
     * DELETE /api/subtitles/{subtitle}
     */
    public function destroy(Subtitle $subtitle)
    {
        Storage::disk('public')->delete($subtitle->file_path);
        $subtitle->delete();

        return response()->json([
            'message' => 'Subtítulo eliminado exitosamente'
        ]);
    }

    /**
     * Establecer subtítulo como predeterminado
     * PATCH /api/subtitles/{subtitle}/set-default
     */
    public function setDefault(Subtitle $subtitle)
    {
        // Desmarcar otros del mismo contenido/episodio
        if ($subtitle->content_id) {
            Subtitle::where('content_id', $subtitle->content_id)
                ->where('id', '!=', $subtitle->id)
                ->update(['is_default' => false]);
        }
        if ($subtitle->episode_id) {
            Subtitle::where('episode_id', $subtitle->episode_id)
                ->where('id', '!=', $subtitle->id)
                ->update(['is_default' => false]);
        }

        $subtitle->update(['is_default' => true]);

        return response()->json([
            'message' => 'Subtítulo establecido como predeterminado',
            'data' => $subtitle
        ]);
    }
}
