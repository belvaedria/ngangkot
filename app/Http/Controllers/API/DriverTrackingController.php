
<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Angkot;
use Illuminate\Http\Request;

class DriverTrackingController extends Controller
{
    private function authorizeTracking(Request $request): void
    {
        // Autentikasi sementara khusus development lokal.
        abort_unless(app()->environment('local'), 403);

        $token = (string) config('services.driver_tracking.token');

        abort_unless(
            $token !== '' &&
            hash_equals($token, (string) $request->bearerToken()),
            401,
            'Token tracking tidak valid.'
        );
    }

    private function getAngkot(Request $request): Angkot
    {
        $this->authorizeTracking($request);

        $request->validate([
            'angkot_id' => 'required|integer',
        ]);

        // Armada pengujian milik Driver Soleh.
        return Angkot::where('id', $request->angkot_id)
            ->where('id', 1)
            ->where('user_id', 3)
            ->firstOrFail();
    }

    private function validateLocation(Request $request): array
    {
        return $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
    }

    public function start(Request $request)
    {
        $angkot = $this->getAngkot($request);
        $location = $this->validateLocation($request);

        $angkot->lat_sekarang = $location['latitude'];
        $angkot->lng_sekarang = $location['longitude'];
        $angkot->is_active = true;
        $angkot->save();

        return response()->json([
            'success' => true,
            'message' => 'Perjalanan berhasil dimulai.',
            'data' => $angkot,
        ]);
    }

    public function update(Request $request)
    {
        $angkot = $this->getAngkot($request);
        $location = $this->validateLocation($request);

        $updated = Angkot::where('id', $angkot->id)
            ->where('is_active', true)
            ->update([
                'lat_sekarang' => $location['latitude'],
                'lng_sekarang' => $location['longitude'],
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'Armada tidak sedang beroperasi.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lokasi berhasil diperbarui.',
            'updated_at' => now()->toISOString(),
        ]);
    }

    public function stop(Request $request)
    {
        $angkot = $this->getAngkot($request);

        $angkot->is_active = false;
        $angkot->lat_sekarang = null;
        $angkot->lng_sekarang = null;
        $angkot->save();

        return response()->json([
            'success' => true,
            'message' => 'Perjalanan berhasil diakhiri.',
        ]);
    }
}
