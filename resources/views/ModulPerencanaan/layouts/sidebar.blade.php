@php
    /*
    |--------------------------------------------------------------------------
    | DATA PENGGUNA DAN ROLE
    |--------------------------------------------------------------------------
    */

    $role = session('perencanaan_role', session('active_role', ''));

    $namaUser = session('pegawai_nama') ?? (session('perencanaan_nama') ?? 'Pengguna SAPLARIN');

    $roles = session('roles', []);

    if (is_string($roles)) {
        $roles = [$roles];
    }

    $isAdmin = $role === 'Admin Full';
    $isOperator = $role === 'Operator';

    $initial = strtoupper(substr(trim($namaUser), 0, 1));

    /*
    |--------------------------------------------------------------------------
    | ROUTE AKTIF
    |--------------------------------------------------------------------------
    */

    $currentRoute = request()->route() ? request()->route()->getName() : '';

    $isDashboardActive = $currentRoute === 'perencanaan.dashboard';

    $isRkaActive = str_starts_with($currentRoute ?? '', 'perencanaan.rka.');

    $isTerverifikasiActive = str_starts_with($currentRoute ?? '', 'perencanaan.terverifikasi.');

    $isDelegasiActive = str_starts_with($currentRoute ?? '', 'perencanaan.delegasi.');

    $isTugasActive = str_starts_with($currentRoute ?? '', 'perencanaan.tugas.');

    /*
    |--------------------------------------------------------------------------
    | ROUTE KEMBALI KE SAPLARIN
    |--------------------------------------------------------------------------
    */

    $adminRoles = ['Admin Full', 'Admin Arsiparis', 'Admin BBM'];

    $routeKembali = in_array(session('active_role'), $adminRoles, true) ? 'admin.dashboard' : 'user.dashboard';
@endphp


