<?php

namespace App\Services;

use App\Models\RadioListenerSample;
use App\Models\RadioSetting;
use App\Models\RadioTrack;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Puente entre el panel y la radio (Icecast2 + ices2).
 *
 * Laravel es la fuente de verdad: guarda las pistas en music/ (Ogg Vorbis,
 * el único formato que emite ices2) y escribe en control/ lo que lee el
 * contenedor ices (docker/radio/ices-entrypoint.sh y next-track.sh):
 *   - playlist.txt  pistas activas en orden, con la ruta que ve ices2
 *   - state         on_air=1|0 y shuffle=1|0
 *   - skip          bandera para saltar a la siguiente pista
 *   - current       (lo escribe ices) ruta de la pista que está sonando
 */
class RadioService
{
    private function disk(): Filesystem
    {
        return Storage::disk('radio');
    }

    /**
     * Convierte un archivo de audio a Ogg Vorbis, lo guarda en music/ y lo
     * agrega al final de la playlist. Título/artista: los recibidos o, si
     * faltan, las etiquetas del archivo (y si no, el nombre del archivo).
     */
    public function import(string $sourcePath, string $originalName, ?string $title = null, ?string $artist = null): RadioTrack
    {
        $tags = $this->probe($sourcePath)['tags'];
        $title = $title ?: ($tags['title'] ?? null) ?: pathinfo($originalName, PATHINFO_FILENAME);
        $artist = $artist ?: ($tags['artist'] ?? null);

        $filename = Str::uuid().'.ogg';
        $target = $this->path('music/'.$filename);
        $this->ensureDirectory(dirname($target));

        $result = Process::timeout(1800)->run([
            'ffmpeg', '-nostdin', '-y', '-loglevel', 'error',
            '-i', $sourcePath,
            '-vn', '-map_metadata', '-1',
            '-metadata', 'title='.$title,
            '-metadata', 'artist='.($artist ?? ''),
            '-c:a', 'libvorbis', '-q:a', '5', '-ar', '44100', '-ac', '2',
            $target,
        ]);

        if ($result->failed() || ! is_file($target)) {
            @unlink($target);
            Log::warning('ffmpeg no pudo convertir la pista de radio', [
                'file' => $originalName,
                'error' => trim($result->errorOutput()),
            ]);

            throw new RuntimeException("No se pudo convertir \"{$originalName}\" a Ogg Vorbis.");
        }

        return $this->register($filename, $originalName, $title, $artist);
    }

    /**
     * Registra un .ogg que ya está en music/ (p. ej. convertido a mano antes
     * de existir el panel) sin volver a codificarlo.
     */
    public function adopt(string $filename): RadioTrack
    {
        $tags = $this->probe($this->path('music/'.$filename))['tags'];

        return $this->register(
            $filename,
            $filename,
            ($tags['title'] ?? null) ?: pathinfo($filename, PATHINFO_FILENAME),
            $tags['artist'] ?? null,
        );
    }

    private function register(string $filename, string $originalName, string $title, ?string $artist): RadioTrack
    {
        $absolute = $this->path('music/'.$filename);

        $track = RadioTrack::create([
            'title' => Str::limit($title, 250, ''),
            'artist' => $artist ? Str::limit($artist, 250, '') : null,
            'filename' => $filename,
            'original_name' => $originalName,
            'duration' => $this->probe($absolute)['duration'],
            'file_size' => filesize($absolute) ?: null,
            'position' => (RadioTrack::max('position') ?? 0) + 1,
            'is_active' => true,
        ]);

        $this->sync();

        return $track;
    }

    /**
     * Actualiza título/artista/activo. Si cambia la información visible se
     * reescriben las etiquetas del .ogg (es lo que Icecast muestra como
     * "sonando ahora"), copiando el audio sin recodificar.
     */
    public function update(RadioTrack $track, array $data): RadioTrack
    {
        $track->fill($data);
        $retag = $track->isDirty(['title', 'artist']);
        $track->save();

        if ($retag) {
            $this->retag($track);
        }

        $this->sync();

        return $track;
    }

    public function delete(RadioTrack $track): void
    {
        $this->disk()->delete($track->storagePath());
        $track->delete();
        $this->sync();
    }

