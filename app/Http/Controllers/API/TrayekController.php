<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Trayek;
use App\Models\Angkot;
use Illuminate\Http\Request;

class TrayekController extends Controller
{
    public function index(Request $request)
    {
        $query = Trayek::query();

        if ($request->has('q')) {
            $keyword = strtolower($request->q);

            $query->where(function ($q) use ($keyword) {
                $q->where('nama_trayek', 'like', "%{$keyword}%")
                    ->orWhere('kode_trayek', 'like', "%{$keyword}%")
                    ->orWhere('daftar_jalan', 'like', "%{$keyword}%");
            });
        }

        if (!$request->has('show_all')) {
            $query->where('tampil_di_menu', true);
        }

        return response()->json($query->get());
    }

    public function show($kode)
    {
        $trayek = Trayek::where('kode_trayek', $kode)->first();

        return $trayek
            ? response()->json($trayek)
            : response()->json([
                'message' => 'Not found'
            ], 404);
    }

    public function semuaAngkotAktif()
    {
        return response()->json(Angkot::query()
            ->where('is_active', true)
            ->whereNotNull('lat_sekarang')
            ->whereNotNull('lng_sekarang')
            ->where('updated_at', '>=', now()->subSeconds(90))
            ->get(['id', 'kode_trayek', 'plat_nomor', 'lat_sekarang', 'lng_sekarang', 'updated_at']))
            ->header('Cache-Control', 'no-store');
    }

    public function angkotAktif($trayekKode)
    {
        $trayek = Trayek::where(
            'kode_trayek',
            $trayekKode
        )->firstOrFail();

        $kodeTrayeks = [$trayek->kode_trayek];

        // Sertakan trayek arah sebaliknya.
        if (!empty($trayek->kode_balik)) {
            $kodeTrayeks[] = $trayek->kode_balik;
        }

        $kodeBalik = Trayek::where(
            'kode_balik',
            $trayekKode
        )->pluck('kode_trayek')->toArray();

        $kodeTrayeks = array_unique(
            array_merge($kodeTrayeks, $kodeBalik)
        );

        $angkots = Angkot::query()
            ->whereIn('kode_trayek', $kodeTrayeks)
            ->where('is_active', true)
            ->whereNotNull('lat_sekarang')
            ->whereNotNull('lng_sekarang')
            ->where('updated_at', '>=', now()->subSeconds(90))
            ->get([
                'id',
                'plat_nomor',
                'lat_sekarang',
                'lng_sekarang',
                'updated_at',
            ]);

        return response()->json($angkots)->header('Cache-Control', 'no-store');
    }
}
