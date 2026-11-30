@php
    use Carbon\Carbon;

    $showNewFeature = now()->lte(Carbon::create(2026, 8, 20, 23, 59, 59));
    $activeRole = session('active_role', 'Pegawai');

    $isOperator = $activeRole === 'Operator';

    $canPerencanaan = in_array($activeRole, ['Admin Full', 'Operator'], true);

    $canBBMKegiatan = in_array($activeRole, ['Pegawai', 'Operator']);
    $canKinerjaPrioritas = $isOperator;
    $canLaporanAktivitas = $isOperator;
    $canLaporanSubKegiatan = $isOperator;
    $canInputSPJ = in_array($activeRole, ['Operator', 'Operator SPJ']);
    $canPAD = in_array($activeRole, ['Operator PAD']);
    $canStandarHarga = in_array($activeRole, ['Operator']);
    $canPermintaanKAK = $isOperator;
    $canSHS = $isOperator;
@endphp

<aside id="sidebar"
    class="fixed left-0 top-0 bottom-0 z-50 w-72 flex flex-col bg-white border-r border-slate-200
    transform -translate-x-full lg:translate-x-0 transition-transform duration-300">

    <div class="p-6">

        <div class="flex items-center gap-3">

            <div class="w-12 h-12 rounded-2xl bg-blue-50 flex items-center justify-center">
                <img src="{{ asset('image/logo-saplarin.png') }}" class="w-9 h-9 object-contain">
            </div>

            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                    SAPLARIN
                </h1>

                <p class="text-xs text-slate-500">
                    Pelaporan Internal
                </p>
            </div>
            <div class="flex justify-end p-4 lg:hidden">

                <button id="btnCloseSidebar" class="w-10 h-10 rounded-xl hover:bg-slate-100 text-slate-700">

                    ✕

                </button>

            </div>
        </div>

        <div
            class="mt-6 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 p-4 text-white shadow-lg shadow-blue-100">
            <p class="text-xs opacity-80">Login sebagai</p>

            <button onclick="openRoleModal()" class="mt-1 text-left w-full">
                <div class="flex items-center justify-between">
                    <span class="font-semibold">
                        {{ $activeRole }}
                    </span>

                    <span class="text-xs bg-white/20 px-2 py-1 rounded-lg">
                        Ganti
                    </span>
                </div>
            </button>
        </div>

        @if (in_array($activeRole, ['Admin Full', 'Operator'], true))
            <a href="{{ route('perencanaan.dashboard') }}"
                class="mt-3 flex items-center justify-between w-full px-4 py-3 rounded-xl
        bg-indigo-50 border border-indigo-200 text-indigo-700
        hover:bg-indigo-100 hover:border-indigo-300 transition group">

                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-lg bg-indigo-600 text-white
    flex items-center justify-center shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                            stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <path d="M8 2v4M16 2v4M3 10h18" />
                            <path d="M8 14h3M8 17h7" />
                        </svg>
                    </div>

                    <div>
                        <div class="text-sm font-bold">Perencanaan</div>
                        <div class="text-[10px] text-indigo-500">
                            Buka modul perencanaan
                        </div>
                    </div>
                </div>

                <i
                    class="bi bi-arrow-up-right text-indigo-500 group-hover:translate-x-0.5
            group-hover:-translate-y-0.5 transition"></i>
            </a>
        @endif

    </div>

    <nav class="flex-1 px-4 space-y-1 overflow-y-auto pb-4">

        <a href="{{ route('user.dashboard') }}"
            class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
            {{ request()->routeIs('user.dashboard')
                ? 'bg-blue-50 text-blue-700'
                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
            <span>🏠</span>
            <span>Dashboard</span>
        </a>

        @if ($canBBMKegiatan)
            <a href="{{ route('user.bbm.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
                {{ request()->routeIs('user.bbm*')
                    ? 'bg-blue-50 text-blue-700'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>⛽</span>
                <span>BBM Kegiatan</span>
            </a>

            @if ($showNewFeature)
                <div class="px-2 pt-2 pb-1">

                    <div class="flex items-center gap-2">

                        <span class="text-xs font-bold uppercase tracking-wider text-blue-600">

                            ✨ New Features

                        </span>

                    </div>

                </div>
            @endif

            <a href="{{ route('user.booking-ruang.dashboard') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
    {{ request()->routeIs('user.booking-ruang*')
        ? 'bg-blue-50 text-blue-700'
        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">

                <span>🏢</span>

                <div class="flex-1">

                    <div class="flex items-center gap-2">

                        <span>Booking Ruang Rapat</span>

                        @if ($showNewFeature)
                            <span
                                class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">

                                NEW

                            </span>
                        @endif

                    </div>

                </div>

            </a>
        @endif

        @if ($canKinerjaPrioritas)
            <a href="{{ route('user.program-prioritas.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
                {{ request()->routeIs('user.program-prioritas*')
                    ? 'bg-blue-50 text-blue-700'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>🎯</span>
                <span>Kinerja Prioritas</span>
            </a>
        @endif

        @if ($canLaporanAktivitas)
            <a href="{{ route('user.laporan-aktivitas.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
                {{ request()->routeIs('user.laporan-aktivitas*')
                    ? 'bg-blue-50 text-blue-700'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>📋</span>
                <span>Laporan Aktivitas</span>
            </a>
        @endif

        @if ($canLaporanSubKegiatan)
            <a href="{{ route('user.laporan-sub-kegiatan.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
                {{ request()->routeIs('user.laporan-sub-kegiatan*')
                    ? 'bg-blue-50 text-blue-700'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>📊</span>
                <span>Laporan Sub Kegiatan</span>
            </a>
        @endif

        {{-- PENERIMAAN PAD --}}

        @if ($canPAD)
            <a href="{{ route('user.pad.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
    {{ request()->routeIs('user.pad*')
        ? 'bg-blue-50 text-blue-700'
        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">

                <span>📈</span>

                <span>Realisasi Penerimaan</span>

            </a>
        @endif
        @if ($canInputSPJ)
            <a href="{{ route('user.spj.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
                {{ request()->routeIs('user.spj*')
                    ? 'bg-blue-50 text-blue-700'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>📉</span>
                <span>Realisasi Pengeluaran</span>
            </a>
        @endif

        @if ($canSHS)
            <a href="{{ route('user.shs.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
        {{ request()->routeIs('user.shs*')
            ? 'bg-blue-50 text-blue-700'
            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>📦</span>
                <span>Usulan SHS</span>
            </a>
        @endif
        @if ($canStandarHarga)
            <a href="{{ route('user.standar-harga.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
        {{ request()->routeIs('user.standar-harga*')
            ? 'bg-blue-50 text-blue-700'
            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">

                <span>📋</span>

                <span>Penggunaan SSH / ASB</span>

            </a>
        @endif

        @if ($canPermintaanKAK)
            <a href="{{ route('user.permintaan-kak.index') }}"
                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-medium transition
            {{ request()->routeIs('user.permintaan-kak*')
                ? 'bg-blue-50 text-blue-700'
                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <span>📄</span>
                <span>Permintaan KAK</span>
            </a>
        @endif

        <a href="javascript:void(0)"
            class="flex items-center justify-between px-4 py-3 rounded-2xl bg-slate-100 text-slate-400 cursor-not-allowed">
            <div class="flex items-center gap-3">
                <span>🛢️</span>
                <span>Permintaan BBM Rutin</span>
            </div>

            <span class="text-[10px] bg-slate-200 px-2 py-1 rounded-full">
                Soon
            </span>
        </a>

        <a href="javascript:void(0)"
            class="flex items-center justify-between px-4 py-3 rounded-2xl bg-slate-100 text-slate-400 cursor-not-allowed">
            <div class="flex items-center gap-3">
                <span>📊</span>
                <span>PWA</span>
            </div>

            <span class="text-[10px] bg-slate-200 px-2 py-1 rounded-full">
                Soon
            </span>
        </a>

        <a href="javascript:void(0)"
            class="flex items-center justify-between px-4 py-3 rounded-2xl bg-slate-100 text-slate-400 cursor-not-allowed">
            <div class="flex items-center gap-3">
                <span>🕘</span>
                <span>Riwayat</span>
            </div>

            <span class="text-[10px] bg-slate-200 px-2 py-1 rounded-full">
                Soon
            </span>
        </a>

    </nav>

    <div class="p-4 border-t border-slate-200">
        <a href="{{ route('logout') }}"
            class="flex items-center justify-center gap-2 w-full px-4 py-3 rounded-2xl bg-red-50 text-red-600 font-semibold hover:bg-red-100 transition">
            Logout
        </a>
    </div>

    @include('user.partials.role-modal')

</aside>