<aside class="sidebar">

    {{-- BRAND --}}
    <div class="brand">

        <div class="brand-logo">
            <i class="bi bi-layers-half"></i>
        </div>

        <div>
            <div class="brand-name">SAPLARIN</div>
            <div class="brand-sub">MODUL PERENCANAAN</div>
        </div>

    </div>


    {{-- SIDEBAR CONTENT --}}
    <div class="sidebar-content">

        {{-- MENU UTAMA --}}
        <div class="menu-label">MENU UTAMA</div>

        <a href="{{ route('perencanaan.dashboard') }}" class="menu-link {{ $isDashboardActive ? 'active' : '' }}">

            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>

        </a>

        @if ($isAdmin)
            {{-- DATA RKA --}}
            <a href="{{ route('perencanaan.rka.index') }}" class="menu-link {{ $isRkaActive ? 'active' : '' }}">

                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Data RKA</span>

            </a>
        @endif


        {{-- PERENCANAAN TERVERIFIKASI --}}
        <a href="{{ route('perencanaan.terverifikasi.index') }}"
            class="menu-link {{ $isTerverifikasiActive ? 'active' : '' }}">

            <i class="bi bi-file-earmark-check"></i>
            <span>Perencanaan</span>

        </a>


        {{-- MENU ADMIN FULL --}}
        @if ($isAdmin)
            <div class="menu-label">PENGELOLAAN ANGGARAN</div>

            <a href="{{ route('perencanaan.rka.create') }}" class="menu-link">

                <i class="bi bi-cloud-arrow-up"></i>
                <span>Import RKA</span>

            </a>

            <a href="{{ route('perencanaan.analisis-anggaran.index') }}"
                class="menu-link {{ request()->routeIs('perencanaan.analisis-anggaran.*') ? 'active' : '' }}">

                <i class="bi bi-bar-chart-line"></i>
                <span>Analisis Anggaran</span>

            </a>

            <a href="#" class="menu-link">

                <i class="bi bi-sliders"></i>
                <span>Rasionalisasi</span>

            </a>


            {{-- MANAJEMEN --}}
            <div class="menu-label">MANAJEMEN</div>

            <a href="{{ route('perencanaan.delegasi.index') }}"
                class="menu-link {{ $isDelegasiActive ? 'active' : '' }}">

                <i class="bi bi-people"></i>
                <span>Delegasi Tugas</span>

            </a>
        @endif


        {{-- MENU OPERATOR --}}
        @if ($isOperator)
            <div class="menu-label">PEKERJAAN SAYA</div>

            <a href="{{ route('perencanaan.analisis-anggaran.index') }}"
                class="menu-link {{ request()->routeIs('perencanaan.analisis-anggaran.*') ? 'active' : '' }}">

                <i class="bi bi-bar-chart-line"></i>
                <span>Analisis Anggaran</span>

            </a>

            <a href="{{ route('perencanaan.tugas.index') }}" class="menu-link {{ $isTugasActive ? 'active' : '' }}">

                <i class="bi bi-clipboard-check"></i>
                <span>Tugas Saya</span>

            </a>
        @endif

    </div>


    {{-- SIDEBAR FOOTER --}}
    <div class="sidebar-bottom">

        {{-- INFORMASI PENGGUNA --}}
        <div class="d-flex align-items-center gap-2 mb-3">

            <div class="user-avatar"
                style="
                    width:34px;
                    height:34px;
                    font-size:12px;
                    flex-shrink:0;
                ">

                {{ $initial }}

            </div>

            <div class="overflow-hidden">

                <div class="text-white fw-bold text-truncate" style="font-size:11px;">
                    {{ $namaUser }}
                </div>

                <div style="font-size:9px;color:#9db1cc;">
                    {{ $role ?: 'Tidak ada role' }}
                </div>

            </div>

        </div>


        {{-- GANTI ROLE --}}
        @if (count($roles) > 1)

            <div class="mb-3">

                <div class="mb-2"
                    style="
                        font-size:9px;
                        color:#829ab9;
                        font-weight:700;
                        letter-spacing:1px;
                    ">

                    GANTI ROLE

                </div>

                <form action="{{ route('set.role') }}" method="POST">

                    @csrf

                    <input type="hidden" name="from" value="perencanaan">

                    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()"
                        style="
                            background:#19385f;
                            color:#fff;
                            border:1px solid rgba(255,255,255,.15);
                            font-size:11px;
                            border-radius:7px;
                            padding:8px 10px;
                        ">

                        @foreach ($roles as $itemRole)
                            <option value="{{ $itemRole }}" {{ $role === $itemRole ? 'selected' : '' }}
                                style="background:#19385f;color:#fff;">

                                {{ $itemRole }}

                            </option>
                        @endforeach

                    </select>

                </form>

            </div>

        @endif


        {{-- KEMBALI KE SAPLARIN --}}
        <a href="{{ route($routeKembali) }}"
            class="d-flex align-items-center gap-2 text-decoration-none mb-2 saplarin-sidebar-action">

            <i class="bi bi-arrow-left-circle"></i>
            <span>Kembali ke SAPLARIN</span>

        </a>


        {{-- LOGOUT --}}
        <form action="{{ route('logout') }}" method="POST"
            onsubmit="return confirm('Yakin ingin keluar dari SAPLARIN?')">

            @csrf

            <button type="submit"
                class="w-100 d-flex align-items-center gap-2 border-0 text-start saplarin-sidebar-logout">

                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>

            </button>

        </form>


        {{-- COPYRIGHT --}}
        <div class="pt-2 mt-2"
            style="
                border-top:1px solid rgba(255,255,255,.08);
                color:#829ab9;
                font-size:9px;
            ">

            <i class="bi bi-shield-check me-1"></i>
            SAPLARIN Perencanaan

            <div class="mt-1">
                Versi 1.0
            </div>

        </div>

    </div>

</aside>


{{-- SIDEBAR ACTION STYLE --}}
<style>
    .saplarin-sidebar-action {
        color: #c7d6e9;
        font-size: 11px;
        padding: 9px 10px;
        border-radius: 7px;
        transition: .2s ease;
    }

    .saplarin-sidebar-action i,
    .saplarin-sidebar-logout i {
        font-size: 15px;
    }

    .saplarin-sidebar-action:hover {
        color: #fff;
        background: rgba(255, 255, 255, .08);
    }

    .saplarin-sidebar-logout {
        background: transparent;
        color: #ff9b9b;
        font-size: 11px;
        padding: 9px 10px;
        border-radius: 7px;
        transition: .2s ease;
    }

    .saplarin-sidebar-logout:hover {
        color: #ffbaba;
        background: rgba(255, 100, 100, .10);
    }
</style>
