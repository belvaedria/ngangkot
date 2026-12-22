<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\RiwayatPenumpang;
use App\Models\User;
use App\Services\RouteFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationAccountTest extends TestCase
{
    use RefreshDatabase;

    private function passenger(string $token): User
    {
        $user = User::factory()->create();
        ApiToken::create([
            'user_id' => $user->id,
            'name' => 'mobile',
            'token' => hash('sha256', $token),
        ]);

        return $user;
    }

    public function test_search_history_is_private_and_includes_searches_without_routes(): void
    {
        $this->mock(RouteFinder::class)->shouldReceive('findVariants')->times(3)->andReturn([]);
        $owner = $this->passenger('owner');
        $other = $this->passenger('other');
        $search = [
            'nama_asal' => 'Stasiun Bandung', 'nama_tujuan' => 'Gedung Sate',
            'lat_asal' => -6.9126, 'lng_asal' => 107.6024,
            'lat_tujuan' => -6.9025, 'lng_tujuan' => 107.6188,
            'user_id' => $other->id,
        ];

        $this->getJson('/api/navigasi/riwayat')->assertUnauthorized();
        $this->postJson('/api/navigasi/cari', $search)->assertOk();
        $this->withToken('invalid')->postJson('/api/navigasi/cari', $search)->assertUnauthorized();
        $this->assertDatabaseCount('riwayat_penumpangs', 0);
        $this->withToken('owner')->postJson('/api/navigasi/cari', $search)->assertOk();
        $this->assertDatabaseHas('riwayat_penumpangs', ['user_id' => $owner->id, 'asal_nama' => 'Stasiun Bandung']);
        $search['nama_asal'] = 'Rumah';
        $this->postJson('/api/navigasi/cari', $search)->assertOk();
        $this->getJson('/api/navigasi/riwayat')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama_asal', 'Rumah')
            ->assertJsonPath('data.1.nama_tujuan', 'Gedung Sate')
            ->assertJsonPath('data.1.lat_tujuan', -6.9025)
            ->assertJsonMissingPath('data.0.rute_hasil_json');
        $this->withToken('other')->getJson('/api/navigasi/riwayat')->assertJsonCount(0, 'data');
    }

    public function test_older_searches_can_be_loaded_without_repeating_the_last_result(): void
    {
        $user = $this->passenger('owner');
        foreach (range(1, 31) as $number) {
            RiwayatPenumpang::create([
                'user_id' => $user->id,
                'asal_nama' => 'Rumah',
                'tujuan_nama' => "Tujuan $number",
                'asal_coords' => '-6.92,107.61',
                'tujuan_coords' => '-6.95,107.63',
                'rute_hasil_json' => [],
            ]);
        }

        $url = '/api/navigasi/riwayat';
        $before = $this->withToken('owner')->getJson($url)
            ->assertJsonCount(30, 'data')
            ->assertJsonPath('data.29.nama_tujuan', 'Tujuan 2')
            ->json('next_before');
        $this->getJson("$url?before=$before")->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_tujuan', 'Tujuan 1')
            ->assertJsonPath('next_before', null);
    }

    public function test_address_can_be_saved_by_google_id_without_a_details_request(): void
    {
        $owner = $this->passenger('owner');
        $this->passenger('other');
        $url = '/api/lokasi-tersimpan';
        $address = [
            'name' => 'Rumah',
            'address' => 'Jalan Gunung Satria No.7, Pasirkaliki, Kota Cimahi, Jawa Barat, Indonesia',
            'place_id' => str_repeat('A', 300).'==',
        ];

        $this->withToken('owner')->postJson($url, $address)
            ->assertCreated()->assertJsonPath('data.place_id', $address['place_id']);
        $this->assertDatabaseHas('lokasi_tersimpan', $address + [
            'user_id' => $owner->id, 'lat' => null, 'lng' => null,
        ]);

        $this->postJson($url, ['name' => 'Nama lain'] + $address)
            ->assertOk()->assertJsonPath('data.name', 'Rumah');
        $this->postJson($url, ['place_id' => 'ID_lain'] + $address)->assertCreated();
        $this->getJson($url)->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.address', $address['address']);
        $this->withToken('other')->getJson($url)->assertJsonCount(0, 'data');
        $this->postJson($url, $address)->assertCreated();
    }

    public function test_saved_locations_require_a_place_id_or_a_complete_coordinate_pair(): void
    {
        $this->passenger('owner');
        $url = '/api/lokasi-tersimpan';
        $address = ['name' => 'Rumah', 'address' => 'Jl. Gunung Satria No.7'];
        $this->withToken('owner')->postJson($url, $address)
            ->assertUnprocessable()->assertJsonValidationErrors(['lat', 'lng']);
        $this->postJson($url, $address + ['place_id' => '../invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('place_id');
        $this->postJson($url, $address + ['place_id' => 'Alamat', 'lat' => -6.9])
            ->assertUnprocessable()->assertJsonValidationErrors('lng');

        $pin = $address + ['lat' => -6.9, 'lng' => 107.6];
        $this->postJson($url, $pin)->assertCreated();
        $this->postJson($url, $pin + ['place_id' => 'Alamat'])->assertOk();
        $this->getJson($url)->assertJsonCount(1, 'data');
    }

    public function test_places_require_auth_and_are_unique_per_user_without_overwriting_labels(): void
    {
        $url = '/api/lokasi-tersimpan';
        $this->getJson($url)->assertUnauthorized();
        $this->postJson($url)->assertUnauthorized();
        $this->deleteJson("$url/1")->assertUnauthorized();

        $owner = $this->passenger('owner');
        $other = $this->passenger('other');
        $this->withToken('owner')->postJson($url, ['lat' => 99])->assertUnprocessable()
            ->assertJsonValidationErrors(['lat', 'lng', 'name', 'address']);

        $place = [
            'name' => 'Kantor', 'address' => 'Jl. Diponegoro', 'lat' => -6.9025,
            'lng' => 107.6188, 'user_id' => $other->id,
        ];
        $id = $this->postJson($url, $place)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('lokasi_tersimpan', ['id' => $id, 'user_id' => $owner->id]);
        $place['name'] = 'Gedung Sate';
        $this->postJson($url, $place)->assertOk()->assertJsonPath('data.name', 'Kantor');
        $this->getJson($url)->assertJsonCount(1, 'data')->assertJsonPath('data.0.lat', -6.9025);

        $this->withToken('other')->getJson($url)->assertJsonCount(0, 'data');
        $this->deleteJson("$url/$id")->assertNotFound();
        $this->postJson($url, $place)->assertCreated();
        $this->withToken('owner')->deleteJson("$url/$id")->assertNoContent();
        $this->getJson($url)->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('lokasi_tersimpan', 1);
    }
}
