<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndLaporanApiTest extends TestCase
{
    use RefreshDatabase;

    private function createPassenger(string $email = 'wargi@example.com'): User
    {
        return User::create([
            'name' => 'Wargi Test',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'passenger',
        ]);
    }

    public function test_register_login_me_dan_logout_penumpang_bekerja(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Sabil Wargi',
            'email' => 'sabil.wargi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'passenger');

        $token = $registerResponse->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'sabil.wargi@example.com');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();

        $driver = User::create([
            'name' => 'Supir Test',
            'email' => 'supir@example.com',
            'password' => Hash::make('password123'),
            'role' => 'driver',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $driver->email,
            'password' => 'password123',
        ])->assertForbidden();
    }

    public function test_missing_token_table_rolls_back_registration_and_hides_database_details(): void
    {
        config(['app.debug' => true]);
        $existing = $this->createPassenger();
        $registration = [
            'name' => 'Penumpang',
            'email' => 'baru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
        $unavailable = [
            'success' => false,
            'message' => 'Layanan akun sedang tidak tersedia. Coba lagi nanti.',
        ];

        Schema::rename('api_tokens', 'api_tokens_backup');
        try {
            $this->postJson('/api/auth/register', $registration)
                ->assertStatus(503)->assertExactJson($unavailable);
            $this->assertDatabaseMissing('users', ['email' => $registration['email']]);
            $this->postJson('/api/auth/login', [
                'email' => $existing->email,
                'password' => 'password123',
            ])->assertStatus(503)->assertExactJson($unavailable);
        } finally {
            Schema::rename('api_tokens_backup', 'api_tokens');
        }

        $this->postJson('/api/auth/register', $registration)->assertCreated();
        $this->postJson('/api/auth/login', [
            'email' => $existing->email,
            'password' => 'password123',
        ])->assertOk();
        $this->assertDatabaseCount('api_tokens', 2);
    }

    public function test_laporan_publik_menampilkan_semua_status_secara_anonim_tanpa_jargon_ml(): void
    {
        $owner = $this->createPassenger();

        Laporan::create([
            'user_id' => $owner->id,
            'judul' => 'Tarif tidak jelas',
            'isi' => 'Ongkos diminta melebihi tarif jarak dekat di trayek dago.',
            'status' => 'selesai',
            'kategori_keluhan' => 'tarif',
            'tanggapan_admin' => 'Kami sudah mencatat laporan tarif tersebut.',
            'confidence_score' => 0.91,
            'klasifikasi_mode' => 'ml_mnb',
        ]);

        Laporan::create([
            'user_id' => $owner->id,
            'judul' => 'Angkot ngetem lama di pertigaan',
            'isi' => 'Sopir berhenti terlalu lama menunggu penumpang penuh sampai macet.',
            'status' => 'pending',
            'kategori_keluhan' => 'waktu_ngetem',
            'confidence_score' => 0.88,
            'klasifikasi_mode' => 'ml_mnb',
        ]);

        $response = $this->getJson('/api/laporan-publik?kategori=tarif');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(4, 'categories')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pelapor', 'Anonim')
            ->assertJsonPath('data.0.kategori_keluhan', 'tarif')
            ->assertJsonMissingPath('data.0.user_id')
            ->assertJsonMissingPath('data.0.confidence_score')
            ->assertJsonMissingPath('data.0.klasifikasi_mode');
    }

    public function test_penumpang_dapat_crud_laporan_dengan_klasifikasi_otomatis_dan_foto(): void
    {
        Storage::fake('public');

        $this->getJson('/api/laporan')->assertUnauthorized();

        $this->createPassenger();
        $login = $this->postJson('/api/auth/login', [
            'email' => 'wargi@example.com',
            'password' => 'password123',
        ])->assertOk();

        $token = $login->json('data.token');

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jCJkAAAAASUVORK5CYII=');

        $create = $this->withToken($token)->post('/api/laporan', [
            'judul' => 'Supir ugal-ugalan di jalan',
            'isi' => 'Pengemudi menyalip terlalu rapat dan tidak ramah kepada penumpang.',
            'bukti_foto' => UploadedFile::fake()->createWithContent('bukti.png', $png),
        ], ['Accept' => 'application/json']);

        $create->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.can_edit', true)
            ->assertJsonMissingPath('data.confidence_score');

        $id = $create->json('data.id');
        $laporan = Laporan::findOrFail($id);
        $this->assertNotNull($laporan->bukti_foto);
        $this->assertTrue(Storage::disk('public')->exists($laporan->bukti_foto));
        $this->get('/api/laporan-foto/' . basename($laporan->bukti_foto))->assertOk();

        $this->withToken($token)
            ->getJson('/api/laporan')
            ->assertOk()
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.pending', 1);

        $this->withToken($token)
            ->putJson("/api/laporan/{$id}", [
                'judul' => 'Kursi angkot rusak dan kotor',
                'isi' => 'Lantai kabin berlubang dan kursi sobek perlu segera diperbaiki.',
            ])
            ->assertOk()
            ->assertJsonPath('data.judul', 'Kursi angkot rusak dan kotor');

        $other = $this->createPassenger('lain@example.com');
        $otherLogin = $this->postJson('/api/auth/login', [
            'email' => $other->email,
            'password' => 'password123',
        ]);
        $otherToken = $otherLogin->json('data.token');

        $this->withToken($otherToken)
            ->deleteJson("/api/laporan/{$id}")
            ->assertForbidden();

        $this->withToken($token)
            ->deleteJson("/api/laporan/{$id}")
            ->assertOk();

        $this->assertFalse(Storage::disk('public')->exists($laporan->bukti_foto));
        $this->assertDatabaseMissing('laporans', ['id' => $id]);
    }
}
