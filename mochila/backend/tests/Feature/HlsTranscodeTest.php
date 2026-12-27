<?php

namespace Tests\Feature;

use App\Jobs\TranscodeToHls;
use App\Mail\HlsConversionFailed;
use App\Models\Content;
use App\Models\Genre;
use App\Models\MediaFile;
use App\Models\User;
use App\Services\HlsTranscoderService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HlsTranscodeTest extends TestCase
{
    use RefreshDatabase;

    private Content $movie;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $this->movie = Content::create([
            'genre_id' => $genre->id,
            'title' => 'Mi Película',
            'slug' => 'mi-pelicula',
            'type' => 'movie',
            'release_year' => 2024,
        ]);
    }

    /**
     * Video de prueba de 3 s con audio (480p por defecto), generado con ffmpeg (o se salta el test si no está).
     * Con $avi = true es un AVI de Xvid + MP3, que los navegadores no reproducen.
     */
    private function makeSampleVideo(string $size = '854x480', bool $avi = false): string
    {
        $path = sys_get_temp_dir().'/hls-test-'.uniqid().($avi ? '.avi' : '.mp4');
        $codecs = $avi
            ? ['-c:v', 'mpeg4', '-vtag', 'xvid', '-c:a', 'libmp3lame']
            : ['-c:v', 'libx264', '-preset', 'ultrafast', '-c:a', 'aac'];
        $result = Process::run([
            'ffmpeg', '-nostdin', '-y', '-loglevel', 'error',
            '-f', 'lavfi', '-i', "testsrc=duration=3:size={$size}:rate=24",
            '-f', 'lavfi', '-i', 'sine=frequency=440:duration=3',
            ...$codecs, '-shortest',
            $path,
        ]);

        if ($result->failed()) {
            $this->markTestSkipped('ffmpeg no está disponible: '.trim($result->errorOutput()));
        }

        return $path;
    }

    public function test_uploading_a_video_queues_the_hls_conversion(): void
    {
        Queue::fake();
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);

        $sample = $this->makeSampleVideo();
        $video = new UploadedFile($sample, 'film.mp4', 'video/mp4', null, true);

        $response = $this->postJson("/api/content/{$this->movie->id}/media-files", ['video' => $video])
            ->assertCreated()
            ->assertJsonPath('data.hls_url', null)
            ->assertJsonPath('data.codec', 'h264/aac')
            ->assertJsonPath('data.web_playable', true);
        @unlink($sample);

        $mediaFile = MediaFile::findOrFail($response->json('data.id'));
        $this->assertSame('pending', $mediaFile->hls_status);
        Queue::assertPushed(TranscodeToHls::class, fn ($job) => $job->mediaFile->is($mediaFile));
    }

    public function test_job_generates_adaptive_renditions_without_upscaling(): void
    {
        $sample = $this->makeSampleVideo();
        Storage::disk('public')->put('videos/content_1/film.mp4', file_get_contents($sample));
        unlink($sample);

        $mediaFile = MediaFile::create([
            'content_id' => $this->movie->id,
            'file_path' => 'videos/content_1/film.mp4',
            'file_format' => 'mp4',
            'quality' => 'original',
            'status' => 'completed',
            'hls_status' => 'pending',
        ]);

        TranscodeToHls::dispatchSync($mediaFile);

        $mediaFile->refresh();
        $dir = "videos/content_1/hls_{$mediaFile->id}";
        $this->assertSame('completed', $mediaFile->hls_status);
        $this->assertSame("{$dir}/master.m3u8", $mediaFile->hls_path);
        $this->assertNotNull($mediaFile->hls_url);

        $disk = Storage::disk('public');
        $master = $disk->get("{$dir}/master.m3u8");
        $this->assertStringContainsString('x144', $master);
        $this->assertStringContainsString('x240', $master);
        $this->assertStringContainsString('RESOLUTION=640x360', $master);
        $this->assertStringContainsString('RESOLUTION=854x480', $master);
        $this->assertStringNotContainsString('x720', $master);
        $this->assertTrue($disk->exists("{$dir}/144p/index.m3u8"));
        $this->assertTrue($disk->exists("{$dir}/240p/index.m3u8"));
        $this->assertTrue($disk->exists("{$dir}/360p/index.m3u8"));
        $this->assertNotEmpty($disk->files("{$dir}/480p"));

        $this->assertDatabaseHas('conversion_jobs', [
            'media_file_id' => $mediaFile->id,
            'status' => 'completed',
            'progress' => 100,
        ]);
    }

    public function test_failed_conversion_keeps_the_mp4_playable(): void
    {
        Storage::disk('public')->put('videos/content_1/broken.mp4', 'esto no es un video');
        $mediaFile = MediaFile::create([
            'content_id' => $this->movie->id,
            'file_path' => 'videos/content_1/broken.mp4',
            'file_format' => 'mp4',
            'quality' => 'original',
            'status' => 'completed',
            'hls_status' => 'pending',
        ]);

        TranscodeToHls::dispatchSync($mediaFile);

        $mediaFile->refresh();
        $this->assertSame('failed', $mediaFile->hls_status);
        $this->assertNull($mediaFile->hls_url);
        $this->assertNotNull($mediaFile->url);
    }

    public function test_ladder_never_upscales_resolution_or_bitrate(): void
    {
        $service = new HlsTranscoderService;

        $this->assertSame([144, 240, 360, 480], array_column($service->renditionsFor(480), 'height'));
        $this->assertSame([144, 240, 360], array_column($service->renditionsFor(360), 'height'));
        $this->assertSame([144, 240], array_column($service->renditionsFor(240), 'height'));
        $this->assertSame([120], array_column($service->renditionsFor(120), 'height'));
        // Videos viejos subidos antes del tope de 480p: nunca se generan calidades mayores
        $this->assertSame([144, 240, 360, 480], array_column($service->renditionsFor(2160), 'height'));

        // Original de 480p a 700 kbps: la escalera baja a la mitad, sin pasar del mínimo
        $this->assertSame([100, 150, 400, 700], array_column($service->renditionsFor(480, 700), 'video_kbps'));
        $this->assertSame([100, 150, 150, 250], array_column($service->renditionsFor(480, 250), 'video_kbps'));
    }

    private function actingAsAdmin(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);
    }

    public function test_upload_rejects_videos_above_480p(): void
    {
        Queue::fake();
        $this->actingAsAdmin();
        $sample = $this->makeSampleVideo('1280x720');

        $video = new UploadedFile($sample, 'film.mp4', 'video/mp4', null, true);
        $this->postJson("/api/content/{$this->movie->id}/media-files", ['video' => $video])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['video' => '720p']);
        unlink($sample);

        $this->assertDatabaseCount('media_files', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
        Queue::assertNothingPushed();
    }

    public function test_upload_accepts_480p_videos(): void
    {
        Queue::fake();
        $this->actingAsAdmin();
        $sample = $this->makeSampleVideo();

        $video = new UploadedFile($sample, 'film.mp4', 'video/mp4', null, true);
        $this->postJson("/api/content/{$this->movie->id}/media-files", ['video' => $video])
            ->assertCreated();
        @unlink($sample);

        Queue::assertPushed(TranscodeToHls::class);
    }

    public function test_upload_rejects_files_that_are_not_readable_videos(): void
    {
        Queue::fake();
        $this->actingAsAdmin();

        $video = UploadedFile::fake()->createWithContent('film.avi', 'RIFF esto no es un video');
        $this->postJson("/api/content/{$this->movie->id}/media-files", ['video' => $video])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['video' => 'No se pudo leer el video']);

        $this->assertDatabaseCount('media_files', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
        Queue::assertNothingPushed();
    }

    public function test_avi_upload_is_marked_as_not_web_playable_and_converts_to_hls(): void
    {
        Queue::fake();
        $this->actingAsAdmin();
        $sample = $this->makeSampleVideo('640x480', avi: true);

        $video = new UploadedFile($sample, 'film.avi', 'video/x-msvideo', null, true);
        $response = $this->postJson("/api/content/{$this->movie->id}/media-files", ['video' => $video])
            ->assertCreated()
            ->assertJsonPath('data.codec', 'mpeg4/mp3')
            ->assertJsonPath('data.web_playable', false)
            ->assertJsonPath('data.hls_status', 'pending');
        @unlink($sample);

        // El worker convierte el AVI: el reproductor pasa a usar el HLS (Queue::fake no ejecuta dispatchSync)
        $mediaFile = MediaFile::findOrFail($response->json('data.id'));
        app()->call([new TranscodeToHls($mediaFile), 'handle']);

        $mediaFile->refresh();
        $this->assertSame('completed', $mediaFile->hls_status);
        $this->assertNotNull($mediaFile->hls_url);
    }

    public function test_web_playable_depends_on_container_and_codecs(): void
    {
        $playable = fn (?string $format, ?string $codec) => (new MediaFile(['file_format' => $format, 'codec' => $codec]))->web_playable;

        $this->assertTrue($playable('mp4', 'h264/aac'));
        $this->assertTrue($playable('webm', 'vp9/opus'));
        $this->assertTrue($playable('mp4', 'h264'));
        $this->assertFalse($playable('mp4', 'hevc/aac'));
        $this->assertFalse($playable('mp4', 'h264/ac3'));
        $this->assertFalse($playable('mov', 'prores/pcm_s16le'));
        $this->assertFalse($playable('avi', null));
        $this->assertFalse($playable('mkv', 'h264/aac'));
        // Subidas anteriores sin códec guardado: no se sabe
        $this->assertNull($playable('mp4', null));
    }

    public function test_failed_conversion_emails_active_staff(): void
    {
        Mail::fake();
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('administrador');
        $inactive = User::factory()->create(['is_active' => false]);
        $inactive->assignRole('moderador');
        User::factory()->create(['is_active' => true]);

        Storage::disk('public')->put('videos/content_1/broken.avi', 'esto no es un video');
        $mediaFile = MediaFile::create([
            'content_id' => $this->movie->id,
            'file_path' => 'videos/content_1/broken.avi',
            'file_format' => 'avi',
            'quality' => 'original',
            'status' => 'completed',
            'hls_status' => 'pending',
        ]);

        TranscodeToHls::dispatchSync($mediaFile);

        $this->assertSame('failed', $mediaFile->fresh()->hls_status);
        Mail::assertSent(HlsConversionFailed::class, 1);
        Mail::assertSent(HlsConversionFailed::class, fn ($mail) => $mail->hasTo($admin->email)
            && $mail->title === 'Mi Película'
            && $mail->fileFormat === 'avi');
    }

    public function test_staff_can_retry_a_failed_conversion(): void
    {
        Queue::fake();
        $this->actingAsAdmin();

        Storage::disk('public')->put('videos/content_1/film.avi', 'contenido');
        $mediaFile = MediaFile::create([
            'content_id' => $this->movie->id,
            'file_path' => 'videos/content_1/film.avi',
            'file_format' => 'avi',
            'quality' => 'original',
            'status' => 'completed',
            'hls_status' => 'failed',
        ]);

        $this->postJson("/api/media-files/{$mediaFile->id}/transcode")
            ->assertOk()
            ->assertJsonPath('data.hls_status', 'pending');
        Queue::assertPushed(TranscodeToHls::class, fn ($job) => $job->mediaFile->is($mediaFile));

        // Ya en cola: no se encola dos veces
        $this->postJson("/api/media-files/{$mediaFile->id}/transcode")->assertStatus(409);
        Queue::assertPushed(TranscodeToHls::class, 1);
    }

    public function test_retry_rejects_audio_tracks_and_missing_files(): void
    {
        Queue::fake();
        $this->actingAsAdmin();

        Storage::disk('public')->put('music/content_1/song.mp3', 'audio');
        $audio = MediaFile::create(['file_path' => 'music/content_1/song.mp3', 'file_format' => 'mp3', 'status' => 'completed']);
        $missing = MediaFile::create([
            'content_id' => $this->movie->id,
            'file_path' => 'videos/content_1/gone.mp4',
            'file_format' => 'mp4',
            'status' => 'completed',
            'hls_status' => 'failed',
        ]);

        $this->postJson("/api/media-files/{$audio->id}/transcode")->assertUnprocessable();
        $this->postJson("/api/media-files/{$missing->id}/transcode")->assertUnprocessable();
        Queue::assertNothingPushed();
    }

    public function test_viewers_cannot_retry_conversions(): void
    {
        $this->seed(RoleSeeder::class);
        Sanctum::actingAs(User::factory()->create());

        $mediaFile = MediaFile::create([
            'content_id' => $this->movie->id,
            'file_path' => 'videos/content_1/film.mp4',
            'file_format' => 'mp4',
            'status' => 'completed',
            'hls_status' => 'failed',
        ]);

        $this->postJson("/api/media-files/{$mediaFile->id}/transcode")->assertForbidden();
    }
}
