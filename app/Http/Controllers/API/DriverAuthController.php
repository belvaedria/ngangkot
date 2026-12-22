<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Angkot;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DriverAuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'], // otomatis di-hash oleh model
                'role' => 'driver',
            ]);

            $user->driverProfile()->create([
                'phone' => $data['phone'],
                'city' => $data['city'],
                'status' => 'pending',
            ]);
        });

        return response()->json(['message' => 'Registrasi berhasil'], 201);
    }

    public function login(Request $request)
    {
        $request->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', strtolower($request->email))->first();

        if (!$user || $user->role !== 'driver' || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        return response()->json([
            'token' => $user->createToken('mobile-driver')->plainTextToken,
            'driver' => $this->format($user),
        ]);
    }

    public function me(Request $request)
    {
        abort_unless($request->user()->role === 'driver', 403);

        return response()->json(['driver' => $this->format($request->user())]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'driver', 403);
        $profile = $user->driverProfile()->firstOrCreate([], ['status' => 'pending']);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:255',
            'nomor_sim' => 'required|string|max:50',
            'alamat_domisili' => 'required|string|max:255',
            'foto_ktp' => ($profile->foto_ktp ? 'nullable' : 'required') . '|image|max:2048',
            'foto_sim' => ($profile->foto_sim ? 'nullable' : 'required') . '|image|max:2048',
        ]);

        $user->update(['name' => $data['name']]);
        unset($data['name'], $data['foto_ktp'], $data['foto_sim']);

        if ($request->hasFile('foto_ktp')) {
            $data['foto_ktp'] = $request->file('foto_ktp')->store('driver/ktp', 'local');
        }
        if ($request->hasFile('foto_sim')) {
            $data['foto_sim'] = $request->file('foto_sim')->store('driver/sim', 'local');
        }

        $profile->fill($data);

        // Diperiksa ulang jika dokumen berubah atau sebelumnya ditolak
        if ($profile->isDirty(['nomor_sim', 'foto_ktp', 'foto_sim']) || $profile->status === 'rejected') {
            $profile->status = 'pending';
        }
        $profile->save();

        return response()->json(['driver' => $this->format($user)]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'driver', 403);
        Angkot::where('user_id', $user->id)->where('is_active', true)->update([
            'is_active' => false, 'lat_sekarang' => null, 'lng_sekarang' => null,
        ]);
        $user->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    private function format(User $user): array
    {
        $profile = $user->driverProfile()->first();

        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $profile?->phone,
            'city' => $profile?->city,
            'nomor_sim' => $profile?->nomor_sim,
            'alamat' => $profile?->alamat_domisili,
            'status' => $profile?->status ?? 'pending',
        ];
    }
}