@extends('layouts.app_dashboard')
@include('layouts.menus.admin')

@section('title', 'Pusat Pengaduan')

@section('content')
<div class="flex-1 overflow-y-auto custom-scroll p-6 md:p-10 space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-3xl font-black text-slate-900">Pusat Pengaduan.</h1>
        <p class="text-slate-500 text-sm mt-1">Tinjau laporan masuk berdasarkan kategori, perbarui status penanganan, dan kirim tanggapan kepada penumpang.</p>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-start gap-3">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 mt-0.5"></i>
            <p class="font-semibold text-emerald-800">{{ session('success') }}</p>
        </div>
    @endif

    {{-- Pil Filter Kategori --}}
    <div class="flex items-center gap-2 overflow-x-auto whitespace-nowrap pb-1" aria-label="Filter kategori laporan">
        <a href="{{ route('admin.laporan.index') }}"
           class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $kategoriAktif === null ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
            Semua ({{ $totalLaporans }})
        </a>
        @foreach($kategoriLaporan as $kode => $kategori)
            <a href="{{ route('admin.laporan.index', ['kategori' => $kode]) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $kategoriAktif === $kode ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
                {{ $kategori['label'] }} ({{ $kategoriCounts[$kode] ?? 0 }})
            </a>
        @endforeach
        @if($belumTerklasifikasi > 0)
            <a href="{{ route('admin.laporan.index', ['kategori' => 'belum']) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $kategoriAktif === 'belum' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
                Belum Terklasifikasi ({{ $belumTerklasifikasi }})
            </a>
        @endif
    </div>

    {{-- Laporan List (Master-Detail 2 Kolom) --}}
    @if($laporans->isEmpty())
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-12 text-center">
            <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-1">{{ $kategoriAktif !== null ? 'Belum Ada Laporan pada Kategori Ini' : 'Belum Ada Laporan' }}</h3>
            <p class="text-slate-500">{{ $kategoriAktif !== null ? 'Pilih kategori lain atau tampilkan semua laporan.' : 'Belum ada laporan dari pengguna.' }}</p>
        </div>
    @else
        @php
            $updatedId = session('updated_laporan_id');
            $initialSelectedId = ($updatedId && $laporans->contains('id', $updatedId))
                ? $updatedId
                : $laporans->first()->id;
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" x-data="{ selectedId: {{ (int) $initialSelectedId }} }">
            {{-- Kolom Kiri: Antrean Laporan --}}
            <div class="lg:col-span-5 space-y-3">
                @foreach($laporans as $laporan)
                    <button type="button"
                            @click="selectedId = {{ $laporan->id }}"
                            :class="selectedId === {{ $laporan->id }} ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-100 hover:border-blue-200'"
                            class="w-full text-left bg-white rounded-2xl border shadow-sm p-4 space-y-2 transition">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if($laporan->status === 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu
                                    </span>
                                @elseif($laporan->status === 'diproses')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        Diproses
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Selesai
                                    </span>
                                @endif
                                <span class="text-xs text-slate-500 truncate">{{ $laporan->user->name ?? 'Penumpang' }}</span>
                            </div>
                            <x-laporan.kategori-badge :laporan="$laporan" />
                        </div>

                        <h3 class="font-bold text-sm text-slate-900">{{ $laporan->judul }}</h3>
                        <p class="text-xs text-slate-500 line-clamp-2">{{ $laporan->isi }}</p>
                        <p class="text-xs text-slate-400">{{ $laporan->created_at->format('d M Y') }}</p>
                    </button>
                @endforeach
            </div>

            {{-- Kolom Kanan: Detail & Form Tanggapan --}}
            <div class="lg:col-span-7 lg:sticky lg:top-6">
                @foreach($laporans as $laporan)
                    <div x-show="selectedId === {{ $laporan->id }}"
                         x-cloak
                         class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="text-xs font-semibold text-slate-400">Laporan #{{ $laporan->id }} &bull; {{ $laporan->created_at->format('d M Y, H:i') }}</span>
                                @if($laporan->status === 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Menunggu
                                    </span>
                                @elseif($laporan->status === 'diproses')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        Diproses
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Selesai
                                    </span>
                                @endif
                            </div>
                            <x-laporan.kategori-badge :laporan="$laporan" />
                        </div>

                        <div class="space-y-3">
                            <div>
                                <h2 class="text-xl font-extrabold text-slate-900">{{ $laporan->judul }}</h2>
                                <p class="text-xs text-slate-500 mt-1">Pelapor: <span class="font-semibold text-slate-700">{{ $laporan->user->name ?? 'Penumpang' }}</span></p>
                            </div>

                            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                                <p class="text-xs font-bold text-slate-500 uppercase mb-1.5">Isi Laporan</p>
                                <p class="text-slate-700 text-sm whitespace-pre-wrap leading-relaxed">{{ $laporan->isi }}</p>
                            </div>

                            @if($laporan->bukti_foto)
                                <div>
                                    <p class="text-xs font-bold text-slate-500 uppercase mb-2">Bukti Foto</p>
                                    <a href="{{ Storage::url($laporan->bukti_foto) }}" target="_blank">
                                        <img src="{{ Storage::url($laporan->bukti_foto) }}"
                                             alt="Bukti foto"
                                             class="max-h-52 rounded-xl border border-slate-200 hover:opacity-90 transition">
                                    </a>
                                </div>
                            @endif

                            @if($laporan->tanggapan_admin)
                                <div class="bg-blue-50 rounded-2xl p-4 border border-blue-100">
                                    <p class="text-xs font-bold text-blue-600 uppercase mb-1">Tanggapan Sebelumnya</p>
                                    <p class="text-blue-900 text-sm whitespace-pre-wrap leading-relaxed">{{ $laporan->tanggapan_admin }}</p>
                                </div>
                            @endif
                        </div>

                        {{-- Form Tanggapan --}}
                        <form action="{{ route('admin.laporan.update', $laporan) }}" method="POST" class="pt-4 border-t border-slate-100 space-y-4">
                            @csrf
                            @method('PUT')

                            <div>
                                <label for="status-{{ $laporan->id }}" class="text-xs font-bold text-slate-700 mb-1.5 block">Perbarui Status Penanganan</label>
                                <select id="status-{{ $laporan->id }}" name="status"
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-200">
                                    <option value="pending" {{ $laporan->status === 'pending' ? 'selected' : '' }}>Menunggu</option>
                                    <option value="diproses" {{ $laporan->status === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                                    <option value="selesai" {{ $laporan->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                            </div>

                            <div>
                                <label for="tanggapan-{{ $laporan->id }}" class="text-xs font-bold text-slate-700 mb-1.5 block">Tanggapan Admin</label>
                                <textarea id="tanggapan-{{ $laporan->id }}" name="tanggapan"
                                          rows="3"
                                          placeholder="Tulis tanggapan untuk pengguna..."
                                          class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-200 resize-none">{{ $laporan->tanggapan_admin }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="px-6 py-2.5 bg-blue-600 text-white text-sm font-bold rounded-xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition inline-flex items-center gap-2">
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                    Kirim Tanggapan
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        lucide.createIcons();
    });
</script>
@endpush
@endsection
