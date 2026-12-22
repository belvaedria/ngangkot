<nav class="fixed top-0 w-full z-50 transition-all duration-300" id="main-header">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex flex-wrap justify-between items-center min-h-24 pt-2 md:pt-0 md:min-h-20 bg-white/95 backdrop-blur-xl border border-white/50 rounded-b-2xl shadow-sm px-3 sm:px-6 md:shadow-none md:bg-white/90">

            <!-- Logo -->
            <a href="{{ url('/') }}" class="flex items-center gap-2 group">
                <div class="bg-blue-600 p-2 rounded-xl text-white shadow-lg shadow-blue-500/30 group-hover:scale-105 transition-transform duration-300">
                    <i data-lucide="bus" class="w-5 h-5"></i>
                </div>
                <span class="text-lg sm:text-xl font-extrabold tracking-tight text-slate-900">Ngangkot<span class="text-blue-600">.</span></span>
            </a>

            <div class="order-last md:order-none w-full md:w-auto flex justify-center gap-8 items-center font-bold text-sm text-slate-600">
                <a href="{{ url('/#fitur') }}" class="py-3 hover:text-blue-600 transition-colors">Fitur Kami</a>
                <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif
                   class="py-3 hover:text-blue-600 aria-[current=page]:text-blue-600 transition-colors">Tentang Kami</a>
            </div>

            <!-- Auth Buttons -->
            <div class="flex items-center gap-2 sm:gap-3">
                @auth
                    {{-- Dashboard (BIRU) --}}
                    @php
                        $dashboardRoute = match(auth()->user()->role) {
                            'passenger' => 'passenger.dashboard',
                            'admin' => 'admin.dashboard',
                            default => 'driver.dashboard',
                        };
                    @endphp

                    <a href="{{ route($dashboardRoute) }}"
                    class="inline-flex items-center gap-2 whitespace-nowrap
                            bg-blue-600 text-white px-3 sm:px-6 py-2.5 rounded-xl text-xs font-bold
                            shadow-xl shadow-blue-600/20 hover:bg-blue-700 hover:-translate-y-0.5 transition-all">
                        <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                        <span>Dashboard</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-2 bg-slate-900 text-white px-3 sm:px-6 py-2.5 rounded-xl text-xs font-bold shadow-xl hover:bg-slate-800 transition-all">
                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                            <span class="sr-only sm:not-sr-only">Keluar</span>
                        </button>
                    </form>
                @else
                    {{-- Masuk (BIRU) --}}
                    <a href="{{ route('login') }}"
                       class="bg-blue-600 text-white px-3 sm:px-6 py-2.5 rounded-xl text-xs font-bold shadow-xl shadow-blue-600/20 hover:bg-blue-700 hover:-translate-y-0.5 transition-all">
                        Masuk
                    </a>

                    {{-- Register (HITAM) --}}
                    <a href="{{ route('register') }}"
                       class="bg-slate-900 text-white px-3 sm:px-6 py-2.5 rounded-xl text-xs font-bold shadow-xl hover:bg-slate-800 transition-all">
                        Register
                    </a>
                @endauth
            </div>

        </div>
    </div>
</nav>
