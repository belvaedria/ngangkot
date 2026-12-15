<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Services\KlasifikasiKeluhanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    public function publik(Request $request): JsonResponse
    {
        $categoriesMeta = KlasifikasiKeluhanService::categories();
        $categoryCodes = array_keys($categoriesMeta);

        $allPublic = Laporan::query()
            ->select([
                'id',
                'judul',
                'isi',
                'status',
                'kategori_keluhan',
                'tanggapan_admin',
                'created_at',
                'updated_at',
            ])
            ->whereNotNull('kategori_keluhan')
            ->latest()
            ->get();

        $categories = [];
        foreach ($categoriesMeta as $code => $info) {
            $perCategory = $allPublic->where('kategori_keluhan', $code);
            $categories[] = [
                'code' => $code,
                'label' => $info['label'],
                'description' => $info['description'],
                'total' => $perCategory->count(),
                'answered_count' => $perCategory
                    ->filter(fn (Laporan $item) => filled($item->tanggapan_admin))
                    ->count(),
            ];
        }

        $kategori = $request->query('kategori');
        $filtered = $allPublic;
        if (is_string($kategori) && in_array($kategori, $categoryCodes, true)) {
            $filtered = $allPublic->where('kategori_keluhan', $kategori)->values();
        }

        return response()->json([
            'success' => true,
            'categories' => $categories,
            'data' => $filtered
                ->map(fn (Laporan $item) => $this->serializePublic($item, $categoriesMeta))
                ->values(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $categoriesMeta = KlasifikasiKeluhanService::categories();
        $categoryCodes = array_keys($categoriesMeta);

        $allOwn = Laporan::where('user_id', $user->id)
            ->latest()
            ->get();

        $summary = [
            'total' => $allOwn->count(),
            'pending' => $allOwn->where('status', 'pending')->count(),
            'diproses' => $allOwn->where('status', 'diproses')->count(),
            'selesai' => $allOwn->where('status', 'selesai')->count(),
        ];

        $kategori = $request->query('kategori');
        $filtered = $allOwn;
        if (is_string($kategori) && in_array($kategori, [...$categoryCodes, 'belum'], true)) {
            $filtered = $kategori === 'belum'
                ? $allOwn->whereNull('kategori_keluhan')->values()
                : $allOwn->where('kategori_keluhan', $kategori)->values();
        }

        $categories = [];
        foreach ($categoriesMeta as $code => $info) {
            $categories[] = [
                'code' => $code,
                'label' => $info['label'],
                'description' => $info['description'],
                'total' => $allOwn->where('kategori_keluhan', $code)->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'categories' => $categories,
            'data' => $filtered
                ->map(fn (Laporan $item) => $this->serializeOwn($item, $categoriesMeta))
                ->values(),
        ]);
    }

    public function store(Request $request, KlasifikasiKeluhanService $klasifikasi): JsonResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'min:20'],
            'bukti_foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ], [
            'judul.required' => 'Judul laporan wajib diisi.',
            'judul.max' => 'Judul laporan maksimal 255 karakter.',
            'isi.required' => 'Isi laporan wajib diisi.',
            'isi.min' => 'Isi laporan minimal 20 karakter.',
            'bukti_foto.image' => 'File harus berupa gambar.',
            'bukti_foto.mimes' => 'Format gambar harus jpeg, png, jpg, atau gif.',
            'bukti_foto.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $path = null;
        if ($request->hasFile('bukti_foto')) {
            $path = $request->file('bukti_foto')->store('laporan', 'public');
        }

        $laporan = Laporan::create([
            'user_id' => $request->user()->id,
            'judul' => trim($validated['judul']),
            'isi' => trim($validated['isi']),
            'bukti_foto' => $path,
            'status' => 'pending',
            ...$klasifikasi->classify($validated['judul'], $validated['isi']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dikirim! Terima kasih atas kontribusi Anda.',
            'data' => $this->serializeOwn($laporan, KlasifikasiKeluhanService::categories()),
        ], 201);
    }

    public function update(Request $request, Laporan $laporan, KlasifikasiKeluhanService $klasifikasi): JsonResponse
    {
        if ($laporan->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke laporan ini.',
            ], 403);
        }

        if ($laporan->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Laporan yang sedang diproses atau selesai tidak dapat diedit.',
            ], 422);
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'min:20'],
            'bukti_foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ], [
            'judul.required' => 'Judul laporan wajib diisi.',
            'judul.max' => 'Judul laporan maksimal 255 karakter.',
            'isi.required' => 'Isi laporan wajib diisi.',
            'isi.min' => 'Isi laporan minimal 20 karakter.',
            'bukti_foto.image' => 'File harus berupa gambar.',
            'bukti_foto.mimes' => 'Format gambar harus jpeg, png, jpg, atau gif.',
            'bukti_foto.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $path = $laporan->bukti_foto;
        if ($request->hasFile('bukti_foto')) {
            if ($laporan->bukti_foto) {
                Storage::disk('public')->delete($laporan->bukti_foto);
            }
            $path = $request->file('bukti_foto')->store('laporan', 'public');
        }

        $laporan->update([
            'judul' => trim($validated['judul']),
            'isi' => trim($validated['isi']),
            'bukti_foto' => $path,
            ...$klasifikasi->classify($validated['judul'], $validated['isi']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil diperbarui.',
            'data' => $this->serializeOwn($laporan->fresh(), KlasifikasiKeluhanService::categories()),
        ]);
    }

    public function foto(string $filename): BinaryFileResponse|JsonResponse
    {
        $safeName = basename($filename);
        $path = 'laporan/' . $safeName;

        if (! Storage::disk('public')->exists($path)) {
            return response()->json([
                'success' => false,
                'message' => 'Foto laporan tidak ditemukan.',
            ], 404);
        }

        return response()->file(Storage::disk('public')->path($path), [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function destroy(Request $request, Laporan $laporan): JsonResponse
    {
        if ($laporan->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke laporan ini.',
            ], 403);
        }

        if ($laporan->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Laporan yang sedang diproses atau selesai tidak dapat dihapus.',
            ], 422);
        }

        if ($laporan->bukti_foto) {
            Storage::disk('public')->delete($laporan->bukti_foto);
        }

        $laporan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dihapus.',
        ]);
    }

    /**
     * @param  array<string, array{label: string, description: string, icon: string}>  $categoriesMeta
     * @return array<string, mixed>
     */
    private function serializeOwn(Laporan $laporan, array $categoriesMeta): array
    {
        $code = $laporan->kategori_keluhan;

        return [
            'id' => $laporan->id,
            'judul' => $laporan->judul,
            'isi' => $laporan->isi,
            'status' => $laporan->status,
            'status_label' => $laporan->status_label,
            'kategori_keluhan' => $code,
            'kategori_label' => $code !== null ? ($categoriesMeta[$code]['label'] ?? null) : null,
            'tanggapan_admin' => $laporan->tanggapan_admin,
            'bukti_foto_url' => $laporan->bukti_foto ? url('/api/laporan-foto/' . basename($laporan->bukti_foto)) : null,
            'can_edit' => $laporan->status === 'pending',
            'created_at' => optional($laporan->created_at)->toIso8601String(),
            'updated_at' => optional($laporan->updated_at)->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, array{label: string, description: string, icon: string}>  $categoriesMeta
     * @return array<string, mixed>
     */
    private function serializePublic(Laporan $laporan, array $categoriesMeta): array
    {
        $code = $laporan->kategori_keluhan;

        return [
            'id' => $laporan->id,
            'judul' => $laporan->judul,
            'isi' => $laporan->isi,
            'status' => $laporan->status,
            'status_label' => $laporan->status_label,
            'kategori_keluhan' => $code,
            'kategori_label' => $code !== null ? ($categoriesMeta[$code]['label'] ?? null) : null,
            'tanggapan_admin' => $laporan->tanggapan_admin,
            'pelapor' => 'Anonim',
            'created_at' => optional($laporan->created_at)->toIso8601String(),
            'updated_at' => optional($laporan->updated_at)->toIso8601String(),
        ];
    }
}
