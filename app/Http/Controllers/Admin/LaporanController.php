<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Services\KlasifikasiKeluhanService;
use Illuminate\Http\Request;

class LaporanController extends Controller {
    public function index(Request $request) {
        $allLaporans = Laporan::with('user')->latest()->get();
        $totalLaporans = $allLaporans->count();
        $kategoriLaporan = KlasifikasiKeluhanService::categories();
        $kategoriCodes = array_keys($kategoriLaporan);

        $kategoriCounts = [];
        foreach ($kategoriCodes as $kode) {
            $kategoriCounts[$kode] = $allLaporans->where('kategori_keluhan', $kode)->count();
        }

        $kategoriAktif = $request->query('kategori');
        if (! is_string($kategoriAktif) || ! in_array($kategoriAktif, [...$kategoriCodes, 'belum'], true)) {
            $kategoriAktif = null;
        }
        $belumTerklasifikasi = $allLaporans->whereNull('kategori_keluhan')->count();
        $laporans = $allLaporans;
        if ($kategoriAktif !== null) {
            $laporans = $kategoriAktif === 'belum'
                ? $allLaporans->whereNull('kategori_keluhan')->values()
                : $allLaporans->where('kategori_keluhan', $kategoriAktif)->values();
        }

        return view('admin.laporan.index', compact(
            'laporans',
            'kategoriLaporan',
            'kategoriAktif',
            'belumTerklasifikasi',
            'totalLaporans',
            'kategoriCounts'
        ));
    }
    public function update(Request $request, $id) {
        $laporan = Laporan::findOrFail($id);
        $laporan->update([
            'status' => $request->status, // 'pending' / 'diproses' / 'selesai'
            'tanggapan_admin' => $request->tanggapan
        ]);
        return back()
            ->with('success', 'Tanggapan dikirim')
            ->with('updated_laporan_id', $laporan->id);
    }
}
