<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Convierte un video a HLS con varias resoluciones (como YouTube/Picta) para
 * que el reproductor elija la calidad según el ancho de banda del usuario.
 * Usa los binarios ffprobe/ffmpeg del sistema.
 */
class HlsTranscoderService
{
    /** Duración de cada segmento: el reproductor puede cambiar de calidad en cada uno. */
    private const SEGMENT_SECONDS = 4;

    /** Máximo que puede tardar una conversión (películas largas). */
    public const TIMEOUT_SECONDS = 3 * 3600;

    /** Altura máxima que se acepta al subir un video: los de mayor resolución se rechazan. */
    public const MAX_SOURCE_HEIGHT = 480;

    /** Escalera de calidades: altura => [bitrate de video, bitrate de audio] en kbps. */
    private const LADDER = [
        144 => [100, 48],
        240 => [250, 64],
        360 => [800, 96],
        480 => [1400, 128],
    ];

    /** Bitrate mínimo de video de una calidad, aunque el original sea más pobre. */
    private const MIN_VIDEO_KBPS = 150;

    /**
     * Altura, bitrate de video (kbps, si se conoce), códecs y presencia de audio
     * del video, o null si ffprobe no pudo leerlo (binario ausente, archivo corrupto, etc.).
     *
     * @return array{height: int, video_kbps: ?int, has_audio: bool, duration: float, video_codec: ?string, audio_codec: ?string}|null
     */
    public function probe(string $absolutePath): ?array
    {
        $result = Process::timeout(60)->run([
            'ffprobe', '-v', 'error',
            '-show_entries', 'stream=codec_type,codec_name,height,bit_rate:format=duration,bit_rate',
            '-of', 'json',
            $absolutePath,
        ]);

        if ($result->failed()) {
            Log::warning('ffprobe falló al inspeccionar el video para HLS', [
                'path' => $absolutePath,
                'error' => trim($result->errorOutput()),
            ]);

            return null;
        }

        $info = json_decode($result->output(), true) ?: [];
        $streams = collect($info['streams'] ?? []);
        $videoStream = $streams->firstWhere('codec_type', 'video') ?? [];
        $audioStream = $streams->firstWhere('codec_type', 'audio');
        $height = (int) ($videoStream['height'] ?? 0);

        // MKV/WebM no informan el bitrate por stream: se usa el total menos el audio
        $bitRate = (int) ($videoStream['bit_rate'] ?? 0);
        if (! $bitRate) {
            $audioBitRate = (int) ($audioStream['bit_rate'] ?? 0);
            $bitRate = max(0, (int) ($info['format']['bit_rate'] ?? 0) - $audioBitRate);
        }

        if ($height <= 0) {
            return null;
        }

        return [
            'height' => $height,
            'video_kbps' => $bitRate > 0 ? intdiv($bitRate, 1000) : null,
            'has_audio' => $audioStream !== null,
            'duration' => (float) ($info['format']['duration'] ?? 0),
            'video_codec' => $videoStream['codec_name'] ?? null,
            'audio_codec' => $audioStream['codec_name'] ?? null,
        ];
    }

    /**
     * Calidades a generar: las de la escalera que no superan la altura original
     * (no se escala hacia arriba). Un video más pequeño que 144p se deja en su altura.
     * Si el original tiene menos bitrate que la escalera, toda la escalera se
     * reduce en proporción: recodificar con más bitrate solo engorda los archivos.
     *
     * @return array<int, array{height: int, video_kbps: int, audio_kbps: int}>
     */
    public function renditionsFor(int $sourceHeight, ?int $sourceVideoKbps = null): array
    {
        $renditions = [];
        foreach (self::LADDER as $height => [$videoKbps, $audioKbps]) {
            if ($height <= $sourceHeight) {
                $renditions[] = ['height' => $height, 'video_kbps' => $videoKbps, 'audio_kbps' => $audioKbps];
            }
        }

        if (! $renditions) {
            [$videoKbps, $audioKbps] = self::LADDER[array_key_first(self::LADDER)];
            $renditions[] = ['height' => $sourceHeight - $sourceHeight % 2, 'video_kbps' => $videoKbps, 'audio_kbps' => $audioKbps];
        }

        $topKbps = end($renditions)['video_kbps'];
        if ($sourceVideoKbps && $sourceVideoKbps < $topKbps) {
            $factor = $sourceVideoKbps / $topKbps;
            foreach ($renditions as &$r) {
                $r['video_kbps'] = min($r['video_kbps'], max(self::MIN_VIDEO_KBPS, (int) round($r['video_kbps'] * $factor)));
            }
            unset($r);
        }

        return $renditions;
    }

