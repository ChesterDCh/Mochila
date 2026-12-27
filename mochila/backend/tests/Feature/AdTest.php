<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\AdSetting;
use App\Models\Content;
use App\Models\Genre;
use App\Models\User;
use App\Services\VideoInspectorService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

class AdTest extends TestCase
{
    use RefreshDatabase;

    private Content $movie;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RoleSeeder::class);

        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $this->movie = Content::create([
            'genre_id' => $genre->id,
            'title' => 'Mi Película',
            'slug' => 'mi-pelicula',
            'type' => 'movie',
            'backdrop_url' => 'http://localhost/storage/backdrops/banner.jpg',
            'is_active' => true,
        ]);
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeAd(array $attributes = []): Ad
    {
        return Ad::create(array_merge([
            'title' => 'Anuncio',
            'media_type' => 'image',
            'media_path' => 'ads/anuncio.jpg',
            'target_url' => 'https://example.com',
            'display_seconds' => 8,
            'is_active' => true,
        ], $attributes));
    }

    /** ffprobe no puede leer los archivos falsos de los tests: se simula la duración. */
    private function fakeVideoDuration(?int $seconds): void
    {
        $this->mock(VideoInspectorService::class, function (MockInterface $mock) use ($seconds) {
            $mock->shouldReceive('getDuration')->andReturn($seconds);
        });
    }

    private function enableAds(int $skip = 5): void
    {
        AdSetting::current()->update(['enabled' => true, 'default_skip_seconds' => $skip]);
    }

    public function test_cliente_no_puede_gestionar_anuncios(): void
    {
        $this->actingAsRole('cliente');

        $this->getJson('/api/ads')->assertForbidden();
        $this->putJson('/api/ads/settings', ['enabled' => true])->assertForbidden();
    }

    public function test_moderador_no_puede_gestionar_anuncios(): void
    {
        $this->actingAsRole('moderador');

        $this->getJson('/api/ads')->assertForbidden();
        $this->post('/api/ads', [
            'title' => 'Banner',
            'media' => UploadedFile::fake()->image('banner.jpg'),
        ], ['Accept' => 'application/json'])->assertForbidden();
        $this->putJson('/api/ads/settings', ['enabled' => true])->assertForbidden();
    }

    public function test_moderador_no_cambia_los_anuncios_del_contenido(): void
    {
        $this->actingAsRole('moderador');
        $ad = $this->makeAd();

        $this->putJson("/api/content/{$this->movie->id}", [
            'title' => 'Mi Película editada',
            'ads_enabled' => false,
            'ad_id' => $ad->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Mi Película editada')
            ->assertJsonPath('data.ads_enabled', null)
            ->assertJsonPath('data.ad_id', null);
    }

    public function test_rechaza_videos_que_superan_la_duracion_maxima(): void
    {
        $this->actingAsRole('administrador');
        $this->fakeVideoDuration(181);

        $this->post('/api/ads', [
            'title' => 'Video largo',
            'media' => UploadedFile::fake()->create('largo.mp4', 500, 'video/mp4'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('media');

        $this->assertSame(0, Ad::count());
        $this->assertCount(0, Storage::disk('public')->files('ads'));
    }

    public function test_la_duracion_maxima_es_configurable(): void
    {
        $this->actingAsRole('administrador');
        $this->fakeVideoDuration(240);

        $this->putJson('/api/ads/settings', ['max_video_seconds' => 300])
            ->assertOk()
            ->assertJsonPath('data.max_video_seconds', 300);

        $this->post('/api/ads', [
            'title' => 'Video de 4 minutos',
            'media' => UploadedFile::fake()->create('cuatro.mp4', 500, 'video/mp4'),
        ], ['Accept' => 'application/json'])->assertCreated();
    }

    public function test_rechaza_videos_cuya_duracion_no_se_puede_leer(): void
    {
        $this->actingAsRole('administrador');
        $this->fakeVideoDuration(null);

        $this->post('/api/ads', [
            'title' => 'Video dañado',
            'media' => UploadedFile::fake()->create('danado.mp4', 500, 'video/mp4'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('media');
    }

    public function test_admin_crea_anuncio_de_video_y_de_imagen(): void
    {
        $this->actingAsRole('administrador');
        $this->fakeVideoDuration(30);

        $this->post('/api/ads', [
            'title' => 'Video promo',
            'media' => UploadedFile::fake()->create('promo.mp4', 500, 'video/mp4'),
            'target_url' => 'https://example.com/promo',
            'skip_after_seconds' => 3,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.media_type', 'video')
            ->assertJsonPath('data.duration_seconds', 30)
            ->assertJsonPath('data.skip_after_seconds', 3);

        $this->post('/api/ads', [
            'title' => 'Banner',
            'media' => UploadedFile::fake()->image('banner.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.media_type', 'image')
            ->assertJsonPath('data.duration_seconds', null)
            ->assertJsonPath('data.display_seconds', 8);

        $this->assertCount(2, Storage::disk('public')->files('ads'));
    }

    public function test_admin_cambia_la_configuracion_global(): void
    {
        $this->actingAsRole('administrador');

        $this->putJson('/api/ads/settings', ['enabled' => true, 'default_skip_seconds' => 10])
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.default_skip_seconds', 10);
    }

    public function test_sin_anuncios_si_el_ajuste_global_esta_apagado(): void
    {
        $this->makeAd();

        $this->getJson('/api/content/mi-pelicula/ad')->assertOk()->assertJsonPath('data', null);
    }

    public function test_devuelve_anuncio_con_el_salto_global_si_el_anuncio_no_define_uno(): void
    {
        $this->enableAds(7);
        $ad = $this->makeAd();

        $this->getJson('/api/content/mi-pelicula/ad')
            ->assertOk()
            ->assertJsonPath('data.id', $ad->id)
            ->assertJsonPath('data.skip_after_seconds', 7);
    }

    public function test_el_salto_del_anuncio_tiene_prioridad_sobre_el_global(): void
    {
        $this->enableAds(7);
        $this->makeAd(['skip_after_seconds' => 0]);

        $this->getJson('/api/content/mi-pelicula/ad')->assertJsonPath('data.skip_after_seconds', 0);
    }

    public function test_sin_anuncios_si_el_contenido_los_desactiva(): void
    {
        $this->enableAds();
        $this->makeAd();
        $this->movie->update(['ads_enabled' => false]);

        $this->getJson('/api/content/mi-pelicula/ad')->assertJsonPath('data', null);
    }

    public function test_sin_anuncios_en_musica(): void
    {
        $this->enableAds();
        $this->makeAd();
        $this->movie->update(['type' => 'music']);

        $this->getJson('/api/content/mi-pelicula/ad')->assertJsonPath('data', null);
    }

    public function test_ignora_anuncios_inactivos_o_fuera_de_vigencia(): void
    {
        $this->enableAds();
        $this->makeAd(['is_active' => false]);
        $this->makeAd(['starts_at' => now()->addDay()]);
        $this->makeAd(['ends_at' => now()->subDay()]);

        $this->getJson('/api/content/mi-pelicula/ad')->assertJsonPath('data', null);

        $vigente = $this->makeAd(['starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);

        $this->getJson('/api/content/mi-pelicula/ad')->assertJsonPath('data.id', $vigente->id);
    }

    public function test_usa_el_anuncio_fijado_en_el_contenido(): void
    {
        $this->enableAds();
        $this->makeAd(['title' => 'Otro']);
        $fijo = $this->makeAd(['title' => 'Fijo']);
        $this->movie->update(['ad_id' => $fijo->id]);

        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/api/content/mi-pelicula/ad')->assertJsonPath('data.id', $fijo->id);
        }
    }

    public function test_admin_fija_anuncio_y_desactiva_en_el_contenido(): void
    {
        $this->actingAsRole('administrador');
        $ad = $this->makeAd();

        $this->putJson("/api/content/{$this->movie->id}", ['ads_enabled' => false, 'ad_id' => $ad->id])
            ->assertOk()
            ->assertJsonPath('data.ads_enabled', false)
            ->assertJsonPath('data.ad_id', $ad->id);
    }

    public function test_registra_impresiones_y_clics(): void
    {
        $ad = $this->makeAd();

        $this->postJson("/api/ads/{$ad->id}/impression")->assertOk();
        $this->postJson("/api/ads/{$ad->id}/impression")->assertOk();
        $this->postJson("/api/ads/{$ad->id}/click")->assertOk();

        $ad->refresh();
        $this->assertSame(2, $ad->impressions_count);
        $this->assertSame(1, $ad->clicks_count);
    }

    public function test_eliminar_anuncio_libera_los_contenidos_que_lo_fijaban(): void
    {
        $this->actingAsRole('administrador');
        Storage::disk('public')->put('ads/anuncio.jpg', 'bytes');
        $ad = $this->makeAd();
        $this->movie->update(['ad_id' => $ad->id]);

        $this->deleteJson("/api/ads/{$ad->id}")->assertOk();

        $this->assertNull($this->movie->fresh()->ad_id);
        Storage::disk('public')->assertMissing('ads/anuncio.jpg');
    }
}
