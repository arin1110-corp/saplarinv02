
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SAPLARIN Perencanaan')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #102b50;
            --navy-dark: #0b1e38;
            --blue: #2675df;
            --blue-light: #eaf2ff;
            --surface: #ffffff;
            --body: #f3f6fb;
            --text: #23344d;
            --muted: #8391a7;
            --border: #e9eef5;
            --sidebar-width: 260px;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--body);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 13px;
        }

        a { text-decoration: none; }

        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1000;
            background: linear-gradient(180deg, var(--navy) 0%, var(--navy-dark) 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
            transition: .25s ease;
        }

        .brand {
            height: 82px;
            padding: 0 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255,255,255,.09);
        }

        .brand-logo {
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: linear-gradient(135deg, #4e9bff, #1764c7);
            font-size: 21px;
            box-shadow: 0 5px 15px rgba(0,0,0,.2);
        }

        .brand-name { font-size: 17px; font-weight: 800; letter-spacing: 1px; }
        .brand-sub { color: #a9bdd8; font-size: 9px; letter-spacing: 1.4px; margin-top: 3px; }

        .sidebar-content { padding: 25px 15px; overflow-y: auto; flex: 1; }

        .menu-label {
            color: #829ab9;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.5px;
            padding: 0 13px;
            margin: 17px 0 10px;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px 14px;
            margin: 4px 0;
            color: #b9c9dd;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 500;
            transition: .2s;
        }

        .menu-link i { font-size: 17px; width: 20px; text-align: center; }

        .menu-link:hover {
            color: #fff;
            background: rgba(255,255,255,.08);
        }

        .menu-link.active {
            color: #fff;
            background: linear-gradient(100deg, #2678df, #1859ae);
            box-shadow: 0 6px 15px rgba(0,0,0,.17);
            font-weight: 700;
        }

        .sidebar-bottom {
            padding: 17px 20px;
            border-top: 1px solid rgba(255,255,255,.09);
            color: #829ab9;
            font-size: 10px;
        }

        .main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: .25s ease;
        }

        .topbar {
            height: 76px;
            background: #fff;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            position: sticky;
            top: 0;
            z-index: 900;
        }

        .topbar-title { font-size: 14px; font-weight: 700; color: var(--navy); }
        .topbar-subtitle { font-size: 10px; color: var(--muted); margin-top: 4px; }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: var(--blue-light);
            color: var(--blue);
            font-weight: 800;
        }

        .user-name { font-size: 11px; font-weight: 700; color: var(--navy); }
        .user-role { font-size: 9px; color: var(--muted); margin-top: 3px; }

        .content { padding: 30px 32px 40px; max-width: 1600px; margin: auto; }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-title { font-size: 23px; font-weight: 800; color: var(--navy); letter-spacing: -.7px; }
        .page-description { color: var(--muted); font-size: 11px; margin-top: 7px; }

        .section-title { font-size: 13px; font-weight: 800; color: var(--navy); }
        .section-caption { font-size: 10px; color: var(--muted); margin-top: 5px; }

        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 13px;
            box-shadow: 0 4px 18px rgba(30,55,90,.035);
        }

        .panel-header {
            padding: 19px 21px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .panel-body { padding: 21px; }

        .btn-primary-custom {
            background: var(--blue);
            color: #fff;
            border: 0;
            border-radius: 8px;
            padding: 10px 15px;
            font-size: 11px;
            font-weight: 700;
        }

        .btn-primary-custom:hover { background: #155fbd; color: #fff; }

        .mobile-toggle { display: none; border: 0; background: transparent; font-size: 23px; color: var(--navy); }

        @media(max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main { margin-left: 0; }
            .mobile-toggle { display: inline-block; }
            .topbar { padding: 0 18px; }
            .content { padding: 24px 18px; }
        }

        @media(max-width: 575px) {
            .page-heading { align-items: flex-start; gap: 15px; flex-direction: column; }
            .page-title { font-size: 20px; }
            .topbar-user .user-info { display: none; }
        }
    </style>

    @stack('styles')
</head>
<body>

    @include('ModulPerencanaan.layouts.sidebar')

    <main class="main">
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="mobile-toggle" onclick="toggleSidebar()" aria-label="Buka menu">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <div class="topbar-title">SAPLARIN <span class="text-primary">/</span> Perencanaan</div>
                    <div class="topbar-subtitle">Sistem Administrasi dan Perencanaan Terintegrasi</div>
                </div>
            </div>

            <div class="topbar-user">
                <div class="text-end user-info">
                    <div class="user-name">{{ session('nama') ?? auth()->user()->name ?? 'Pengguna SAPLARIN' }}</div>
                    <div class="user-role">Administrator Perencanaan</div>
                </div>
                <div class="user-avatar">
                    {{ strtoupper(substr(session('nama') ?? (auth()->user()->name ?? 'U'), 0, 1)) }}
                </div>
            </div>
        </header>

        <section class="content">
            @yield('content')
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('show');
        }

        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const toggle = document.querySelector('.mobile-toggle');

            if (window.innerWidth <= 991 &&
                sidebar.classList.contains('show') &&
                !sidebar.contains(event.target) &&
                !toggle.contains(event.target)) {
                sidebar.classList.remove('show');
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