    /**
     * Genera master.m3u8 + una carpeta por calidad ({altura}p/index.m3u8 y
     * sus segmentos .ts) dentro de $directory en el disco "public".
     * Devuelve la ruta relativa de master.m3u8, o null si falló (nunca lanza).
     *
     * @param  callable(int):void|null  $onProgress  recibe el porcentaje 0-100
     */
    public function transcode(string $absolutePath, string $directory, ?callable $onProgress = null): ?string
    {
        $info = $this->probe($absolutePath);
        if (! $info) {
            return null;
        }

        $disk = Storage::disk('public');
        $directory = trim($directory, '/');
        $disk->deleteDirectory($directory);

        $renditions = $this->renditionsFor($info['height'], $info['video_kbps']);
        foreach ($renditions as $r) {
            $disk->makeDirectory("{$directory}/{$r['height']}p");
        }

        $outputDir = $disk->path($directory);
        $command = $this->buildCommand($absolutePath, $outputDir, $renditions, $info['has_audio']);

        $buffer = '';
        $lastPercent = -1;
        $result = Process::timeout(self::TIMEOUT_SECONDS)->run(
            $command,
            function (string $type, string $output) use (&$buffer, &$lastPercent, $info, $onProgress) {
                if ($type !== 'out' || ! $onProgress || $info['duration'] <= 0) {
                    return;
                }
                // -progress escribe bloques "clave=valor"; out_time_us es la posición ya codificada
                $buffer .= $output;
                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 1);
                    if (str_starts_with($line, 'out_time_us=')) {
                        $seconds = (int) substr($line, 12) / 1_000_000;
                        $percent = (int) min(99, max(0, $seconds / $info['duration'] * 100));
                        if ($percent !== $lastPercent) {
                            $lastPercent = $percent;
                            $onProgress($percent);
                        }
                    }
                }
            }
        );

        $masterPath = "{$directory}/master.m3u8";

        if ($result->failed() || ! $disk->exists($masterPath)) {
            Log::warning('ffmpeg no pudo convertir el video a HLS', [
                'path' => $absolutePath,
                'error' => trim($result->errorOutput()),
            ]);
            $disk->deleteDirectory($directory);

            return null;
        }

        return $masterPath;
    }

    /**
     * Un solo ffmpeg decodifica una vez y codifica todas las calidades. Los
     * keyframes se fuerzan cada SEGMENT_SECONDS para que los segmentos de
     * todas las calidades estén alineados y el cambio entre ellas sea limpio.
     *
     * @param  array<int, array{height: int, video_kbps: int, audio_kbps: int}>  $renditions
     * @return array<int, string>
     */
    private function buildCommand(string $input, string $outputDir, array $renditions, bool $hasAudio): array
    {
        $count = count($renditions);
        $filter = "[0:v]split={$count}".implode('', array_map(fn ($i) => "[s{$i}]", array_keys($renditions)));
        foreach ($renditions as $i => $r) {
            $filter .= ";[s{$i}]scale=-2:{$r['height']}[v{$i}]";
        }

        $command = [
            'ffmpeg', '-nostdin', '-y', '-loglevel', 'error', '-progress', 'pipe:1',
            '-i', $input,
            '-filter_complex', $filter,
        ];

        $streamMap = [];
        foreach ($renditions as $i => $r) {
            $kbps = $r['video_kbps'];
            array_push(
                $command,
                '-map', "[v{$i}]",
                "-c:v:{$i}", 'libx264',
                "-b:v:{$i}", "{$kbps}k",
                "-maxrate:v:{$i}", (int) ($kbps * 1.07).'k',
                "-bufsize:v:{$i}", (int) ($kbps * 1.5).'k',
            );
            $streamMap[] = "v:{$i}".($hasAudio ? ",a:{$i}" : '').",name:{$r['height']}p";
        }

        if ($hasAudio) {
            foreach ($renditions as $i => $r) {
                array_push(
                    $command,
                    '-map', '0:a:0',
                    "-c:a:{$i}", 'aac',
                    "-b:a:{$i}", "{$r['audio_kbps']}k",
                    "-ac:a:{$i}", '2',
                );
            }
        }

        array_push(
            $command,
            '-preset', 'veryfast',
            '-profile:v', 'main',
            '-pix_fmt', 'yuv420p',
            '-sc_threshold', '0',
            '-force_key_frames', 'expr:gte(t,n_forced*'.self::SEGMENT_SECONDS.')',
            '-f', 'hls',
            '-hls_time', (string) self::SEGMENT_SECONDS,
            '-hls_playlist_type', 'vod',
            '-hls_flags', 'independent_segments',
            '-hls_segment_filename', "{$outputDir}/%v/seg_%04d.ts",
            '-master_pl_name', 'master.m3u8',
            '-var_stream_map', implode(' ', $streamMap),
            "{$outputDir}/%v/index.m3u8",
        );

        return $command;
    }
}
