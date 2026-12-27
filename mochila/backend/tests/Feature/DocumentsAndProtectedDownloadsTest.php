<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Content;
use App\Models\MediaFile;
use App\Models\User;
use App\Services\ProofOfWorkService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SolvesProofOfWork;
use Tests\TestCase;

class DocumentsAndProtectedDownloadsTest extends TestCase
{
    use RefreshDatabase, SolvesProofOfWork;

    private User $admin;

    private Collection $docs;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('administrador');
        $this->docs = Collection::create([
            'name' => 'Libros', 'slug' => 'libros', 'user_id' => $this->admin->id, 'content_types' => ['document', 'archive'],
        ]);
    }

    private function createContent(array $data): Content
    {
        Sanctum::actingAs($this->admin);
        $id = $this->postJson('/api/content', $data)->assertCreated()->json('data.id');

        return Content::findOrFail($id);
    }

    private function movieWithVideo(): Content
    {
        $movie = Content::create(['title' => 'Mi Película', 'slug' => 'mi-pelicula', 'type' => 'movie']);
        Storage::disk('public')->put('videos/content_1/film.mp4', 'video-bytes');
        MediaFile::create([
            'content_id' => $movie->id, 'file_path' => 'videos/content_1/film.mp4', 'file_size' => 11,
            'file_format' => 'mp4', 'quality' => 'original', 'status' => 'completed',
        ]);

        return $movie;
    }

    // ---------- Colección obligatoria ----------

    public function test_content_requires_a_collection(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/content', ['title' => 'Manual', 'type' => 'document'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('collection_id');
    }

    public function test_any_collection_can_be_chosen_and_gains_the_content_section(): void
    {
        $movies = Collection::create(['name' => 'Cine', 'slug' => 'cine', 'user_id' => $this->admin->id, 'content_types' => ['movie']]);

        $content = $this->createContent(['title' => 'Manual', 'type' => 'document', 'collection_id' => $movies->id]);

        $this->assertEquals([$movies->id], $content->collections()->pluck('collections.id')->all());
        $this->assertSame(['movie', 'document'], $movies->fresh()->content_types);
    }

    public function test_updating_the_collection_moves_the_content(): void
    {
        $content = $this->createContent(['title' => 'Manual', 'type' => 'document', 'collection_id' => $this->docs->id]);
        $other = Collection::create(['name' => 'Mixta', 'slug' => 'mixta', 'user_id' => $this->admin->id]);

        $this->putJson("/api/content/{$content->id}", ['collection_id' => $other->id])->assertOk();

        $this->assertEquals([$other->id], $content->collections()->pluck('collections.id')->all());
    }

    public function test_adding_from_the_collection_panel_moves_the_content_and_admin_can_edit_any_collection(): void
    {
        $content = $this->createContent(['title' => 'Manual', 'type' => 'document', 'collection_id' => $this->docs->id]);
        $moderator = User::factory()->create();
        $foreign = Collection::create(['name' => 'Ajena', 'slug' => 'ajena', 'user_id' => $moderator->id]);

        $this->postJson("/api/collections/{$foreign->id}/add-content", ['content_id' => $content->id])->assertOk();

        $this->assertEquals([$foreign->id], $content->collections()->pluck('collections.id')->all());
    }

    // ---------- Documentos y compactados ----------

    public function test_document_is_stored_on_the_private_disk_without_public_url(): void
    {
        $content = $this->createContent(['title' => 'Manual', 'type' => 'document', 'collection_id' => $this->docs->id]);

        $media = $this->post("/api/content/{$content->id}/document-file", [
            'file' => UploadedFile::fake()->create('manual.pdf', 20, 'application/pdf'),
        ])->assertCreated()
            ->assertJsonPath('data.url', null)
            ->assertJsonMissingPath('data.file_path')
            ->json('data');

        $this->assertSame('local', $media['disk']);
        $path = MediaFile::find($media['id'])->file_path;
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith("documents/content_{$content->id}/", $path);
    }

    public function test_document_rejects_other_formats_and_reupload_replaces_the_file(): void
    {
        $content = $this->createContent(['title' => 'Manual', 'type' => 'document', 'collection_id' => $this->docs->id]);

        $this->post("/api/content/{$content->id}/document-file", ['file' => UploadedFile::fake()->create('x.exe', 5)], ['Accept' => 'application/json'])
            ->assertUnprocessable();

        $this->post("/api/content/{$content->id}/document-file", ['file' => UploadedFile::fake()->create('a.pdf', 5)])->assertCreated();
        $old = $content->mediaFiles()->first()->file_path;
        $this->post("/api/content/{$content->id}/document-file", ['file' => UploadedFile::fake()->create('b.docx', 5)])->assertCreated();

        $this->assertSame(1, $content->mediaFiles()->count());
        Storage::disk('local')->assertMissing($old);
    }

    public function test_archive_gets_the_default_password_and_download_returns_it(): void
    {
        config(['downloads.default_archive_password' => 'mochila']);
        $content = $this->createContent(['title' => 'Programa', 'type' => 'archive', 'collection_id' => $this->docs->id]);
        $this->assertSame('mochila', $content->archive_password);

        $this->post("/api/content/{$content->id}/document-file", ['file' => UploadedFile::fake()->create('app.zip', 5)])->assertCreated();

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $data = $this->getJson("/api/content/{$content->id}/download", $this->powHeader($user->id))
            ->assertOk()
            ->assertJsonPath('data.archive_password', 'mochila')
            ->json('data');

        $response = $this->get($data['url'])->assertOk();
        $this->assertStringContainsString('programa.zip', $response->headers->get('content-disposition'));
    }

    public function test_archive_keeps_a_custom_password(): void
    {
        $content = $this->createContent([
            'title' => 'Juego', 'type' => 'archive', 'collection_id' => $this->docs->id, 'archive_password' => 'secreta',
        ]);

        $this->assertSame('secreta', $content->archive_password);
    }

    // ---------- Anti-robot ----------

    public function test_download_without_proof_of_work_is_rejected(): void
    {
        $movie = $this->movieWithVideo();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/content/{$movie->id}/download")
            ->assertForbidden()
            ->assertJsonPath('code', 'pow_required');
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_proof_of_work_is_single_use_and_bound_to_the_user(): void
    {
        $movie = $this->movieWithVideo();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $header = $this->powHeader($user->id);
        $this->getJson("/api/content/{$movie->id}/download", $header)->assertOk();
        $this->getJson("/api/content/{$movie->id}/download", $header)->assertForbidden();

        $this->getJson("/api/content/{$movie->id}/download", $this->powHeader($user->id + 1))->assertForbidden();
    }

    public function test_tampered_or_expired_challenges_fail(): void
    {
        $pow = app(ProofOfWorkService::class);
        $challenge = $pow->createChallenge(7);
        for ($n = 0; hash('sha256', $challenge['salt'].$n) !== $challenge['challenge']; $n++);

        $this->assertFalse($pow->verify([...$challenge, 'number' => $n, 'signature' => str_repeat('0', 64)], 7));
        $this->assertFalse($pow->verify([...$challenge, 'number' => $n + 1], 7));

        $this->travel(config('downloads.pow.ttl_seconds') + 1)->seconds();
        $this->assertFalse($pow->verify([...$challenge, 'number' => $n], 7));
    }

    public function test_challenge_endpoint_requires_login(): void
    {
        $this->getJson('/api/downloads/challenge')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/downloads/challenge')
            ->assertOk()
            ->assertJsonStructure(['data' => ['algorithm', 'challenge', 'salt', 'maxnumber', 'signature']]);
    }

    public function test_downloads_are_rate_limited(): void
    {
        config(['downloads.limits.per_minute' => 2]);
        $movie = $this->movieWithVideo();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/content/{$movie->id}/download", $this->powHeader($user->id))->assertOk();
        $this->getJson("/api/content/{$movie->id}/download", $this->powHeader($user->id))->assertOk();
        $this->getJson("/api/content/{$movie->id}/download", $this->powHeader($user->id))
            ->assertStatus(429)
            ->assertJsonPath('code', 'too_many_downloads');
    }

    // ---------- Reproducción de originales ----------

    public function test_original_is_played_through_a_signed_stream_url(): void
    {
        $movie = $this->movieWithVideo();

        $media = $this->getJson("/api/content/{$movie->slug}")->assertOk()->json('data.media_files.0');
        $this->assertArrayNotHasKey('file_path', $media);
        $this->assertStringContainsString('/api/media-files/', $media['url']);

        $this->get($media['url'])->assertOk();
        $this->get("/api/media-files/{$media['id']}/stream")->assertForbidden();
    }

    public function test_stream_uses_x_accel_redirect_behind_nginx(): void
    {
        config(['downloads.x_accel' => true]);
        $movie = $this->movieWithVideo();
        $url = $movie->mediaFiles()->first()->url;

        $this->get($url)->assertOk()->assertHeader('X-Accel-Redirect', '/_protected/public/videos/content_1/film.mp4');
    }

    public function test_deleting_a_document_removes_its_private_file(): void
    {
        $content = $this->createContent(['title' => 'Manual', 'type' => 'document', 'collection_id' => $this->docs->id]);
        $this->post("/api/content/{$content->id}/document-file", ['file' => UploadedFile::fake()->create('a.pdf', 5)])->assertCreated();
        $path = $content->mediaFiles()->first()->file_path;

        $this->deleteJson("/api/content/{$content->id}")->assertOk();

        Storage::disk('local')->assertMissing($path);
    }
}
