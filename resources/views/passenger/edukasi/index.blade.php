@extends('layouts.app_dashboard')
@include('layouts.menus.passenger')

@section('title', 'Pusat Edukasi Ngangkot')

@section('content')
@php
    $resolveArtikelMeta = function (?string $judul, string $kategori): array {
        $lower = mb_strtolower($judul ?? '');

        if (str_contains($lower, 'pemula') || str_contains($lower, 'pertama kali')) {
            return ['icon' => 'compass', 'tag' => 'Pemula'];
        }
        if (str_contains($lower, 'etika')) {
            return ['icon' => 'users', 'tag' => 'Etika'];
        }
        if (str_contains($lower, 'keamanan') || str_contains($lower, 'aman')) {
            return ['icon' => 'shield-check', 'tag' => 'Keamanan'];
        }
        if (str_contains($lower, 'pembayaran') || str_contains($lower, 'bayar')) {
            return ['icon' => 'credit-card', 'tag' => 'Pembayaran'];
        }
        if (str_contains($lower, 'ongkos') || str_contains($lower, 'tarif') || str_contains($lower, 'hemat')) {
            return ['icon' => 'wallet', 'tag' => 'Tarif'];
        }
        if (str_contains($lower, 'jam sibuk')) {
            return ['icon' => 'clock', 'tag' => 'Jam Sibuk'];
        }
        if (str_contains($lower, 'operasional') || str_contains($lower, 'jam')) {
            return ['icon' => 'clock', 'tag' => 'Operasional'];
        }
        if (str_contains($lower, 'komunikasi') || str_contains($lower, 'supir')) {
            return ['icon' => 'message-circle', 'tag' => 'Komunikasi'];
        }
        if (str_contains($lower, 'rute')) {
            return ['icon' => 'map', 'tag' => 'Rute'];
        }
        if (str_contains($lower, 'kode trayek') || str_contains($lower, 'trayek')) {
            return ['icon' => 'tag', 'tag' => 'Kode Trayek'];
        }
        if (str_contains($lower, 'barang')) {
            return ['icon' => 'briefcase', 'tag' => 'Barang'];
        }

        return $kategori === 'panduan'
            ? ['icon' => 'book-open', 'tag' => 'Panduan']
            : ['icon' => 'lightbulb', 'tag' => 'Tips'];
    };

    $faqItems = [];
    foreach ($faqArtikels as $faqArt) {
        $faqItems[] = [
            'pertanyaan' => $faqArt->judul,
            'jawaban' => $faqArt->konten,
            'target_label' => 'FAQ',
            'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
        ];
    }
    foreach ($faqs as $faq) {
        $isPenumpang = ($faq->target ?? '') === 'penumpang';
        $faqItems[] = [
            'pertanyaan' => $faq->pertanyaan,
            'jawaban' => $faq->jawaban,
            'target_label' => $isPenumpang ? 'Penumpang' : 'Umum',
            'badge_class' => $isPenumpang
                ? 'bg-amber-50 text-amber-700 border-amber-200'
                : 'bg-slate-100 text-slate-600 border-slate-200',
        ];
    }
@endphp

