<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Angkot;
use App\Models\Trayek;
use Illuminate\Http\Request;

class DriverArmadaController extends Controller
{
    // Hanya pengemudi yang sudah diverifikasi admin    
    private function driverId(Request $request): int
    {
        $user = $request->user();
        abort_unless(
            $user->role === 'driver' && $user->driverProfile?->status === 'verified',
            403,
            'Akun belum diverifikasi.'
        );

        return $user->id;
    }

    public function trayeks(Request $request)
    {
        $this->driverId($request);

        return response()->json(Trayek::orderBy('nama_trayek')->get(['id', 'nama_trayek']));
    }

    public function index(Request $request)
    {
        $angkots = Angkot::with('trayek')
            ->where('user_id', $this->driverId($request))
            ->get();

        return response()->json($angkots->map(fn ($a) => [
            'id' => $a->id,
            'plate_number' => $a->plat_nomor,
            'trayek_id' => $a->trayek_id,
            'route_name' => $a->trayek?->nama_trayek ?? $a->kode_trayek,
        ]));
    }

    public function store(Request $request)
    {
        $userId = $this->driverId($request);
        $data = $this->validated($request);

        Angkot::create($data + ['user_id' => $userId, 'is_active' => false]);

        return response()->json(['message' => 'Armada ditambahkan'], 201);
    }

    public function update(Request $request, $id)
    {
        $angkot = Angkot::where('user_id', $this->driverId($request))->findOrFail($id);
        $angkot->update($this->validated($request, $angkot->id));

        return response()->json(['message' => 'Armada diperbarui']);
    }

    public function destroy(Request $request, $id)
    {
        Angkot::where('user_id', $this->driverId($request))->findOrFail($id)->delete();

        return response()->json(['message' => 'Armada dihapus']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'plat_nomor' => 'required|string|max:20|unique:angkots,plat_nomor,' . ($ignoreId ?? 'NULL'),
            'trayek_id' => 'required|exists:trayeks,id',
        ]);
        $data['kode_trayek'] = Trayek::findOrFail($data['trayek_id'])->kode_trayek;

        return $data;
    }
}