    /** @param  array<int>  $ids  ids de pistas en el nuevo orden */
    public function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $index => $id) {
                RadioTrack::whereKey($id)->update(['position' => $index + 1]);
            }
        });

        $this->sync();
    }

    public function updateSettings(array $data): RadioSetting
    {
        $settings = RadioSetting::current();
        $settings->update($data);
        $this->sync();

        return $settings;
    }

    /** Pide a ices2 que pase a la siguiente pista. */
    public function skip(): void
    {
        $this->disk()->put('control/skip', (string) now()->timestamp);
    }

    /**
     * Reescribe playlist y estado para ices2. Escritura atómica (tmp +
     * rename) para que next-track.sh nunca lea un archivo a medias.
     */
    public function sync(): void
    {
        $musicPath = rtrim(config('radio.ices_music_path'), '/');

        $playlist = RadioTrack::where('is_active', true)
            ->ordered()
            ->pluck('filename')
            ->map(fn (string $file) => "{$musicPath}/{$file}")
            ->implode("\n");

        $settings = RadioSetting::current();
        $state = sprintf("on_air=%d\nshuffle=%d\n", $settings->on_air, $settings->shuffle);

        $this->writeAtomic('control/playlist.txt', $playlist === '' ? '' : $playlist."\n");
        $this->writeAtomic('control/state', $state);
    }

    /**
     * Estado en vivo: configuración + lo que reporta Icecast + la pista que
     * ices2 dice estar emitiendo.
     */
    public function status(): array
    {
        $settings = RadioSetting::current();
        $source = $this->icecastSource();

        $currentTrack = $this->currentTrack();

        return [
            'on_air' => $settings->on_air,
            'shuffle' => $settings->shuffle,
            'live' => $source !== null,
            'listeners' => $source['listeners'] ?? 0,
            'listener_peak' => $source['listener_peak'] ?? 0,
            'stream_start' => $source['stream_start_iso8601'] ?? null,
            'title' => $source['title'] ?? null,
            'artist' => $source['artist'] ?? null,
            'current_track_id' => $source ? $currentTrack?->id : null,
            'stream_url' => '/icecast'.config('radio.mount'),
            'tracks_total' => RadioTrack::count(),
            'tracks_active' => RadioTrack::where('is_active', true)->count(),
        ];
    }

    /**
     * Guarda los oyentes de este minuto (lo llama `radio:sample`). Sin emisión
     * no se guarda nada: así los minutos fuera del aire no bajan la media.
     */
    public function sampleListeners(): ?RadioListenerSample
    {
        $source = $this->icecastSource();
        if ($source === null) {
            return null;
        }

        $track = $this->currentTrack();
        $title = trim(($source['artist'] ?? '').' - '.($source['title'] ?? ''), ' -');

        return RadioListenerSample::create([
            'sampled_at' => now(),
            'listeners' => (int) ($source['listeners'] ?? 0),
            'radio_track_id' => $track?->id,
            'title' => $track?->title ?? ($title !== '' ? Str::limit($title, 250) : null),
        ]);
    }

    /** La pista que ices2 dice estar emitiendo. */
    private function currentTrack(): ?RadioTrack
    {
        $currentFile = basename(trim((string) $this->disk()->get('control/current')));

        return $currentFile !== ''
            ? RadioTrack::where('filename', $currentFile)->first()
            : null;
    }

    /** Datos del mount en Icecast, o null si no está emitiendo / no responde. */
    private function icecastSource(): ?array
    {
        try {
            $response = Http::timeout(2)->get(rtrim(config('radio.icecast_url'), '/').'/status-json.xsl');
        } catch (\Throwable) {
            return null;
        }

        if (! $response->ok()) {
            return null;
        }

        // Icecast devuelve `source` como objeto con un mount y array con varios.
        $sources = $response->json('icestats.source') ?? [];
        if (isset($sources['listenurl'])) {
            $sources = [$sources];
        }

        foreach ($sources as $source) {
            if (str_ends_with($source['listenurl'] ?? '', config('radio.mount'))) {
                return $source;
            }
        }

        return null;
    }

    /** @return array{duration: ?int, tags: array<string, string>} */
    private function probe(string $absolutePath): array
    {
        $result = Process::timeout(60)->run([
            'ffprobe', '-v', 'error',
            '-show_entries', 'format=duration:format_tags:stream_tags',
            '-of', 'json',
            $absolutePath,
        ]);

        $json = $result->successful() ? json_decode($result->output(), true) : null;

        // En Ogg las etiquetas van en el stream; en MP3, en el formato.
        $tags = array_change_key_case(array_merge(
            $json['streams'][0]['tags'] ?? [],
            $json['format']['tags'] ?? [],
        ));
        $duration = (float) ($json['format']['duration'] ?? 0);

        return [
            'duration' => $duration > 0 ? (int) round($duration) : null,
            'tags' => array_filter(array_map('trim', array_intersect_key($tags, ['title' => 1, 'artist' => 1]))),
        ];
    }

    private function retag(RadioTrack $track): void
    {
        $source = $this->path($track->storagePath());
        $tmp = $source.'.tmp.ogg';

        $result = Process::timeout(300)->run([
            'ffmpeg', '-nostdin', '-y', '-loglevel', 'error',
            '-i', $source,
            '-map_metadata', '-1',
            '-metadata', 'title='.$track->title,
            '-metadata', 'artist='.($track->artist ?? ''),
            '-c', 'copy',
            $tmp,
        ]);

        if ($result->failed() || ! is_file($tmp)) {
            @unlink($tmp);
            Log::warning('ffmpeg no pudo actualizar las etiquetas de la pista de radio', [
                'track_id' => $track->id,
                'error' => trim($result->errorOutput()),
            ]);

            return;
        }

        rename($tmp, $source);
    }

    private function writeAtomic(string $relativePath, string $contents): void
    {
        $target = $this->path($relativePath);
        $this->ensureDirectory(dirname($target));

        $tmp = $target.'.tmp';
        file_put_contents($tmp, $contents);
        rename($tmp, $target);
    }

    private function path(string $relativePath): string
    {
        return $this->disk()->path($relativePath);
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }
}
