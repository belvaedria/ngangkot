<?php

namespace Tests\Feature;

use App\Models\Angkot;
use App\Models\Trayek;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_downloads_show_only_available_packages_with_their_current_size(): void
    {
        $disk = Storage::fake('local');
        $this->get('/')->assertOk()
            ->assertSeeTextInOrder(['Masuk ke Aplikasi', 'Download Aplikasi Mobile', 'Download Aplikasi Mobile untuk Pengemudi'])
            ->assertSeeText('Belum tersedia')
            ->assertDontSee('href="'.route('apk.download', 'penumpang').'"', false);
        $this->get('/unduh/penumpang')->assertNotFound();

        $disk->put('releases/ngangkot.apk', str_repeat('a', 1_500_000));
        $disk->put('releases/ngangkot-pengemudi.apk', '');
        $this->get('/')->assertSeeText('1,5 MB')->assertSeeText('Belum tersedia');
        $this->get('/unduh/pengemudi')->assertNotFound();
        $disk->put('releases/ngangkot-pengemudi.apk', str_repeat('b', 2_200_000));
        $this->get('/')->assertSeeTextInOrder(['1,5 MB', '2,2 MB'])->assertDontSeeText('Belum tersedia');
        $this->get('/unduh/penumpang')->assertOk()->assertDownload('ngangkot.apk')
            ->assertHeader('Content-Type', 'application/vnd.android.package-archive');
        $this->get('/unduh/pengemudi')->assertOk()->assertDownload('ngangkot-pengemudi.apk');
        $this->get('/unduh/lain')->assertNotFound();
    }

    public function test_local_flutter_web_preflight_and_api_health(): void
    {
        $this->getJson('/api/health')->assertOk()->assertExactJson(['status' => 'ok']);
        $this->options('/api/driver/tracking/start', [], [
            'Origin' => 'http://localhost:53920',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:53920');
        $this->get('/api/health', ['Origin' => 'https://other.example'])->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    private function driver(string $status = 'verified'): User
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverProfile()->create(['status' => $status]);

        return $driver;
    }

    private function fleet(User $driver, string $plate = 'D 1234 AA'): Angkot
    {
        $route = Trayek::firstOrCreate(['kode_trayek' => 'TEST-14'], [
            'nama_trayek' => 'Gunung Batu - Stasiun Hall',
            'lat_asal' => -6.9, 'lng_asal' => 107.6,
            'lat_tujuan' => -6.92, 'lng_tujuan' => 107.62,
            'harga' => 5000,
        ]);

        return Angkot::create([
            'user_id' => $driver->id, 'trayek_id' => $route->id,
            'kode_trayek' => $route->kode_trayek, 'plat_nomor' => $plate,
        ]);
    }

    public function test_remote_driver_token_allows_passengers_to_see_only_the_active_vehicle(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.15']);
        $driver = $this->driver();
        $first = $this->fleet($driver);
        $second = $this->fleet($driver, 'D 5678 BB');
        $token = $this->postJson('/api/driver/login', [
            'email' => $driver->email, 'password' => 'password',
        ])->assertOk()->json('token');
        $headers = ['Authorization' => "Bearer $token"];
        $position = ['angkot_id' => $second->id, 'latitude' => -6.912, 'longitude' => 107.615];
        $base = '/api/driver/tracking/';
        $this->postJson($base.'update', $position, $headers)->assertConflict();
        $this->postJson($base.'start', ['angkot_id' => $first->id] + $position, $headers)->assertOk();
        $this->postJson($base.'start', $position, $headers)->assertOk();
        $this->getJson('/api/angkot-aktif')->assertJsonCount(1)->assertJsonPath('0.id', $second->id);
        $this->travel(80)->seconds();
        $this->postJson($base.'update', $position, $headers)->assertOk();
        $this->travel(20)->seconds();
        $this->getJson('/api/trayek/TEST-14/angkot-aktif')->assertJsonPath('0.lat_sekarang', -6.912);
        $this->travel(71)->seconds();
        $this->getJson('/api/angkot-aktif')->assertExactJson([]);
        $this->postJson($base.'stop', ['angkot_id' => $second->id], $headers)->assertOk();
        $this->postJson($base.'update', $position, $headers)->assertConflict();
        $this->assertNull($second->fresh()->lat_sekarang);
        $this->postJson($base.'start', $position, $headers)->assertOk();
        $this->postJson('/api/driver/logout', [], $headers)->assertOk();
        $this->getJson('/api/angkot-aktif')->assertExactJson([]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_tracking_requires_a_verified_driver_and_their_own_vehicle(): void
    {
        $vehicle = $this->fleet($this->driver());
        $payload = ['angkot_id' => $vehicle->id, 'latitude' => -6.91, 'longitude' => 107.62];
        $this->postJson('/api/driver/tracking/start', $payload)->assertUnauthorized();
        foreach ([$this->driver('pending'), User::factory()->create()] as $actor) {
            $this->actingAs($actor, 'sanctum')->postJson('/api/driver/tracking/start', $payload)->assertForbidden();
        }

        $this->actingAs($this->driver(), 'sanctum');
        foreach (['start', 'update', 'stop'] as $action) {
            $this->postJson('/api/driver/tracking/'.$action, $payload)->assertNotFound();
        }
        $this->assertFalse($vehicle->fresh()->is_active);
    }

    public function test_driver_documents_require_the_owner_or_admin(): void
    {
        $disk = Storage::fake('local');
        $driver = $this->driver();
        $profile = $driver->driverProfile;
        $profile->update(['foto_ktp' => 'driver/ktp/example.png']);
        $disk->put($profile->foto_ktp, 'document');
        $url = route('driver.document', [$profile, 'ktp']);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->driver())->get($url)->assertForbidden();
        $this->actingAs($driver)->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk();
    }

    public function test_public_documents_are_moved_only_on_request_without_overwriting_private_files(): void
    {
        $private = Storage::fake('local');
        $public = Storage::fake('public');
        $ktp = 'driver/ktp/example.jpg';
        $sim = 'driver/sim/example.jpg';
        $public->put($ktp, 'ktp');
        $public->put($sim, 'sim');
        $public->put('artikel/image.jpg', 'artikel');
        $private->put($sim, 'existing');

        $this->artisan('ngangkot:privatkan-dokumen')->assertSuccessful();
        $public->assertExists($ktp);
        $private->assertMissing($ktp);
        $this->artisan('ngangkot:privatkan-dokumen --apply')->assertFailed();
        $public->assertMissing($ktp);
        $this->assertSame('ktp', $private->get($ktp));
        $this->assertSame('existing', $private->get($sim));
        $this->assertSame('sim', $public->get($sim));

        $private->put($sim, 'sim');
        $this->artisan('ngangkot:privatkan-dokumen --apply')->assertSuccessful();
        $public->assertMissing($sim);
        $public->assertExists('artikel/image.jpg');
        $this->artisan('ngangkot:privatkan-dokumen --apply')->assertSuccessful();
    }
}
