@props(['kategoriLaporan', 'kategoriAktif' => null, 'belumTerklasifikasi' => 0])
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
            <h2 class="font-bold text-slate-900">Pilih Jenis Masalah</h2>
            <p class="text-xs text-slate-500 mt-1">Telusuri laporan berdasarkan kategori layanan.</p>
        </div>
        @if($kategoriAktif !== null)
            <a href="{{ request()->fullUrlWithQuery(['kategori' => null]) }}" class="text-xs font-semibold text-blue-600 py-2">Tampilkan semua</a>
        @endif
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
        @foreach($kategoriLaporan as $kode => $kategori)
            <a href="{{ request()->fullUrlWithQuery(['kategori' => $kategoriAktif === $kode ? null : $kode]) }}"
               aria-current="{{ $kategoriAktif === $kode ? 'true' : 'false' }}"
               class="flex items-center gap-3 p-3 rounded-xl border transition {{ $kategoriAktif === $kode ? 'bg-blue-50 border-blue-400' : 'bg-slate-50 border-transparent hover:border-blue-200' }}">
                <span class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center {{ $warna[$kode] }}">
                    <i data-lucide="{{ $kategori['icon'] }}" class="w-5 h-5" aria-hidden="true"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-bold text-slate-900">{{ $kategori['label'] }}</span>
                    <span class="block text-xs text-slate-500 mt-0.5">{{ $kategori['description'] }}</span>
                </span>
                <i data-lucide="arrow-right" class="w-4 h-4 shrink-0 text-blue-600" aria-hidden="true"></i>
            </a>
        @endforeach
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 mt-3">
        <p class="text-xs text-slate-500">Kategori masih dalam mode simulasi.</p>
        @if($belumTerklasifikasi > 0)
            <a href="{{ request()->fullUrlWithQuery(['kategori' => $kategoriAktif === 'belum' ? null : 'belum']) }}" class="text-xs font-semibold text-slate-600 py-1 {{ $kategoriAktif === 'belum' ? 'underline' : '' }}">
                Belum Terklasifikasi ({{ $belumTerklasifikasi }})
            </a>
        @endif
    </div>
</section>
