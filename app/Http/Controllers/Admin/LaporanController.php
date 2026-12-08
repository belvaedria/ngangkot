<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Services\KlasifikasiKeluhanService;
use Illuminate\Http\Request;

class LaporanController extends Controller {
    public function index(Request $request) {
        $laporans = Laporan::with('user')->latest()->get();
        $kategoriLaporan = KlasifikasiKeluhanService::categories();
        $kategoriAktif = $request->query('kategori');
        if (! is_string($kategoriAktif) || ! in_array($kategoriAktif, [...array_keys($kategoriLaporan), 'belum'], true)) {
            $kategoriAktif = null;
        }
        $belumTerklasifikasi = $laporans->whereNull('kategori_keluhan')->count();
        if ($kategoriAktif !== null) {
            $laporans = $kategoriAktif === 'belum'
                ? $laporans->whereNull('kategori_keluhan')->values()
                : $laporans->where('kategori_keluhan', $kategoriAktif)->values();
        }

        return view('admin.laporan.index', compact('laporans', 'kategoriLaporan', 'kategoriAktif', 'belumTerklasifikasi'));
    }
    public function update(Request $request, $id) {
        $laporan = Laporan::findOrFail($id);
        $laporan->update([
            'status' => $request->status, // 'diproses' / 'selesai'
            'tanggapan_admin' => $request->tanggapan
        ]);
        return back()->with('success', 'Tanggapan dikirim');
    }
}
