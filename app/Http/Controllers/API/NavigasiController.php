<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPenumpang;
use App\Services\RouteFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NavigasiController extends Controller
{
    public function searchRoute(
        Request $request,
        RouteFinder $routeFinder
    ): JsonResponse {
        $validated = $request->validate([
            'lat_asal' => 'required|numeric|between:-90,90',
            'lng_asal' => 'required|numeric|between:-180,180',
            'lat_tujuan' => 'required|numeric|between:-90,90',
            'lng_tujuan' => 'required|numeric|between:-180,180',
            'nama_asal' => 'nullable|string|max:255',
            'nama_tujuan' => 'nullable|string|max:255',
        ]);

        $variants = $routeFinder->findVariants(
            latAsal: (float) $validated['lat_asal'],
            lngAsal: (float) $validated['lng_asal'],
            latTujuan: (float) $validated['lat_tujuan'],
            lngTujuan: (float) $validated['lng_tujuan'],
            walkRadius: 700,
            maxVariants: 6
        );

        if ($request->attributes->has('api_token')) {
            RiwayatPenumpang::create([
                'user_id' => $request->user()->id,
                'asal_nama' => $validated['nama_asal'] ?? 'Lokasi Saya',
                'tujuan_nama' => $validated['nama_tujuan'] ?? 'Tujuan',
                'asal_coords' => $validated['lat_asal'].','.$validated['lng_asal'],
                'tujuan_coords' => $validated['lat_tujuan'].','.$validated['lng_tujuan'],
                'rute_hasil_json' => $variants,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => count($variants) > 0
                ? 'Rute berhasil ditemukan.'
                : 'Tidak ditemukan rute yang sesuai.',
            'data' => [
                'asal' => [
                    'nama' => $validated['nama_asal'] ?? 'Lokasi Saya',
                    'lat' => (float) $validated['lat_asal'],
                    'lng' => (float) $validated['lng_asal'],
                ],
                'tujuan' => [
                    'nama' => $validated['nama_tujuan'] ?? 'Tujuan',
                    'lat' => (float) $validated['lat_tujuan'],
                    'lng' => (float) $validated['lng_tujuan'],
                ],
                'routes' => $variants,
            ],
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $validated = $request->validate(['before' => 'sometimes|integer|min:1']);
        $items = RiwayatPenumpang::where('user_id', $request->user()->id)
            ->when(isset($validated['before']), fn ($query) => $query->where('id', '<', $validated['before']))
            ->orderByDesc('id')
            ->limit(31)
            ->get(['id', 'asal_nama', 'tujuan_nama', 'asal_coords', 'tujuan_coords', 'created_at']);

        $page = $items->take(30);

        return response()->json([
            'success' => true,
            'next_before' => $items->count() > 30 ? $page->last()->id : null,
            'data' => $page->map(function (RiwayatPenumpang $item) {
                [$latAsal, $lngAsal] = explode(',', $item->asal_coords);
                [$latTujuan, $lngTujuan] = explode(',', $item->tujuan_coords);

                return [
                    'created_at' => $item->created_at,
                    'nama_asal' => $item->asal_nama,
                    'nama_tujuan' => $item->tujuan_nama,
                    'lat_asal' => (float) $latAsal,
                    'lng_asal' => (float) $lngAsal,
                    'lat_tujuan' => (float) $latTujuan,
                    'lng_tujuan' => (float) $lngTujuan,
                ];
            }),
        ]);
    }
}
