<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Content;
use App\Models\Genre;
use App\Models\PlaybackSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    private Genre $drama;

    private Content $movie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->drama = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $action = Genre::create(['name' => 'Acción', 'slug' => 'accion']);

        $this->movie = Content::create([
            'genre_id' => $this->drama->id,
            'title' => 'Mi Película',
            'slug' => 'mi-pelicula',
            'type' => 'movie',
            'release_year' => 2024,
            'views_count' => 10,
            'is_active' => true,
        ]);

        Content::create([
            'genre_id' => $action->id,
            'title' => 'Otra Película',
            'slug' => 'otra-pelicula',
            'type' => 'movie',
            'release_year' => 2020,
            'views_count' => 50,
            'is_active' => true,
        ]);

        Content::create([
            'genre_id' => $this->drama->id,
            'title' => 'Borrador',
            'slug' => 'borrador',
            'type' => 'movie',
            'is_active' => false,
        ]);
    }

    public function test_guest_browses_only_active_content_with_genre_slug(): void
    {
        $response = $this->getJson('/api/catalog')->assertOk();

        $this->assertSame(['mi-pelicula', 'otra-pelicula'], array_column($response->json('data.data'), 'slug'));
        $this->assertSame('drama', $response->json('data.data.0.genre.slug'));
    }

    public function test_catalog_filters_by_genre_search_and_sorts(): void
    {
        $this->getJson('/api/catalog?genre=accion')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.slug', 'otra-pelicula');

        $this->getJson('/api/catalog?search=Mi%20Pel')
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.slug', 'mi-pelicula');

        $this->getJson('/api/catalog?sort=populares')
            ->assertJsonPath('data.data.0.slug', 'otra-pelicula');
    }

    public function test_catalog_filters_by_year_and_lists_available_years(): void
    {
        $this->getJson('/api/catalog?type=movie&year=2020')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.slug', 'otra-pelicula')
            // Los años no dependen del año elegido ni incluyen contenido inactivo/sin año
            ->assertJsonPath('years', [2024, 2020]);
    }

    public function test_catalog_filters_by_active_collection_slug(): void
    {
        $user = User::factory()->create();
        $collection = Collection::create(['name' => 'Clásicos', 'slug' => 'clasicos', 'user_id' => $user->id]);
        $collection->contents()->attach($this->movie->id, ['position' => 1]);

        $this->getJson('/api/catalog?collection=clasicos')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.slug', 'mi-pelicula');

        // Combinado con otros filtros
        $this->getJson('/api/catalog?collection=clasicos&genre=accion')
            ->assertJsonPath('data.total', 0);

        $collection->update(['is_active' => false]);
        $this->getJson('/api/catalog?collection=clasicos')
            ->assertJsonPath('data.total', 0);
    }

    public function test_guest_sees_content_detail_by_slug_or_id(): void
    {
        $this->getJson('/api/content/mi-pelicula')
            ->assertOk()
            ->assertJsonPath('data.id', $this->movie->id)
            ->assertJsonPath('data.user_rating', null);

        $this->getJson("/api/content/{$this->movie->id}")
            ->assertOk()
            ->assertJsonPath('data.slug', 'mi-pelicula');

        $this->getJson('/api/content/borrador')->assertNotFound();
        $this->getJson('/api/genres/drama/content')->assertOk()->assertJsonPath('data.total', 1);
    }

    public function test_user_toggles_favorites(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/content/mi-pelicula/favorite')->assertOk()->assertJsonPath('data.is_favorite', true);
        $this->getJson('/api/users/me/favorites')->assertOk()->assertJsonPath('data.0.content.slug', 'mi-pelicula');

        $this->postJson('/api/content/mi-pelicula/favorite')->assertJsonPath('data.is_favorite', false);
        $this->getJson('/api/users/me/favorites')->assertJsonCount(0, 'data');
    }

    public function test_guest_cannot_favorite(): void
    {
        $this->postJson('/api/content/mi-pelicula/favorite')->assertUnauthorized();
        $this->getJson('/api/users/me/favorites')->assertUnauthorized();
    }

    public function test_watch_history_lists_the_latest_session_per_content(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        PlaybackSession::create(['user_id' => $user->id, 'content_id' => $this->movie->id, 'started_at' => now()->subHour(), 'last_position' => 30]);
        $latest = PlaybackSession::create(['user_id' => $user->id, 'content_id' => $this->movie->id, 'started_at' => now(), 'last_position' => 300]);
        $latest->forceFill(['updated_at' => now()->addMinute()])->save();

        $this->getJson('/api/users/me/watch-history')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.content.slug', 'mi-pelicula')
            ->assertJsonPath('data.0.last_position', 300);
    }
}
