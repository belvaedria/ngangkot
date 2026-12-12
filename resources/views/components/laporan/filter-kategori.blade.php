@props([
    'kategoriLaporan',
    'kategoriAktif' => null,
    'belumTerklasifikasi' => 0,
    'counts' => null,
    'answeredCounts' => null,
    'heading' => 'Kategori Masalah',
    'subtitle' => 'Lihat laporan berdasarkan kategori layanan.',
    'showReset' => true,
    'queryExtra' => [],
])
@php
    $warna = [
        'tarif' => 'bg-amber-100 text-amber-700',
        'perilaku_pengemudi' => 'bg-blue-100 text-blue-700',
        'waktu_ngetem' => 'bg-violet-100 text-violet-700',
        'kondisi_kendaraan' => 'bg-emerald-100 text-emerald-700',
    ];
@endphp
<section class="bg-white rounded-2xl border border-slate-100 p-5 mb-6" aria-label="Filter kategori laporan">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-bold text-slate-900">{{ $heading }}</h2>
            <p class="text-xs text-slate-500 mt-1">{{ $subtitle }}</p>
        </div>
        @if($showReset && $kategoriAktif !== null)
            <a href="{{ request()->fullUrlWithQuery(array_merge($queryExtra, ['kategori' => null])) }}" class="text-xs font-semibold text-blue-600 py-2">Tampilkan semua</a>
        @endif
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
        @foreach($kategoriLaporan as $kode => $kategori)
            @php
                $targetKategori = $kategoriAktif === $kode ? null : $kode;
            @endphp
            <a href="{{ request()->fullUrlWithQuery(array_merge($queryExtra, ['kategori' => $targetKategori])) }}"
               aria-current="{{ $kategoriAktif === $kode ? 'true' : 'false' }}"
               class="flex items-center gap-3 p-4 rounded-xl border transition {{ $kategoriAktif === $kode ? 'bg-blue-50 border-blue-400' : 'bg-slate-50 border-slate-100 hover:border-blue-200' }}">
                <span class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center {{ $warna[$kode] }}">
                    <i data-lucide="{{ $kategori['icon'] }}" class="w-5 h-5" aria-hidden="true"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center gap-2 flex-wrap">
                        <span class="text-sm font-bold text-slate-900">{{ $kategori['label'] }}</span>
                        @if(is_array($counts))
                            <span class="text-xs px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600">{{ $counts[$kode] ?? 0 }} laporan</span>
                        @endif
                    </span>
                    <span class="block text-xs text-slate-500 mt-0.5">{{ $kategori['description'] }}</span>
                    @if(is_array($answeredCounts))
                        <span class="block text-xs font-semibold text-emerald-600 mt-1">{{ $answeredCounts[$kode] ?? 0 }} sudah ditanggapi</span>
                    @endif
                </span>
                <i data-lucide="chevron-right" class="w-4 h-4 shrink-0 text-slate-400" aria-hidden="true"></i>
            </a>
        @endforeach
    </div>
    @if($belumTerklasifikasi > 0)
        <div class="flex flex-wrap items-center justify-end gap-2 mt-3">
            <a href="{{ request()->fullUrlWithQuery(array_merge($queryExtra, ['kategori' => $kategoriAktif === 'belum' ? null : 'belum'])) }}" class="text-xs font-semibold text-slate-600 py-1 {{ $kategoriAktif === 'belum' ? 'underline' : '' }}">
                Belum Terklasifikasi ({{ $belumTerklasifikasi }})
            </a>
        </div>
    @endif
</section>
