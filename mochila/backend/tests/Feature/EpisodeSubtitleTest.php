<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Genre;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EpisodeSubtitleTest extends TestCase
{
    use RefreshDatabase;

    private Season $season;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $show = Content::create([
            'genre_id' => $genre->id,
            'title' => 'Mi Serie',
            'slug' => 'mi-serie',
            'type' => 'serie',
            'release_year' => 2024,
        ]);
        $series = Series::create(['content_id' => $show->id, 'total_seasons' => 1, 'total_episodes' => 0]);
        $this->season = Season::create(['series_id' => $series->id, 'season_number' => 1, 'title' => 'Temporada 1']);

        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);
    }

    public function test_episode_is_created_with_its_subtitle(): void
    {
        $this->post("/api/seasons/{$this->season->id}/episodes", [
            'episode_number' => 1,
            'title' => 'Piloto',
            'duration' => 1,
            'subtitle' => UploadedFile::fake()->createWithContent('Piloto.srt', "1\n00:00:01,000 --> 00:00:02,000\nHola\n"),
            'subtitle_language' => 'es',
        ], ['Accept' => 'application/json'])->assertCreated();

        $episode = $this->season->episodes()->firstOrFail();
        $subtitle = $episode->subtitles()->firstOrFail();

        $this->assertSame('es', $subtitle->language);
        $this->assertSame('srt', $subtitle->format);
        $this->assertTrue($subtitle->is_default);
        Storage::disk('public')->assertExists($subtitle->file_path);
    }

    public function test_episode_without_subtitle_still_works(): void
    {
        $this->postJson("/api/seasons/{$this->season->id}/episodes", [
            'episode_number' => 1,
            'title' => 'Piloto',
            'duration' => 1,
        ])->assertCreated();

        $this->assertSame(0, $this->season->episodes()->firstOrFail()->subtitles()->count());
    }

    public function test_rejects_subtitle_formats_other_than_srt_or_vtt_and_creates_nothing(): void
    {
        $this->post("/api/seasons/{$this->season->id}/episodes", [
            'episode_number' => 1,
            'title' => 'Piloto',
            'duration' => 1,
            'subtitle' => UploadedFile::fake()->createWithContent('Piloto.ass', 'x'),
            'subtitle_language' => 'es',
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('subtitle');

        $this->assertDatabaseCount('episodes', 0);
        $this->assertDatabaseCount('subtitles', 0);
    }

    public function test_subtitle_requires_a_language(): void
    {
        $this->post("/api/seasons/{$this->season->id}/episodes", [
            'episode_number' => 1,
            'title' => 'Piloto',
            'duration' => 1,
            'subtitle' => UploadedFile::fake()->createWithContent('Piloto.vtt', "WEBVTT\n"),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('subtitle_language');

        $this->assertDatabaseCount('episodes', 0);
    }
}
