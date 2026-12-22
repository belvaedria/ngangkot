<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Angkot;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverTrackingController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        return $this->record($request, true);
    }

    public function update(Request $request): JsonResponse
    {
        return $this->record($request, false);
    }

    private function record(Request $request, bool $starting): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'driver' && $user->driverProfile?->status === 'verified', 403);

        $data = $request->validate([
            'angkot_id' => 'required|integer|min:1',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        DB::transaction(function () use ($user, $data, $starting) {
            // Serialize starts across vehicles belonging to the same driver.
            if ($starting) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            }
            $owned = Angkot::where('user_id', $user->id);
            $angkot = (clone $owned)->lockForUpdate()->findOrFail($data['angkot_id']);

            if ($starting) {
                $owned->whereKeyNot($angkot->id)->where('is_active', true)->update([
                    'is_active' => false, 'lat_sekarang' => null, 'lng_sekarang' => null,
                ]);
            } else {
                abort_unless($angkot->is_active, 409, 'Armada tidak sedang beroperasi.');
            }

            $angkot->is_active = true;
            $angkot->lat_sekarang = $data['latitude'];
            $angkot->lng_sekarang = $data['longitude'];
            // A stationary angkot must also refresh its last contact time.
            $angkot->updated_at = now();
            $angkot->save();
        });

        return response()->json([
            'success' => true,
            'message' => $starting ? 'Perjalanan berhasil dimulai.' : 'Lokasi berhasil diperbarui.',
            'updated_at' => now()->toISOString(),
        ]);
    }

    public function stop(Request $request): JsonResponse
    {
        // An owner may always stop sharing, even while awaiting re-verification.
        abort_unless($request->user()->role === 'driver', 403);
        $data = $request->validate(['angkot_id' => 'required|integer|min:1']);
        $angkot = Angkot::where('user_id', $request->user()->id)->findOrFail($data['angkot_id']);
        $angkot->is_active = false;
        $angkot->lat_sekarang = null;
        $angkot->lng_sekarang = null;
        $angkot->save();

        return response()->json(['success' => true, 'message' => 'Perjalanan berhasil diakhiri.']);
    }
}