<div class="flex-1 overflow-y-auto custom-scroll p-5 md:p-8 lg:p-10 pb-24 md:pb-10">
    <div class="max-w-6xl mx-auto space-y-8">

        {{-- Hero Header + Search Bar + Quick Topic Chips --}}
        <section class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 md:p-10 text-center">
            <h1 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight mb-3">
                Pusat Edukasi Ngangkot
            </h1>
            <p class="text-slate-600 text-base md:text-lg max-w-2xl mx-auto mb-7">
                Temukan tips berguna, panduan perjalanan, dan jawaban seputar angkot Bandung agar perjalanan lebih aman dan nyaman.
            </p>

            <div class="max-w-2xl mx-auto relative">
                <span class="pointer-events-none absolute inset-y-0 left-5 flex items-center text-slate-400">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </span>
                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari jawaban seputar angkot... (mis. tarif, estafet, jam sibuk)"
                    class="w-full pl-12 pr-28 py-4 rounded-full border-2 border-slate-200 focus:border-blue-500 focus:outline-none text-slate-800 text-base shadow-sm transition-all"
                >
                <button
                    id="searchButton"
                    type="button"
                    class="absolute right-2 top-2 bottom-2 bg-blue-600 text-white font-semibold px-6 rounded-full hover:bg-blue-700 transition text-sm"
                >
                    Cari
                </button>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                <span class="text-xs font-medium text-slate-400 mr-1">Topik populer:</span>
                <button type="button" data-chip=""
                    class="topic-chip px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 transition">
                    Semua
                </button>
                <button type="button" data-chip="tarif"
                    class="topic-chip px-3.5 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 border border-transparent transition">
                    Tarif &amp; Ongkos
                </button>
                <button type="button" data-chip="pemula"
                    class="topic-chip px-3.5 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 border border-transparent transition">
                    Pemula
                </button>
                <button type="button" data-chip="keamanan"
                    class="topic-chip px-3.5 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 border border-transparent transition">
                    Keamanan
                </button>
                <button type="button" data-chip="jam sibuk"
                    class="topic-chip px-3.5 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 border border-transparent transition">
                    Jam Sibuk
                </button>
                <button type="button" data-chip="estafet"
                    class="topic-chip px-3.5 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 border border-transparent transition">
                    Sistem Estafet
                </button>
                <button type="button" data-chip="barang"
                    class="topic-chip px-3.5 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 border border-transparent transition">
                    Barang
                </button>
            </div>
        </section>

        {{-- Ringkasan Cepat Naik Angkot Bandung --}}
        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                Ringkasan Cepat Naik Angkot Bandung
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex items-start gap-3.5 shadow-sm">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i data-lucide="wallet" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Perkiraan Tarif</p>
                        <p class="text-base font-bold text-slate-900">Rp3.000 &ndash; Rp5.000</p>
                        <p class="text-xs text-slate-500 mt-0.5">Perkiraan berdasarkan jarak, bukan tarif resmi. Siapkan uang pecahan kecil.</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex items-start gap-3.5 shadow-sm">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Jam Operasional Umum</p>
                        <p class="text-base font-bold text-slate-900">05.00 &ndash; 20.00 WIB</p>
                        <p class="text-xs text-slate-500 mt-0.5">Jam sibuk pagi 06.30&ndash;08.30 &amp; sore 16.30&ndash;18.30 WIB.</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex items-start gap-3.5 shadow-sm">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <i data-lucide="hand-coins" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Cara Bayar &amp; Turun</p>
                        <p class="text-base font-bold text-slate-900">Estafet &amp; &ldquo;Kiri, Bang!&rdquo;</p>
                        <p class="text-xs text-slate-500 mt-0.5">Bayar saat turun lewat penumpang depan, ketuk kaca &amp; ucap sopan.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Tabs Clean + Konten --}}
        <section class="space-y-6">
            <div class="flex justify-center">
                <div class="inline-flex flex-wrap justify-center gap-2 bg-white p-1.5 rounded-full border border-slate-200 shadow-sm">
                    <button data-tab="tips" type="button"
                        class="tab-button px-7 py-2.5 rounded-full text-sm font-semibold bg-blue-600 text-white shadow-sm transition">
                        Tips
                    </button>
                    <button data-tab="panduan" type="button"
                        class="tab-button px-7 py-2.5 rounded-full text-sm font-semibold bg-transparent text-slate-600 hover:bg-slate-100 transition">
                        Panduan
                    </button>
                    <button data-tab="faq" type="button"
                        class="tab-button px-7 py-2.5 rounded-full text-sm font-semibold bg-transparent text-slate-600 hover:bg-slate-100 transition">
                        FAQ
                    </button>
                </div>
            </div>

            {{-- Grid Tips & Panduan --}}
            <div id="cardsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                {{-- TIPS - dari database --}}
                @forelse($tips as $tip)
                    @php($meta = $resolveArtikelMeta($tip->judul, 'tips'))
                    <article
                        class="card-item group bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between"
                        data-category="tips"
                        data-badge="Tips"
                        data-tag="{{ $meta['tag'] }}"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-5">
                                <div class="w-12 h-12 rounded-2xl border bg-blue-50 text-blue-600 border-blue-100 flex items-center justify-center shrink-0">
                                    <i data-lucide="{{ $meta['icon'] }}" class="w-6 h-6"></i>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border bg-blue-50 text-blue-700 border-blue-200">
                                    {{ $meta['tag'] }}
                                </span>
                            </div>

                            @if($tip->gambar)
                                <img src="{{ asset('storage/' . $tip->gambar) }}" alt="{{ $tip->judul }}" class="w-full h-40 object-cover rounded-2xl mb-4">
                            @endif

                            <h3 class="card-title text-lg font-bold text-slate-900 leading-snug mb-2.5 text-left">{{ $tip->judul }}</h3>
                            <div class="card-content text-slate-600 text-sm leading-relaxed">
                                {{ Str::limit(strip_tags($tip->konten), 180) }}
                            </div>
                            <div class="hidden article-full-content">{{ $tip->konten }}</div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                            <button type="button" onclick="openDetailFromCard(this)"
                                class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-700 font-semibold text-sm transition">
                                <span>Baca Selengkapnya</span>
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="card-item col-span-full text-center py-12 bg-white rounded-3xl border border-slate-200/80" data-category="tips">
                        <div class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="file-text" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-700 mb-1">Belum Ada Tips</h3>
                        <p class="text-sm text-slate-500">Tips perjalanan akan segera ditambahkan.</p>
                    </div>
                @endforelse

                {{-- PANDUAN - dari database --}}
                @forelse($panduan as $pand)
                    @php($meta = $resolveArtikelMeta($pand->judul, 'panduan'))
                    <article
                        class="card-item group bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between"
                        data-category="panduan"
                        data-badge="Panduan"
                        data-tag="{{ $meta['tag'] }}"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-5">
                                <div class="w-12 h-12 rounded-2xl border bg-emerald-50 text-emerald-600 border-emerald-100 flex items-center justify-center shrink-0">
                                    <i data-lucide="{{ $meta['icon'] }}" class="w-6 h-6"></i>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200">
                                    {{ $meta['tag'] }}
                                </span>
                            </div>

                            @if($pand->gambar)
                                <img src="{{ asset('storage/' . $pand->gambar) }}" alt="{{ $pand->judul }}" class="w-full h-40 object-cover rounded-2xl mb-4">
                            @endif

                            <h3 class="card-title text-lg font-bold text-slate-900 leading-snug mb-2.5 text-left">{{ $pand->judul }}</h3>
                            <div class="card-content text-slate-600 text-sm leading-relaxed">
                                {{ Str::limit(strip_tags($pand->konten), 180) }}
                            </div>
                            <div class="hidden article-full-content">{{ $pand->konten }}</div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                            <button type="button" onclick="openDetailFromCard(this)"
                                class="inline-flex items-center gap-1 text-emerald-600 hover:text-emerald-700 font-semibold text-sm transition">
                                <span>Baca Selengkapnya</span>
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="card-item col-span-full text-center py-12 bg-white rounded-3xl border border-slate-200/80" data-category="panduan">
                        <div class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="book-open" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-700 mb-1">Belum Ada Panduan</h3>
                        <p class="text-sm text-slate-500">Panduan penggunaan angkot akan segera ditambahkan.</p>
                    </div>
                @endforelse
            </div>

            {{-- Accordion 1 Kolom untuk FAQ --}}
            <div id="faqAccordionContainer" class="hidden max-w-3xl mx-auto space-y-3">
                @forelse($faqItems as $index => $faqItem)
                    <div
                        class="card-item faq-accordion-item bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden transition {{ $index === 0 ? 'ring-1 ring-amber-200' : '' }}"
                        data-category="faq"
                        data-open="{{ $index === 0 ? 'true' : 'false' }}"
                    >
                        <button type="button" onclick="toggleFaqAccordion(this)"
                            class="w-full px-5 py-4 flex items-center justify-between gap-4 text-left hover:bg-slate-50/70 transition">
                            <div class="flex items-start gap-3.5 min-w-0">
                                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">
                                    {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <div class="min-w-0">
                                    <h3 class="card-title text-base font-bold text-slate-900 leading-snug">{{ $faqItem['pertanyaan'] }}</h3>
                                    <span class="inline-block mt-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $faqItem['badge_class'] }}">
                                        {{ $faqItem['target_label'] }}
                                    </span>
                                </div>
                            </div>
                            <i data-lucide="chevron-down" class="faq-chevron w-5 h-5 text-slate-400 shrink-0 transition-transform duration-200 {{ $index === 0 ? 'rotate-180' : '' }}"></i>
                        </button>
                        <div class="faq-body px-5 pb-5 pl-16 text-sm text-slate-600 leading-relaxed border-t border-slate-100 pt-3.5 {{ $index === 0 ? '' : 'hidden' }}">
                            <div class="card-content whitespace-pre-line">{{ $faqItem['jawaban'] }}</div>
                        </div>
                    </div>
                @empty
                    <div class="card-item text-center py-12 bg-white rounded-3xl border border-slate-200/80" data-category="faq">
                        <div class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="help-circle" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-700 mb-1">Belum Ada FAQ</h3>
                        <p class="text-sm text-slate-500">Pertanyaan yang sering diajukan akan segera ditambahkan.</p>
                    </div>
                @endforelse
            </div>

            {{-- Empty State Pencarian (EDU-02-02) --}}
            <div id="emptySearchState" class="hidden bg-white rounded-3xl border border-slate-200 p-10 text-center max-w-xl mx-auto">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="search" class="w-8 h-8"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-1">Materi tidak ditemukan</h3>
                <p class="text-sm text-slate-500 mb-5">
                    Tidak ada hasil di tab <span id="emptyTabLabel" class="font-semibold text-slate-700">Tips</span> untuk kata kunci
                    &ldquo;<span id="emptyKeywordLabel" class="font-semibold text-slate-700"></span>&rdquo;.
                </p>
                <button type="button" id="resetSearchBtn"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition">
                    Reset Pencarian
                </button>
            </div>
        </section>

        {{-- Banner Jembatan ke Modul Pelaporan --}}
        <section class="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-3xl p-6 md:p-8 text-white shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <h2 class="text-xl md:text-2xl font-bold">Masih mengalami kendala saat naik angkot?</h2>
                    <p class="text-sm md:text-base text-blue-100 leading-relaxed">
                        Jika pertanyaanmu belum terjawab atau ada keluhan tarif, perilaku pengemudi, waktu ngetem, atau kondisi kendaraan di lapangan, kamu bisa melihat laporan penumpang lain atau mengirim laporan baru.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('passenger.laporan.index', ['tab' => 'publik']) }}"
                        class="px-5 py-3 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-sm font-semibold transition">
                        Lihat Laporan Publik
                    </a>
                    <a href="{{ route('passenger.laporan.create') }}"
                        class="px-5 py-3 rounded-2xl bg-white text-blue-700 hover:bg-blue-50 text-sm font-bold shadow-sm transition inline-flex items-center gap-1.5">
                        <span>Buat Laporan</span>
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </section>

    </div>
