@props(['laporan'])
@php
    $kategori = \App\Services\KlasifikasiKeluhanService::categories();
    $label = $kategori[$laporan->kategori_keluhan]['label'] ?? 'Belum Terklasifikasi';
    $warna = match ($laporan->kategori_keluhan) {
        'tarif' => 'bg-amber-50 text-amber-700',
        'perilaku_pengemudi' => 'bg-blue-50 text-blue-700',
        'waktu_ngetem' => 'bg-violet-50 text-violet-700',
        'kondisi_kendaraan' => 'bg-emerald-50 text-emerald-700',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center px-3 py-1 rounded-full text-xs font-bold break-words', $warna]) }}
      aria-label="Kategori{{ $laporan->klasifikasi_mode === 'simulasi' ? ' simulasi' : '' }}: {{ $label }}">
    {{ $label }}
</span>
