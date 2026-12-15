@extends('layouts.app_dashboard')
@include('layouts.menus.admin')

@section('title', 'Mengelola Panduan')

@section('content')
<div class="flex-1 overflow-y-auto custom-scroll p-6 md:p-10 space-y-6 pb-24 md:pb-10">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-slate-900">Edukasi Wargi.</h1>
            <p class="text-slate-500 text-sm mt-1">Panduan &amp; artikel transportasi Bandung.</p>
        </div>
        <a href="{{ route('admin.artikel.create') }}"
           class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-blue-600 text-white font-bold shadow-lg shadow-blue-200 hover:bg-blue-700 transition self-start md:self-auto">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Tambah Konten
        </a>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-start gap-3">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 mt-0.5"></i>
            <p class="font-semibold text-emerald-800">{{ session('success') }}</p>
        </div>
    @endif

    {{-- Artikel Grid --}}
    @if($artikels->isEmpty())
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-12 text-center">
            <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="book-open" class="w-8 h-8 text-slate-400"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-1">Belum Ada Konten</h3>
            <p class="text-slate-500">Mulai tambahkan artikel edukasi untuk wargi</p>
            <a href="{{ route('admin.artikel.create') }}" class="inline-flex items-center gap-2 px-6 py-3 mt-4 rounded-2xl bg-blue-600 text-white font-bold hover:bg-blue-700 transition">
                <i data-lucide="plus" class="w-5 h-5"></i>
                Tambah Konten Pertama
            </a>
        </div>
    @else
        {{-- Bar Filter Kategori & Pencarian --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-admin-cat="all"
                    class="admin-cat-btn px-4 py-2 rounded-full text-xs font-semibold bg-blue-600 text-white transition">
                    Semua
                </button>
                <button type="button" data-admin-cat="tips"
                    class="admin-cat-btn px-4 py-2 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                    Tips
                </button>
                <button type="button" data-admin-cat="panduan"
                    class="admin-cat-btn px-4 py-2 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                    Panduan
                </button>
                <button type="button" data-admin-cat="faq"
                    class="admin-cat-btn px-4 py-2 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition">
                    FAQ
                </button>
            </div>

            <div class="relative w-full md:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
                <input type="text" id="adminArtikelSearch" placeholder="Cari judul atau isi artikel..."
                    class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-700 focus:bg-white focus:border-blue-500 focus:outline-none transition">
            </div>
        </div>

        <div id="adminArtikelGrid" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($artikels as $artikel)
                @php
                    $kat = $artikel->kategori ?? 'tips';
                    $badgeMeta = match ($kat) {
                        'panduan' => ['label' => 'Panduan', 'icon' => 'book-open', 'box' => 'bg-emerald-50 text-emerald-600 border-emerald-100', 'pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                        'faq'     => ['label' => 'FAQ',     'icon' => 'help-circle', 'box' => 'bg-amber-50 text-amber-600 border-amber-100',     'pill' => 'bg-amber-50 text-amber-700 border-amber-200'],
                        default   => ['label' => 'Tips',    'icon' => 'lightbulb', 'box' => 'bg-blue-50 text-blue-600 border-blue-100',         'pill' => 'bg-blue-50 text-blue-700 border-blue-200'],
                    };
                @endphp
                <div class="admin-artikel-card bg-white rounded-3xl border border-slate-100 shadow-sm p-7 flex flex-col justify-between gap-5 hover:shadow-md transition"
                     data-kategori="{{ $kat }}">
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <div class="w-12 h-12 rounded-2xl border {{ $badgeMeta['box'] }} flex items-center justify-center shrink-0">
                                <i data-lucide="{{ $badgeMeta['icon'] }}" class="w-6 h-6"></i>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeMeta['pill'] }}">
                                {{ $badgeMeta['label'] }}
                            </span>
                        </div>

                        @if($artikel->gambar)
                            <img src="{{ asset('storage/' . $artikel->gambar) }}" alt="{{ $artikel->judul }}" class="w-full h-36 object-cover rounded-2xl mb-4 border border-slate-100">
                        @endif

                        <h3 class="admin-artikel-title text-xl font-bold text-slate-900 mb-2.5">{{ $artikel->judul }}</h3>
                        <p class="admin-artikel-excerpt text-slate-500 text-sm leading-relaxed">
                            {{ Str::limit(strip_tags($artikel->konten), 140) }}
                        </p>
                    </div>

                    {{-- Actions --}}
                    <div class="pt-4 border-t border-slate-100 flex items-center gap-5">
                        <a href="{{ route('admin.artikel.edit', $artikel) }}"
                           class="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-600 hover:text-blue-800 transition">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                            <span>Edit</span>
                        </a>
                        <form action="{{ route('admin.artikel.destroy', $artikel) }}" method="POST" class="inline"
                              onsubmit="return confirm('Yakin hapus artikel ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-rose-600 hover:text-rose-800 transition">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="adminEmptySearch" class="hidden bg-white rounded-3xl border border-slate-100 shadow-sm p-10 text-center">
            <h3 class="text-base font-bold text-slate-900 mb-1">Konten tidak ditemukan</h3>
            <p class="text-sm text-slate-500 mb-4">Tidak ada artikel yang cocok dengan filter atau kata kunci tersebut.</p>
            <button type="button" id="adminResetFilterBtn"
                class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition">
                Tampilkan Semua
            </button>
        </div>
    @endif

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const catButtons = document.querySelectorAll('.admin-cat-btn');
    const searchInput = document.getElementById('adminArtikelSearch');
    const grid = document.getElementById('adminArtikelGrid');
    const emptyState = document.getElementById('adminEmptySearch');
    const resetBtn = document.getElementById('adminResetFilterBtn');
    const cards = document.querySelectorAll('.admin-artikel-card');

    if (!grid || cards.length === 0) return;

    let activeCategory = 'all';

    function filterAdminCards() {
        const keyword = searchInput ? searchInput.value.toLowerCase().trim() : '';
        let visible = 0;

        cards.forEach(card => {
            const cat = card.getAttribute('data-kategori') || 'tips';
            const title = (card.querySelector('.admin-artikel-title')?.textContent || '').toLowerCase();
            const excerpt = (card.querySelector('.admin-artikel-excerpt')?.textContent || '').toLowerCase();

            const matchCat = activeCategory === 'all' || cat === activeCategory;
            const matchSearch = keyword === '' || title.includes(keyword) || excerpt.includes(keyword);

            if (matchCat && matchSearch) {
                card.style.display = '';
                visible++;
            } else {
                card.style.display = 'none';
            }
        });

        if (visible === 0) {
            grid.classList.add('hidden');
            if (emptyState) emptyState.classList.remove('hidden');
        } else {
            grid.classList.remove('hidden');
            if (emptyState) emptyState.classList.add('hidden');
        }
    }

    function setCategory(cat) {
        activeCategory = cat;
        catButtons.forEach(btn => {
            const isSelected = btn.getAttribute('data-admin-cat') === cat;
            if (isSelected) {
                btn.classList.add('bg-blue-600', 'text-white');
                btn.classList.remove('bg-slate-100', 'text-slate-600', 'hover:bg-slate-200');
            } else {
                btn.classList.remove('bg-blue-600', 'text-white');
                btn.classList.add('bg-slate-100', 'text-slate-600', 'hover:bg-slate-200');
            }
        });
        filterAdminCards();
    }

    catButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            setCategory(this.getAttribute('data-admin-cat'));
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', filterAdminCards);
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (searchInput) searchInput.value = '';
            setCategory('all');
        });
    }
});
</script>
@endsection