</div>

{{-- Modal Detail --}}
<div id="detailModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full max-h-[85vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200">
        <div class="px-6 py-5 border-b border-slate-200 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span id="modalBadge" class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">Tips</span>
                    <span id="modalTopicTag" class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Pemula</span>
                </div>
                <h3 id="modalTitle" class="text-xl font-bold text-slate-900"></h3>
            </div>
            <button type="button" onclick="closeModal()" aria-label="Tutup modal"
                class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center shrink-0 transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="p-6 overflow-y-auto flex-1">
            <div id="modalContent" class="text-slate-700 text-sm md:text-base leading-relaxed whitespace-pre-line"></div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-500">Ada kendala terkait topik ini di lapangan?</p>
            <div class="flex items-center gap-2">
                <a href="{{ route('passenger.laporan.index', ['tab' => 'publik']) }}"
                    class="px-4 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                    Buka Pusat Pelaporan
                </a>
                <button type="button" onclick="closeModal()"
                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const tabButtons = document.querySelectorAll('.tab-button');
    const topicChips = document.querySelectorAll('.topic-chip');
    const searchInput = document.getElementById('searchInput');
    const searchButton = document.getElementById('searchButton');
    const resetSearchBtn = document.getElementById('resetSearchBtn');
    const cardsContainer = document.getElementById('cardsContainer');
    const faqAccordionContainer = document.getElementById('faqAccordionContainer');
    const emptySearchState = document.getElementById('emptySearchState');
    const emptyTabLabel = document.getElementById('emptyTabLabel');
    const emptyKeywordLabel = document.getElementById('emptyKeywordLabel');
    const allItems = document.querySelectorAll('.card-item');
    const tabLabels = { tips: 'Tips', panduan: 'Panduan', faq: 'FAQ' };
    let currentTab = 'tips';

    function updateChipHighlight(activeKeyword) {
        topicChips.forEach(chip => {
            const chipVal = chip.getAttribute('data-chip');
            if (chipVal === activeKeyword) {
                chip.classList.add('bg-blue-50', 'text-blue-700', 'border-blue-200', 'font-semibold');
                chip.classList.remove('bg-slate-100', 'text-slate-700', 'border-transparent', 'font-medium');
            } else {
                chip.classList.remove('bg-blue-50', 'text-blue-700', 'border-blue-200', 'font-semibold');
                chip.classList.add('bg-slate-100', 'text-slate-700', 'border-transparent', 'font-medium');
            }
        });
    }

    function countMatchesForTab(tabName, searchTerm) {
        let count = 0;
        allItems.forEach(item => {
            if (item.getAttribute('data-category') !== tabName) return;
            const title = item.querySelector('.card-title');
            const content = item.querySelector('.card-content');
            const fullContent = item.querySelector('.article-full-content');
            if (!title && !content) return;
            const hay = ((title ? title.textContent : '') + ' ' + (content ? content.textContent : '') + ' ' + (fullContent ? fullContent.textContent : '')).toLowerCase();
            if (searchTerm === '' || hay.includes(searchTerm)) {
                count++;
            }
        });
        return count;
    }

    function applyFilter(keyword) {
        const searchTerm = keyword.toLowerCase().trim();
        let visibleCount = 0;

        if (currentTab === 'faq') {
            cardsContainer.classList.add('hidden');
            faqAccordionContainer.classList.remove('hidden');
        } else {
            faqAccordionContainer.classList.add('hidden');
            cardsContainer.classList.remove('hidden');
        }

        allItems.forEach((item, idx) => {
            const cat = item.getAttribute('data-category');
            if (cat !== currentTab) {
                item.style.display = 'none';
                return;
            }

            const title = item.querySelector('.card-title');
            const content = item.querySelector('.card-content');
            const fullContent = item.querySelector('.article-full-content');

            // Empty placeholder fallback (ketika DB kosong)
            if (!title || !content) {
                item.style.display = searchTerm === '' ? '' : 'none';
                if (searchTerm === '') visibleCount++;
                return;
            }

            const hay = (title.textContent + ' ' + content.textContent + ' ' + (fullContent ? fullContent.textContent : '')).toLowerCase();
            const isMatch = searchTerm === '' || hay.includes(searchTerm);

            if (isMatch) {
                item.style.display = '';
                visibleCount++;

                if (cat === 'faq' && item.classList.contains('faq-accordion-item')) {
                    if (searchTerm !== '') {
                        setAccordionItemState(item, true);
                    } else {
                        setAccordionItemState(item, item.getAttribute('data-open') === 'true');
                    }
                }
            } else {
                item.style.display = 'none';
            }
        });

        if (visibleCount === 0 && searchTerm !== '') {
            cardsContainer.classList.add('hidden');
            faqAccordionContainer.classList.add('hidden');
            emptyTabLabel.textContent = tabLabels[currentTab] || 'Edukasi';
            emptyKeywordLabel.textContent = keyword.trim();
            emptySearchState.classList.remove('hidden');
        } else {
            emptySearchState.classList.add('hidden');
        }
    }

    function switchTab(tabName, preserveSearch = false) {
        currentTab = tabName;

        tabButtons.forEach(btn => {
            const isTarget = btn.getAttribute('data-tab') === tabName;
            if (isTarget) {
                btn.classList.add('bg-blue-600', 'text-white', 'shadow-sm');
                btn.classList.remove('bg-transparent', 'text-slate-600', 'hover:bg-slate-100');
            } else {
                btn.classList.remove('bg-blue-600', 'text-white', 'shadow-sm');
                btn.classList.add('bg-transparent', 'text-slate-600', 'hover:bg-slate-100');
            }
        });

        if (!preserveSearch) {
            searchInput.value = '';
            updateChipHighlight('');
        }

        applyFilter(searchInput.value);
    }

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            switchTab(this.getAttribute('data-tab'), false);
        });
    });

    topicChips.forEach(chip => {
        chip.addEventListener('click', function() {
            const kw = this.getAttribute('data-chip') || '';
            searchInput.value = kw;
            updateChipHighlight(kw);

            if (kw !== '' && countMatchesForTab(currentTab, kw) === 0) {
                const fallbackTab = ['tips', 'panduan', 'faq'].find(t => countMatchesForTab(t, kw) > 0);
                if (fallbackTab) {
                    switchTab(fallbackTab, true);
                    return;
                }
            }

            applyFilter(kw);
        });
    });

    searchInput.addEventListener('input', function() {
        updateChipHighlight(this.value.toLowerCase().trim());
        applyFilter(this.value);
    });

    searchButton.addEventListener('click', function() {
        applyFilter(searchInput.value);
    });

    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            applyFilter(this.value);
        }
    });

    if (resetSearchBtn) {
        resetSearchBtn.addEventListener('click', function() {
            searchInput.value = '';
            updateChipHighlight('');
            applyFilter('');
        });
    }

    document.getElementById('detailModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });

    switchTab('tips', false);
});

