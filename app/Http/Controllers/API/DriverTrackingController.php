<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Angkot;
use App\Models\RiwayatPengemudi;
use Illuminate\Http\Request;

class DriverTrackingController extends Controller
{
    public function start(Request $request)
    {
        $angkot = $this->angkot($request);
        $position = $this->position($request);

        // Satu pengemudi hanya boleh punya satu angkot aktif
        Angkot::where('user_id', $angkot->user_id)->update(['is_active' => false]);
        $angkot->forceFill($position + ['is_active' => true])->save();

        // Catat riwayat (tabel yang sama dengan web)
        $this->closeSessions($angkot->user_id);
        RiwayatPengemudi::create([
            'user_id' => $angkot->user_id,
            'angkot_id' => $angkot->id,
            'waktu_mulai' => now(),
            'jarak_tempuh_km' => 0,
            'path_history_json' => [[$position['lat_sekarang'], $position['lng_sekarang']]],
        ]);

        return response()->json(['success' => true]);
    }

    public function update(Request $request)
    {
        $angkot = $this->angkot($request);
        $position = $this->position($request);

        if (!$angkot->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Armada tidak sedang beroperasi.',
            ], 409);
        }

        // updated_at selalu diperbarui walaupun angkot diam
        $angkot->forceFill($position + ['updated_at' => now()])->save();

        $session = RiwayatPengemudi::where('user_id', $angkot->user_id)
            ->whereNull('waktu_selesai')->latest('id')->first();

        if ($session) {
            $path = $session->path_history_json ?? [];
            $point = [(float) $position['lat_sekarang'], (float) $position['lng_sekarang']];
            if ($path) {
                $session->jarak_tempuh_km += $this->distanceKm(end($path), $point);
            }
            $path[] = $point;
            $session->path_history_json = $path;
            $session->save();
        }

        return response()->json(['success' => true]);
    }

    public function stop(Request $request)
    {
        $angkot = $this->angkot($request);
        $angkot->forceFill([
            'is_active' => false,
            'lat_sekarang' => null,
            'lng_sekarang' => null,
        ])->save();
        $this->closeSessions($angkot->user_id);

        return response()->json(['success' => true]);
    }

    private function closeSessions(int $userId): void
    {
        RiwayatPengemudi::where('user_id', $userId)
            ->whereNull('waktu_selesai')
            ->update(['waktu_selesai' => now()]);
    }

    // Jarak dua titik [lat, lng] dengan rumus Haversine
    private function distanceKm(array $a, array $b): float
    {
        $dLat = deg2rad($b[0] - $a[0]);
        $dLng = deg2rad($b[1] - $a[1]);
        $h = sin($dLat / 2) ** 2
            + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($h), sqrt(1 - $h));
    }

    private function angkot(Request $request): Angkot
    {
        $user = $request->user();
        abort_unless(
            $user->role === 'driver' && $user->driverProfile?->status === 'verified',
            403,
            'Akun belum diverifikasi.'
        );

        return Angkot::where('user_id', $user->id)->findOrFail($request->input('angkot_id'));
    }

    private function position(Request $request): array
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        return [
            'lat_sekarang' => $data['latitude'],
            'lng_sekarang' => $data['longitude'],
        ];
    }
}