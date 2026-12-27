<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Content;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StorageUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public', ['url' => 'http://localhost:9502/storage']);
        $this->seed(RoleSeeder::class);
    }

    public function test_uploaded_poster_is_stored_as_a_path_and_served_as_an_url(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);
        $collection = Collection::create(['name' => 'Rock', 'slug' => 'rock', 'user_id' => $admin->id, 'content_types' => ['music']]);

        $this->post('/api/songs', [
            'title' => 'Grandes Éxitos',
            'collection_id' => $collection->id,
            'poster' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertCreated();

        $album = Content::where('slug', 'grandes-exitos')->first();
        $path = $album->getRawOriginal('poster_url');
        $this->assertStringStartsWith('posters/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertSame("http://localhost:9502/storage/{$path}", $album->poster_url);
    }

    public function test_the_url_follows_the_current_host_without_touching_the_database(): void
    {
        $content = Content::create(['title' => 'P', 'slug' => 'p', 'type' => 'movie', 'poster_url' => 'posters/p.jpg']);

        Storage::fake('public', ['url' => 'http://192.168.1.103:9502/storage']);

        $this->assertSame('http://192.168.1.103:9502/storage/posters/p.jpg', $content->fresh()->poster_url);
        $this->assertSame('posters/p.jpg', $content->fresh()->getRawOriginal('poster_url'));
    }

    public function test_an_url_of_the_own_disk_is_reduced_to_its_path(): void
    {
        $content = Content::create([
            'title' => 'P', 'slug' => 'p', 'type' => 'movie',
            'poster_url' => 'http://localhost:9502/storage/posters/p.jpg',
        ]);

        $this->assertSame('posters/p.jpg', $content->fresh()->getRawOriginal('poster_url'));
    }

    public function test_external_urls_are_kept_as_they_are(): void
    {
        $avatar = 'https://lh3.googleusercontent.com/a/abc=s96-c';
        $user = User::factory()->create(['avatar_url' => $avatar]);
        $content = Content::create([
            'title' => 'P', 'slug' => 'p', 'type' => 'movie',
            'poster_url' => 'https://image.tmdb.org/t/p/w500/storage/x.jpg',
        ]);

        $this->assertSame($avatar, $user->fresh()->avatar_url);
        $this->assertSame($avatar, $user->fresh()->getRawOriginal('avatar_url'));
        $this->assertSame('https://image.tmdb.org/t/p/w500/storage/x.jpg', $content->fresh()->poster_url);
    }
}