function setAccordionItemState(item, shouldOpen) {
    const body = item.querySelector('.faq-body');
    const chevron = item.querySelector('.faq-chevron');
    if (!body) return;

    if (shouldOpen) {
        body.classList.remove('hidden');
        item.classList.add('ring-1', 'ring-amber-200');
        if (chevron) chevron.classList.add('rotate-180');
    } else {
        body.classList.add('hidden');
        item.classList.remove('ring-1', 'ring-amber-200');
        if (chevron) chevron.classList.remove('rotate-180');
    }
}

function toggleFaqAccordion(btn) {
    const currentItem = btn.closest('.faq-accordion-item');
    if (!currentItem) return;

    const body = currentItem.querySelector('.faq-body');
    const willOpen = body && body.classList.contains('hidden');

    document.querySelectorAll('.faq-accordion-item').forEach(item => {
        item.setAttribute('data-open', 'false');
        setAccordionItemState(item, false);
    });

    if (willOpen) {
        currentItem.setAttribute('data-open', 'true');
        setAccordionItemState(currentItem, true);
    }
}

function openDetailFromCard(btn) {
    const card = btn.closest('.card-item');
    if (!card) return;

    const titleEl = card.querySelector('.card-title');
    const fullEl = card.querySelector('.article-full-content');
    const fallbackEl = card.querySelector('.card-content');

    const title = titleEl ? titleEl.textContent.trim() : '';
    const content = fullEl ? fullEl.textContent.trim() : (fallbackEl ? fallbackEl.textContent.trim() : '');
    const badgeText = card.getAttribute('data-badge') || 'Tips';
    const tagText = card.getAttribute('data-tag') || badgeText;

    const badgeEl = document.getElementById('modalBadge');
    const isPanduan = card.getAttribute('data-category') === 'panduan';
    badgeEl.textContent = badgeText;
    badgeEl.className = isPanduan
        ? 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700'
        : 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700';

    document.getElementById('modalTopicTag').textContent = tagText;
    showDetail(title, content);
}

function showDetail(title, content) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalContent').textContent = content.replace(/\\n/g, '\n');
    const modal = document.getElementById('detailModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function closeModal() {
    const modal = document.getElementById('detailModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

@endsection
