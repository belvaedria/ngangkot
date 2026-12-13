<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EdukasiController extends Controller
{
    /**
     * Mengembalikan daftar materi edukasi (Tips, Panduan, dan FAQ) untuk klien mobile.
     */
    public function index(Request $request): JsonResponse
    {
        $artikels = Artikel::whereIn('kategori', ['tips', 'panduan', 'faq'])
            ->latest()
            ->get();

        $faqs = Faq::whereIn('target', ['penumpang', 'umum'])->get();

        $items = [];

        foreach ($artikels as $artikel) {
            $items[] = [
                'id' => 'artikel-' . $artikel->id,
                'title' => $artikel->judul,
                'content' => $artikel->konten,
                'category' => $artikel->kategori,
                'source' => 'artikel',
                'target_label' => $artikel->kategori === 'faq' ? 'FAQ' : ucfirst($artikel->kategori),
                'image_url' => $artikel->gambar ? asset('storage/' . $artikel->gambar) : null,
                'updated_at' => optional($artikel->updated_at)->toIso8601String(),
            ];
        }

        foreach ($faqs as $faq) {
            $items[] = [
                'id' => 'faq-' . $faq->id,
                'title' => $faq->pertanyaan,
                'content' => $faq->jawaban,
                'category' => 'faq',
                'source' => 'faq',
                'target_label' => $faq->target === 'penumpang' ? 'Penumpang' : 'Umum',
                'image_url' => null,
                'updated_at' => optional($faq->updated_at)->toIso8601String(),
            ];
        }

        $meta = [
            'total' => count($items),
            'tips' => count(array_filter($items, fn (array $item) => $item['category'] === 'tips')),
            'panduan' => count(array_filter($items, fn (array $item) => $item['category'] === 'panduan')),
            'faq' => count(array_filter($items, fn (array $item) => $item['category'] === 'faq')),
        ];

        $kategori = $request->query('kategori');
        if (is_string($kategori) && in_array($kategori, ['tips', 'panduan', 'faq'], true)) {
            $items = array_filter(
                $items,
                fn (array $item) => $item['category'] === $kategori
            );
        }

        $query = trim((string) $request->query('q', ''));
        if ($query !== '') {
            $needle = mb_strtolower($query);
            $items = array_filter($items, function (array $item) use ($needle) {
                $title = mb_strtolower((string) $item['title']);
                $content = mb_strtolower((string) $item['content']);

                return str_contains($title, $needle) || str_contains($content, $needle);
            });
        }

        return response()->json([
            'success' => true,
            'data' => array_values($items),
            'meta' => $meta,
        ]);
    }
}
