@extends('layouts.app_dashboard')
@include('layouts.menus.passenger')

@section('title', 'Laporan Saya - Ngangkot')

@section('content')
<div class="flex-1 overflow-y-auto custom-scroll p-6 md:p-8">
<div class="bg-slate-50 min-h-screen">
    <div class="max-w-6xl mx-auto">
        
        {{-- Header Section --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 mb-2">Pelaporan Layanan</h1>
                <p class="text-slate-600">Telusuri laporan yang sudah ada atau pantau riwayat laporanmu.</p>
            </div>
            <a href="{{ route('passenger.laporan.create') }}"
               class="mt-4 md:mt-0 inline-flex items-center gap-2 px-6 py-3 bg-blue-600 text-white font-bold rounded-2xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition">
                <i data-lucide="plus" class="w-5 h-5"></i>
                Buat Laporan Baru
            </a>
        </div>

        {{-- Alert Messages --}}
        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-start gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 mt-0.5"></i>
                <div>
                    <p class="font-semibold text-emerald-800">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-start gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 mt-0.5"></i>
                <div>
                    <p class="font-semibold text-rose-800">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        {{-- Notifikasi Update Baru --}}
        @if(session('info'))
            <div class="mb-6 p-4 bg-blue-50 border-2 border-blue-300 rounded-2xl flex items-start gap-3 animate-pulse">
                <i data-lucide="bell" class="w-5 h-5 text-blue-600 mt-0.5"></i>
                <div>
                    <p class="font-bold text-blue-900">{{ session('info') }}</p>
                    <p class="text-sm text-blue-600 mt-1">Laporan dengan badge "BARU" telah ditanggapi oleh admin.</p>
                </div>
            </div>
        @endif

        {{-- Navigasi 2 Tab: Laporan Saya & Laporan Publik --}}
        <div class="flex items-center gap-2 border-b border-slate-200 pb-3 mb-6 overflow-x-auto whitespace-nowrap" role="tablist" aria-label="Menu tab pelaporan">
            <a href="{{ route('passenger.laporan.index') }}"
               role="tab"
               aria-selected="{{ $tabAktif === 'saya' ? 'true' : 'false' }}"
               class="px-4 py-2.5 rounded-xl text-sm font-bold transition {{ $tabAktif === 'saya' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
                Laporan Saya ({{ $totalLaporanSaya }})
            </a>
            <a href="{{ route('passenger.laporan.index', ['tab' => 'publik']) }}"
               role="tab"
               aria-selected="{{ $tabAktif === 'publik' ? 'true' : 'false' }}"
               class="px-4 py-2.5 rounded-xl text-sm font-bold transition {{ $tabAktif === 'publik' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
                Laporan Publik
            </a>
        </div>

        @if($tabAktif === 'publik')
            @if($kategoriAktif === null)
                <x-laporan.filter-kategori
                    :kategori-laporan="$kategoriLaporan"
                    :kategori-aktif="null"
                    :belum-terklasifikasi="0"
                    heading="Kategori Masalah"
                    subtitle="Lihat laporan dan tanggapan yang sudah ada berdasarkan kategori sebelum membuat laporan baru."
                    :counts="$publikCounts"
                    :answered-counts="$publikAnsweredCounts"
                    :show-reset="false"
                    :query-extra="['tab' => 'publik']" />
            @else
                <div class="bg-white rounded-2xl border border-slate-100 p-5 mb-6 space-y-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <a href="{{ route('passenger.laporan.index', ['tab' => 'publik']) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:border-blue-300 hover:text-blue-600 transition">
                                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                                Semua Kategori
                            </a>
                            <h2 class="text-lg font-extrabold text-slate-900">Laporan Publik: {{ $kategoriLaporan[$kategoriAktif]['label'] }}</h2>
                            @php
                                $warnaBadge = match ($kategoriAktif) {
                                    'tarif' => 'bg-amber-50 text-amber-700',
                                    'perilaku_pengemudi' => 'bg-blue-50 text-blue-700',
                                    'waktu_ngetem' => 'bg-violet-50 text-violet-700',
                                    'kondisi_kendaraan' => 'bg-emerald-50 text-emerald-700',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $warnaBadge }}">
                                {{ $kategoriLaporan[$kategoriAktif]['label'] }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-2">Nama pelapor tidak ditampilkan untuk menjaga privasi.</p>
                    </div>

                    <div class="rounded-xl bg-blue-50 border border-blue-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs space-y-1">
                            <p class="font-bold text-slate-900">Masalahmu sudah terjawab dari tanggapan di bawah? Kamu tidak perlu melapor ulang.</p>
                            <p class="text-slate-600">Jika kejadian yang kamu alami berbeda atau belum tercantum, silakan buat laporan baru.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($kategoriAktif === 'tarif')
                                <a href="{{ route('passenger.edukasi.index') }}"
                                   class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-600 transition">
                                    Lihat Perkiraan Tarif
                                </a>
                            @endif
                            <a href="{{ route('passenger.laporan.create') }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                Buat Laporan Baru
                            </a>
                        </div>
                    </div>
                </div>

                @if($laporanPublik->isEmpty())
                    <div class="bg-white rounded-3xl p-10 border border-slate-100 shadow-sm text-center">
                        <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-1">Belum Ada Laporan pada Kategori Ini</h3>
                        <p class="text-sm text-slate-500 mb-5">Belum ada laporan publik yang tercatat untuk kategori {{ $kategoriLaporan[$kategoriAktif]['label'] }}.</p>
                        <a href="{{ route('passenger.laporan.create') }}"
                           class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 text-white text-sm font-bold rounded-xl hover:bg-blue-700 transition">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            Buat Laporan Baru
                        </a>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($laporanPublik as $laporan)
                            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-3">
                                <div class="flex items-center gap-3 flex-wrap">
                                    @if($laporan->status === 'pending')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Menunggu
                                        </span>
                                    @elseif($laporan->status === 'diproses')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                            Sedang Diproses
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Selesai
                                        </span>
                                    @endif
                                    <span class="text-xs text-slate-400">{{ $laporan->created_at->format('d M Y') }}</span>
                                </div>

                                <div>
                                    <h3 class="text-base font-bold text-slate-900">{{ $laporan->judul }}</h3>
                                    <p class="text-sm text-slate-600 mt-1 leading-relaxed">{{ $laporan->isi }}</p>
                                </div>

                                @if($laporan->tanggapan_admin)
                                    <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200">
                                        <p class="text-xs font-bold text-emerald-700 mb-1">Tanggapan Admin</p>
                                        <p class="text-sm text-emerald-900 leading-relaxed">{{ $laporan->tanggapan_admin }}</p>
                                    </div>
                                @else
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-500">
                                        Laporan ini sedang menunggu peninjauan Admin.
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        @else
            {{-- Stats Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                @php
                    $pending = $statusCounts['pending'];
                    $diproses = $statusCounts['diproses'];
                    $selesai = $statusCounts['selesai'];
                @endphp

                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center">
                            <i data-lucide="clock" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900">{{ $pending }}</p>
                            <p class="text-sm text-slate-500">Menunggu</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-xl flex items-center justify-center">
                            <i data-lucide="loader" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900">{{ $diproses }}</p>
                            <p class="text-sm text-slate-500">Diproses</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center">
                            <i data-lucide="check-circle" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900">{{ $selesai }}</p>
                            <p class="text-sm text-slate-500">Selesai</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filter Kategori Ringkas (Laporan Saya) --}}
            <div class="flex items-center gap-2 mb-5 overflow-x-auto whitespace-nowrap pb-1" aria-label="Filter kategori laporan saya">
                <a href="{{ route('passenger.laporan.index') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $kategoriAktif === null ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
                    Semua
                </a>
                @foreach($kategoriLaporan as $kode => $kategori)
                    <a href="{{ route('passenger.laporan.index', ['kategori' => $kode]) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $kategoriAktif === $kode ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
                        {{ $kategori['label'] }}
                    </a>
                @endforeach
                @if($belumTerklasifikasi > 0)
                    <a href="{{ route('passenger.laporan.index', ['kategori' => 'belum']) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $kategoriAktif === 'belum' ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:border-blue-300' }}">
                        Belum Terklasifikasi ({{ $belumTerklasifikasi }})
                    </a>
                @endif
            </div>

            <h2 class="text-sm font-bold text-slate-700 mb-3">{{ $kategoriAktif !== null ? 'Hasil penyaringan' : 'Semua laporan' }} ({{ $laporans->count() }})</h2>

            {{-- Laporan List --}}
            @if($laporans->isEmpty())
                <div class="bg-white rounded-3xl p-12 border border-slate-100 shadow-sm text-center">
                    <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i data-lucide="file-text" class="w-10 h-10 text-slate-400"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-900 mb-2">{{ $kategoriAktif !== null ? 'Belum Ada Laporan pada Kategori Ini' : 'Belum Ada Laporan' }}</h3>
                    <p class="text-slate-500 mb-6">{{ $kategoriAktif !== null ? 'Pilih kategori lain atau tampilkan semua laporan.' : 'Anda belum membuat laporan apapun. Mulai buat laporan untuk membantu meningkatkan layanan angkot.' }}</p>
                    @if($kategoriAktif !== null)
                        <a href="{{ route('passenger.laporan.index') }}" class="inline-flex items-center px-5 py-3 bg-blue-600 text-white font-bold rounded-xl">Tampilkan Semua Laporan</a>
                    @else
                    <a href="{{ route('passenger.laporan.create') }}"
                       class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 text-white font-bold rounded-2xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition">
                        <i data-lucide="plus" class="w-5 h-5"></i>
                        Buat Laporan Pertama
                    </a>
                    @endif
                </div>
            @else
                <div class="space-y-4">
                    @foreach($laporans as $laporan)
                        @php
                            $isNew = $laporan->updated_at->diffInHours(now()) < 24 && 
                                     $laporan->updated_at != $laporan->created_at &&
                                     $laporan->tanggapan_admin;
                        @endphp
                        <div class="bg-white rounded-2xl border {{ $isNew ? 'border-blue-300 ring-2 ring-blue-100' : 'border-slate-100' }} shadow-sm hover:shadow-md transition-shadow overflow-hidden">
                            <div class="p-6">
                                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                                    {{-- Content --}}
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3 mb-2 flex-wrap">
                                            {{-- Status Badge --}}
                                            @if($laporan->status === 'pending')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    Menunggu
                                                </span>
                                            @elseif($laporan->status === 'diproses')
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                                    Sedang Diproses
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Selesai
                                                </span>
                                            @endif

                                            {{-- Badge BARU jika ada tanggapan dalam 24 jam --}}
                                            @if($isNew)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold bg-rose-500 text-white animate-pulse">
                                                    <i data-lucide="bell" class="w-3 h-3"></i>
                                                    BARU
                                                </span>
                                            @endif

                                            <span class="text-xs text-slate-400">
                                                {{ $laporan->created_at->format('d M Y, H:i') }}
                                            </span>
                                        </div>

                                        <h3 class="text-lg font-bold text-slate-900 mb-2">{{ $laporan->judul }}</h3>
                                        <p class="text-slate-600 text-sm line-clamp-2">{{ $laporan->isi }}</p>

                                        {{-- Tanggapan Admin --}}
                                        @if($laporan->tanggapan_admin)
                                            <div class="mt-4 p-4 bg-blue-50 rounded-xl border border-blue-200">
                                                <div class="flex items-center gap-2 mb-2">
                                                    <i data-lucide="message-circle" class="w-4 h-4 text-blue-600"></i>
                                                    <p class="text-xs font-bold text-blue-600">Tanggapan Admin</p>
                                                    @if($isNew)
                                                        <span class="text-xs bg-blue-600 text-white px-2 py-0.5 rounded-full">Baru!</span>
                                                    @endif
                                                </div>
                                                <p class="text-sm text-blue-800">{{ Str::limit($laporan->tanggapan_admin, 150) }}</p>
                                                @if($laporan->updated_at != $laporan->created_at)
                                                    <p class="text-xs text-blue-400 mt-2">
                                                        {{ $laporan->updated_at->diffForHumans() }}
                                                    </p>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="shrink-0">
                                        <x-laporan.kategori-badge :laporan="$laporan" />
                                    </div>

                                    {{-- Bukti Foto --}}
                                    @if($laporan->bukti_foto)
                                        <div class="shrink-0">
                                            <img src="{{ Storage::url($laporan->bukti_foto) }}" 
                                                 alt="Bukti foto"
                                                 class="w-24 h-24 md:w-32 md:h-32 object-cover rounded-xl border border-slate-200">
                                        </div>
                                    @endif
                                </div>

                                {{-- Actions --}}
                                <div class="flex items-center gap-2 mt-4 pt-4 border-t border-slate-100">
                                    <a href="{{ route('passenger.laporan.show', $laporan) }}"
                                       class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-slate-600 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                        Lihat Detail
                                    </a>

                                    @if($laporan->status === 'pending')
                                        <a href="{{ route('passenger.laporan.edit', $laporan) }}"
                                           class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-slate-600 hover:text-amber-600 hover:bg-amber-50 rounded-xl transition">
                                            <i data-lucide="pencil" class="w-4 h-4"></i>
                                            Edit
                                        </a>

                                        <form action="{{ route('passenger.laporan.destroy', $laporan) }}" 
                                              method="POST" 
                                              class="inline"
                                              onsubmit="return confirm('Yakin ingin menghapus laporan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-slate-600 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

    </div>
</div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        lucide.createIcons();
    });
</script>
@endpush
@endsection
