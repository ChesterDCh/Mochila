<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Content;
use App\Models\Genre;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CollectionContentTypesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('administrador');
    }

    public function test_admin_creates_a_collection_with_several_content_types(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/collections', ['name' => 'Cine y series', 'content_types' => ['movie', 'serie']])
            ->assertCreated()
            ->assertJsonPath('data.content_types', ['movie', 'serie']);
    }

    public function test_invalid_content_type_is_rejected(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/collections', ['name' => 'Mala', 'content_types' => ['movie', 'podcast']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content_types.1');
    }

    public function test_clearing_content_types_makes_the_collection_mixed(): void
    {
        Sanctum::actingAs($this->admin);
        $collection = Collection::create([
            'name' => 'Cine', 'slug' => 'cine', 'user_id' => $this->admin->id, 'content_types' => ['movie'],
        ]);

        $this->putJson("/api/collections/{$collection->id}", ['content_types' => ''])->assertOk();

        $this->assertNull($collection->fresh()->content_types);
    }

    public function test_section_filter_includes_collections_with_several_types(): void
    {
        $base = ['user_id' => $this->admin->id, 'is_active' => true];
        Collection::create([...$base, 'name' => 'Solo cine', 'slug' => 'solo-cine', 'content_types' => ['movie']]);
        Collection::create([...$base, 'name' => 'Cine y series', 'slug' => 'cine-y-series', 'content_types' => ['movie', 'serie']]);
        Collection::create([...$base, 'name' => 'Música', 'slug' => 'musica', 'content_types' => ['music']]);
        Collection::create([...$base, 'name' => 'Mixta', 'slug' => 'mixta']);

        $slugs = collect($this->getJson('/api/collections?content_type=serie')->assertOk()->json('data.data'))->pluck('slug');
        $this->assertEquals(['cine-y-series'], $slugs->all());

        $slugs = collect($this->getJson('/api/collections?content_type=movie')->json('data.data'))->pluck('slug')->sort()->values();
        $this->assertEquals(['cine-y-series', 'solo-cine'], $slugs->all());
    }

    public function test_content_list_filters_by_several_types_for_the_collection_picker(): void
    {
        Sanctum::actingAs($this->admin);
        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        // En SQLite el enum de contents.type sigue siendo el original (la migración
        // que añade serie/music es solo MySQL), así que basta con movie/album.
        foreach (['movie', 'album'] as $type) {
            Content::create(['genre_id' => $genre->id, 'title' => "T {$type}", 'slug' => "t-{$type}", 'type' => $type, 'release_year' => 2024]);
        }

        $types = collect($this->getJson('/api/content?types[]=music&types[]=album')->assertOk()->json('data.data'))->pluck('type');
        $this->assertEquals(['album'], $types->all());

        $this->assertCount(2, $this->getJson('/api/content?types[]=movie&types[]=album')->json('data.data'));

        $this->getJson('/api/content?types[]=podcast')->assertUnprocessable();
    }

    public function test_staff_sees_inactive_collections_but_visitors_do_not(): void
    {
        $base = ['user_id' => $this->admin->id];
        Collection::create([...$base, 'name' => 'Activa', 'slug' => 'activa', 'is_active' => true]);
        Collection::create([...$base, 'name' => 'Oculta', 'slug' => 'oculta', 'is_active' => false]);

        $this->assertEquals(['activa'], collect($this->getJson('/api/collections')->json('data.data'))->pluck('slug')->all());
        $this->getJson('/api/collections/oculta')->assertNotFound();

        // El panel manda el Bearer token a esta ruta pública
        $token = $this->admin->createToken('panel')->plainTextToken;
        $headers = ['Authorization' => "Bearer {$token}"];
        $slugs = collect($this->getJson('/api/collections?include_inactive=1', $headers)->json('data.data'))->pluck('slug')->sort()->values()->all();
        $this->assertEquals(['activa', 'oculta'], $slugs);
        // Sin el parámetro (front público con sesión de admin) solo las activas
        $this->assertEquals(['activa'], collect($this->getJson('/api/collections', $headers)->json('data.data'))->pluck('slug')->all());
        $this->getJson('/api/collections/oculta', $headers)->assertOk();
    }
}
