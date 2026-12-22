@extends('layouts.app')

@section('title', 'Tentang Kami | Ngangkot')

@section('content')
<div class="max-w-7xl mx-auto px-6 md:px-12">
    <section class="grid lg:grid-cols-2 items-center gap-8 lg:gap-16 py-10 lg:py-16">
        <div>
            <h1 class="text-4xl sm:text-5xl xl:text-6xl font-extrabold tracking-tight text-slate-900">
                Tentang <span class="text-blue-600">Ngangkot.</span>
            </h1>
            <p class="mt-5 text-lg leading-relaxed text-slate-600">
                Ngangkot membantu kamu mencari rute, memilih trayek, dan menemukan angkot di sekitar untuk bepergian di Bandung.
            </p>
            <p class="mt-3 leading-relaxed text-slate-600">
                Masukkan titik awal dan tujuan untuk melihat pilihan perjalanan. Di peta trayek, kamu juga bisa melihat posisi angkot saat pengemudi membagikan lokasinya.
            </p>
        </div>

        <div aria-hidden="true" class="relative aspect-[2/1] w-full max-w-xl mx-auto overflow-hidden rounded-[2rem] bg-blue-100">
            <img src="{{ asset('images/bandung.svg') }}" alt="" class="absolute inset-0 w-full h-full">
            <img src="{{ asset('images/GB-ST-14.png') }}" alt="" class="absolute w-[39%] bottom-[9%] left-[15%]">
        </div>
    </section>
</div>

<section aria-label="Visi dan misi" class="bg-white border-y border-slate-100">
    <div class="max-w-7xl mx-auto px-6 md:px-12 py-12 lg:py-16 grid lg:grid-cols-5 gap-10 lg:gap-16">
        <div class="lg:col-span-2">
            <h2 class="text-sm font-extrabold text-blue-600 tracking-widest uppercase">Visi</h2>
            <p class="mt-4 text-2xl sm:text-3xl font-bold leading-snug sm:leading-snug tracking-tight">
                Menjadikan angkot pilihan yang mudah, aman, dan nyaman untuk perjalanan sehari-hari warga dan pengunjung Bandung.
            </p>
        </div>

        <div class="lg:col-span-3">
            <h2 class="text-sm font-extrabold text-blue-600 tracking-widest uppercase">Misi</h2>
            <ul class="mt-5 space-y-5 text-slate-700 leading-relaxed">
                <li class="flex items-start gap-4">
                    <span class="shrink-0 p-3 rounded-2xl bg-blue-100 text-blue-700" aria-hidden="true"><i data-lucide="route" class="w-5 h-5"></i></span>
                    Membantu penumpang memilih trayek, menemukan titik naik dan turun, serta mengetahui kapan perlu berganti angkot.
                </li>
                <li class="flex items-start gap-4">
                    <span class="shrink-0 p-3 rounded-2xl bg-purple-100 text-purple-700" aria-hidden="true"><i data-lucide="bus" class="w-5 h-5"></i></span>
                    Menampilkan posisi angkot yang aktif, perkiraan waktu perjalanan, dan tarif agar penumpang bisa merencanakan perjalanan.
                </li>
                <li class="flex items-start gap-4">
                    <span class="shrink-0 p-3 rounded-2xl bg-amber-100 text-amber-800" aria-hidden="true"><i data-lucide="book-open" class="w-5 h-5"></i></span>
                    Menyediakan panduan naik angkot dan tips keselamatan bagi penumpang yang baru pertama kali naik.
                </li>
                <li class="flex items-start gap-4">
                    <span class="shrink-0 p-3 rounded-2xl bg-rose-100 text-rose-700" aria-hidden="true"><i data-lucide="message-square" class="w-5 h-5"></i></span>
                    Memberi penumpang ruang untuk menyampaikan keluhan dan memantau tindak lanjutnya agar layanan angkot di Bandung terus membaik.
                </li>
            </ul>
        </div>
    </div>
</section>

<section aria-labelledby="sources" class="max-w-7xl mx-auto px-6 md:px-12 py-12 lg:py-16">
    <h2 id="sources" class="text-2xl sm:text-3xl font-extrabold tracking-tight">Sumber data dan atribusi</h2>
    <dl class="mt-7 divide-y divide-slate-200 bg-white rounded-3xl border border-slate-200 px-6 sm:px-8">
        <div class="grid md:grid-cols-3 gap-2 md:gap-6 py-6">
            <dt>
                <a href="https://linktr.ee/tfbandung" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 font-bold text-blue-700 hover:underline underline-offset-4">
                    Transport for Bandung (FDTB)
                    <i data-lucide="arrow-up-right" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                </a>
            </dt>
            <dd class="md:col-span-2 text-slate-600 leading-relaxed">
                Ngangkot mengolah informasi trayek dari
                <a href="https://425867b3-685a-437f-9bf8-c3411dd31873.usrfiles.com/ugd/425867_a8dedceddf5e4846b52de00b521f4c6b.pdf"
                   target="_blank" rel="noopener noreferrer" class="text-blue-700 underline underline-offset-4">Peta Angkutan Kota Bandung (PDF)</a>
                terbitan Forum Diskusi Transportasi Bandung, Juni 2023. Peta asli menggunakan lisensi Creative Commons Atribusi-NonKomersial (CC BY-NC). Rute di lapangan dapat berubah.
            </dd>
        </div>
        @foreach ([
            ['© Kontributor OpenStreetMap', 'https://www.openstreetmap.org/copyright', 'Data jalan dan tempat pada peta bersumber dari OpenStreetMap dengan lisensi Open Database License (ODbL).'],
            ['Leaflet', 'https://leafletjs.com/', 'Leaflet menampilkan peta interaktif, garis trayek, dan penanda posisi angkot di situs web.'],
            ['Nominatim', 'https://nominatim.org/', 'Nominatim mencari alamat dan nama tempat untuk menentukan titik awal dan tujuan.'],
            ['OSRM', 'https://project-osrm.org/', 'Open Source Routing Machine membantu menghitung jalur, jarak, dan perkiraan waktu berjalan kaki.'],
        ] as [$source, $url, $description])
            <div class="grid md:grid-cols-3 gap-2 md:gap-6 py-5">
                <dt>
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 font-bold text-blue-700 hover:underline underline-offset-4">
                        {{ $source }}
                        <i data-lucide="arrow-up-right" aria-hidden="true" class="w-4 h-4 shrink-0"></i>
                    </a>
                </dt>
                <dd class="md:col-span-2 text-slate-600 leading-relaxed">{{ $description }}</dd>
            </div>
        @endforeach
    </dl>
</section>
@endsection
