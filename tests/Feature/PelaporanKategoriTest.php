<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\LaporanDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PelaporanKategoriTest extends TestCase
{
    use RefreshDatabase;

    private function penumpang(): User
    {
        return User::factory()->create(['role' => 'passenger']);
    }

    private function laporan(User $owner, array $attributes = []): Laporan
    {
        return Laporan::create(array_merge([
            'user_id' => $owner->id,
            'judul' => 'Keluhan perjalanan',
            'isi' => 'Ada kejadian selama perjalanan yang perlu ditinjau lebih lanjut.',
            'status' => 'pending',
        ], $attributes));
    }

    public function test_create_classifies_on_server_and_preserves_optional_photo_and_pending_status(): void
    {
        Storage::fake('public');
        $user = $this->penumpang();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jCJkAAAAASUVORK5CYII=');
        $response = $this->actingAs($user)->post(route('passenger.laporan.store'), [
            'judul' => 'Ongkos perjalanan berbeda',
            'isi' => 'Pengemudi meminta tarif berbeda dari yang sudah disampaikan.',
            'bukti_foto' => UploadedFile::fake()->createWithContent('bukti.png', $png),
            'kategori_keluhan' => 'perilaku_pengemudi',
            'status' => 'selesai',
        ]);
        $response->assertSessionHasNoErrors()->assertRedirect(route('passenger.laporan.index'));
        $report = Laporan::sole();
        $this->assertSame($user->id, $report->user_id);
        $this->assertSame('pending', $report->status);
        $this->assertSame('tarif', $report->kategori_keluhan);
        $this->assertSame('ml_mnb', $report->klasifikasi_mode);
        $this->assertNotNull($report->confidence_score);
        $this->assertGreaterThan(0.35, (float) $report->confidence_score);
        $this->assertTrue(Storage::disk('public')->exists($report->bukti_foto));

        $this->post(route('passenger.laporan.store'), [
            'judul' => 'Informasi perjalanan', 'isi' => 'Pengalaman selama perjalanan perlu ditinjau lebih lanjut.',
        ])->assertSessionHasNoErrors();
        $this->assertNull(Laporan::latest('id')->first()->kategori_keluhan);
    }

    public function test_edit_reclassifies_only_own_pending_report_and_preserves_other_fields(): void
    {
        $user = $this->penumpang();
        $report = $this->laporan($user, ['kategori_keluhan' => 'tarif', 'bukti_foto' => 'laporan/bukti-lama.png', 'tanggapan_admin' => 'Catatan yang sudah ada.']);
        $this->actingAs($user)->put(route('passenger.laporan.update', $report), [
            'judul' => 'Jok kendaraan rusak', 'isi' => 'Jok di dalam kendaraan rusak dan membuat perjalanan kurang nyaman.', 'status' => 'selesai',
        ])->assertSessionHasNoErrors()->assertRedirect(route('passenger.laporan.index'));
        $report->refresh();
        $this->assertSame('kondisi_kendaraan', $report->kategori_keluhan);
        $this->assertSame('pending', $report->status);
        $this->assertSame('laporan/bukti-lama.png', $report->bukti_foto);
        $this->assertSame('Catatan yang sudah ada.', $report->tanggapan_admin);

        $this->put(route('passenger.laporan.update', $report), [
            'judul' => 'Pengalaman perjalanan', 'isi' => 'Pengalaman perjalanan saya ingin diperiksa lebih lanjut.',
        ])->assertSessionHasNoErrors();
        $this->assertNull($report->fresh()->kategori_keluhan);

        $this->put(route('passenger.laporan.update', $report), [
            'judul' => 'Ongkosnya ga sesuai', 'isi' => 'masa disuruh bayar lebih padahal biasanya ga segitu',
        ])->assertSessionHasNoErrors();
        $this->assertSame('tarif', $report->fresh()->kategori_keluhan);
    }

    public function test_ownership_still_blocks_show_edit_update_and_delete(): void
    {
        $owner = $this->penumpang();
        $report = $this->laporan($owner);
        $this->actingAs($this->penumpang());
        $this->get(route('passenger.laporan.show', $report))->assertForbidden();
        $this->get(route('passenger.laporan.edit', $report))->assertForbidden();
        $this->put(route('passenger.laporan.update', $report), ['judul' => 'Ongkos', 'isi' => 'Ongkos perjalanan tidak sesuai informasi.'])->assertForbidden();
        $this->delete(route('passenger.laporan.destroy', $report))->assertForbidden();
        $this->assertModelExists($report);
        $this->assertSame('Keluhan perjalanan', $report->fresh()->judul);
    }

    public function test_processed_and_finished_reports_still_cannot_be_edited_or_deleted(): void
    {
        $user = $this->penumpang();
        $this->actingAs($user);
        foreach (['diproses', 'selesai'] as $status) {
            $report = $this->laporan($user, ['status' => $status, 'kategori_keluhan' => 'tarif']);
            $this->get(route('passenger.laporan.edit', $report))->assertRedirect(route('passenger.laporan.index'));
            $this->put(route('passenger.laporan.update', $report), ['judul' => 'Jok rusak', 'isi' => 'Jok di dalam kendaraan rusak dan tidak nyaman.'])->assertRedirect(route('passenger.laporan.index'));
            $this->delete(route('passenger.laporan.destroy', $report))->assertRedirect(route('passenger.laporan.index'));
            $this->assertSame('tarif', $report->fresh()->kategori_keluhan);
            $this->assertSame($status, $report->fresh()->status);
        }
    }

    public function test_existing_input_validation_still_rejects_invalid_reports(): void
    {
        $this->actingAs($this->penumpang());
        $this->post(route('passenger.laporan.store'), ['judul' => '', 'isi' => str_repeat('a', 19)])->assertSessionHasErrors(['judul', 'isi']);
        $this->post(route('passenger.laporan.store'), [
            'judul' => 'Ongkos tidak jelas', 'isi' => 'Ongkos perjalanan tidak dijelaskan sebelum naik.',
            'bukti_foto' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('bukti_foto');
        $this->assertDatabaseCount('laporans', 0);
    }

    public function test_filter_remains_scoped_to_owner_and_summary_and_update_notification_are_not_filtered(): void
    {
        $user = $this->penumpang();
        $tarif = $this->laporan($user, ['judul' => 'Ongkos tidak jelas', 'kategori_keluhan' => 'tarif']);
        $update = $this->laporan($user, [
            'judul' => 'Jok rusak', 'kategori_keluhan' => 'kondisi_kendaraan', 'status' => 'diproses',
            'tanggapan_admin' => 'Sedang ditinjau.', 'created_at' => now()->subDay(), 'updated_at' => now(),
        ]);
        $legacy = $this->laporan($user);
        $this->laporan($this->penumpang(), ['judul' => 'Laporan milik orang lain', 'kategori_keluhan' => 'tarif']);
        $response = $this->actingAs($user)->get(route('passenger.laporan.index', ['kategori' => 'tarif']));
        $response->assertOk()->assertViewHas('laporans', fn ($reports) => $reports->modelKeys() === [$tarif->id]);
        $response->assertViewHas('statusCounts', ['pending' => 2, 'diproses' => 1, 'selesai' => 0]);
        $response->assertViewHas('recentUpdates', fn ($reports) => $reports->contains('id', $update->id));
        $response->assertDontSee('Laporan milik orang lain')
            ->assertDontSee('Kategori masih dalam mode simulasi.');
        $this->get(route('passenger.laporan.index', ['kategori' => 'belum']))
            ->assertOk()->assertViewHas('laporans', fn ($reports) => $reports->modelKeys() === [$legacy->id]);
        $this->assertNull($legacy->fresh()->kategori_keluhan);
        $this->assertNull($legacy->fresh()->klasifikasi_mode);
        $this->get(route('passenger.laporan.index', ['kategori' => ['tarif']]))->assertOk()->assertViewHas('kategoriAktif', null);
    }

    public function test_public_reports_tab_shows_all_statuses_anonymously_without_exposing_owners(): void
    {
        $viewer = $this->penumpang();
        $otherUser = User::factory()->create([
            'name' => 'Rahasia Pelapor Lain',
            'email' => 'rahasia.pelapor@ngangkot.test',
            'role' => 'passenger',
        ]);

        $this->laporan($otherUser, [
            'judul' => 'Ongkos sore hari tidak sesuai',
            'isi' => 'Tarif diminta lebih tinggi pada jalur Cicaheum-Ledeng.',
            'kategori_keluhan' => 'tarif',
            'status' => 'pending',
        ]);
        $this->laporan($otherUser, [
            'judul' => 'Kembalian uang pecahan besar kurang',
            'isi' => 'Uang kembalian dari ongkos angkot tidak diberikan penuh.',
            'kategori_keluhan' => 'tarif',
            'status' => 'diproses',
            'tanggapan_admin' => 'Sedang ditindaklanjuti ke koordinator trayek.',
        ]);
        $this->laporan($otherUser, [
            'judul' => 'Tarif jarak dekat tidak jelas',
            'isi' => 'Pengemudi meminta tarif tanpa penjelasan di awal.',
            'kategori_keluhan' => 'tarif',
            'status' => 'selesai',
            'tanggapan_admin' => 'Perkiraan tarif tersedia pada halaman Edukasi.',
        ]);
        $this->laporan($otherUser, [
            'judul' => 'Pintu angkot macet saat hujan',
            'isi' => 'Pintu sulit ditutup rapat saat penumpang naik.',
            'kategori_keluhan' => 'kondisi_kendaraan',
            'status' => 'pending',
        ]);

        $overview = $this->actingAs($viewer)->get(route('passenger.laporan.index', ['tab' => 'publik']));
        $overview->assertOk()
            ->assertSee('Kondisi Kendaraan')
            ->assertDontSee('Kondisi Kendaraan/Fasilitas')
            ->assertDontSee('Kategori masih dalam mode simulasi.');

        $tarifPublik = $this->actingAs($viewer)->get(route('passenger.laporan.index', [
            'tab' => 'publik',
            'kategori' => 'tarif',
        ]));
        $tarifPublik->assertOk()
            ->assertSee('Ongkos sore hari tidak sesuai')
            ->assertSee('Kembalian uang pecahan besar kurang')
            ->assertSee('Tarif jarak dekat tidak jelas')
            ->assertSee('Sedang ditindaklanjuti ke koordinator trayek.')
            ->assertSee('Perkiraan tarif tersedia pada halaman Edukasi.')
            ->assertDontSee('Pintu angkot macet saat hujan')
            ->assertDontSee('Rahasia Pelapor Lain')
            ->assertDontSee('rahasia.pelapor@ngangkot.test');

        $laporanSaya = $this->actingAs($viewer)->get(route('passenger.laporan.index'));
        $laporanSaya->assertOk()
            ->assertDontSee('Ongkos sore hari tidak sesuai')
            ->assertDontSee('Kembalian uang pecahan besar kurang');
    }

    public function test_admin_can_filter_and_reply_without_changing_classification(): void
    {
        $owner = $this->penumpang();
        $report = $this->laporan($owner, ['kategori_keluhan' => 'tarif', 'confidence_score' => 0.8542, 'klasifikasi_mode' => 'ml_mnb']);
        $this->laporan($owner, ['kategori_keluhan' => 'kondisi_kendaraan']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.laporan.index', ['kategori' => 'tarif']))
            ->assertOk()
            ->assertViewHas('laporans', fn ($reports) => $reports->modelKeys() === [$report->id])
            ->assertDontSee('85.42%')
            ->assertDontSee('85%');
        $this->put(route('admin.laporan.update', $report), ['status' => 'diproses', 'tanggapan' => 'Laporan tarif sedang kami tinjau.'])->assertRedirect();
        $report->refresh();
        $this->assertSame('diproses', $report->status);
        $this->assertSame('Laporan tarif sedang kami tinjau.', $report->tanggapan_admin);
        $this->assertSame('tarif', $report->kategori_keluhan);
        $this->actingAs($owner)->get(route('passenger.laporan.show', $report))
            ->assertOk()
            ->assertSee('Laporan tarif sedang kami tinjau.')
            ->assertDontSee('Kategori simulasi')
            ->assertDontSee('85%');
    }

    public function test_guest_and_role_restrictions_remain_in_place(): void
    {
        $this->get(route('passenger.laporan.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'driver']))->get(route('passenger.laporan.index'))->assertForbidden();
        $this->actingAs($this->penumpang())->get(route('admin.laporan.index'))->assertForbidden();
    }

    public function test_pending_report_deletion_still_removes_its_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('laporan/contoh.png', 'foto-contoh');
        $owner = $this->penumpang();
        $report = $this->laporan($owner, ['bukti_foto' => 'laporan/contoh.png', 'kategori_keluhan' => 'tarif']);
        $this->actingAs($owner)->delete(route('passenger.laporan.destroy', $report))->assertRedirect(route('passenger.laporan.index'));
        $this->assertModelMissing($report);
        $this->assertFalse(Storage::disk('public')->exists('laporan/contoh.png'));
    }

    public function test_demo_seeder_is_repeatable_and_does_not_modify_existing_reports(): void
    {
        $existing = $this->laporan($this->penumpang(), ['status' => 'selesai', 'tanggapan_admin' => 'Tanggapan asli.']);
        $before = $existing->fresh()->getAttributes();
        $this->seed(LaporanDemoSeeder::class);
        $this->seed(LaporanDemoSeeder::class);
        $this->assertSame($before, $existing->fresh()->getAttributes());
        $demo = User::where('email', 'laporan.demo@ngangkot.test')->sole();
        $warga = User::where('email', 'warga.demo@ngangkot.test')->sole();
        $this->assertSame(5, Laporan::where('user_id', $demo->id)->count());
        $this->assertSame(4, Laporan::where('user_id', $demo->id)->whereNotNull('kategori_keluhan')->count());
        $this->assertSame(4, Laporan::where('user_id', $warga->id)->count());
        $this->assertSame(4, Laporan::where('user_id', $warga->id)->whereNotNull('kategori_keluhan')->count());
        $this->assertDatabaseCount('laporans', 10);
        $this->assertDatabaseCount('users', 4);
    }
}
