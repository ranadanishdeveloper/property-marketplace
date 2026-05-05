<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Dashboard') | WasilaConnect</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/organization-admin.css') }}">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3F72AF',
                        'primary-light': '#5a8dd1',
                        'primary-dark': '#2d5a8a',
                        secondary: '#112D4E',
                        danger: '#ef4444',
                        surface: '#DBE2EF',
                        background: '#F9F7F7',
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    @vite(['resources/css/super-admin.css'])
</head>

<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo-box">W</div>
            <h2 class="logo-text">Wesila<span>Connect</span></h2>
        </div>

        <nav class="nav-menu">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i data-lucide="layout-dashboard"></i>
                Dashboard
            </a>
            <a href="{{ route('admin.organizations.index') }}" class="nav-link {{ request()->routeIs('admin.organizations.*') ? 'active' : '' }}">
                <i data-lucide="building-2"></i>
                Organizations
            </a>
            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i data-lucide="users"></i>
                Users
            </a>
            <a href="{{ route('admin.packages.index') }}" class="nav-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}">
                <i data-lucide="package"></i>
                Organization Packages
            </a>
            <a href="#" class="nav-link">
                <i data-lucide="settings"></i>
                Settings
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-card">
                <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&background=4f46e5&color=fff" class="user-avatar" alt="User">
                <div class="user-info">
                    <p class="user-name">{{ auth()->user()->name }}</p>
                    <p class="user-role">Super Admin</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="layouts-admin__inline-1">
                @csrf
                <button type="submit" class="btn btn-logout layouts-admin__inline-2">
                    <i data-lucide="log-out"></i>
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <main class="main">
        <header>
            <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
            <div class="header-actions">
                <span id="current-time" class="layouts-admin__inline-3"></span>
            </div>
        </header>

        <div class="content">
            @yield('content')
        </div>
    </main>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        // Update time
        function updateTime() {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            document.getElementById('current-time').textContent = now.toLocaleDateString('en-US', options);
        }
        updateTime();
        setInterval(updateTime, 60000);
    </script>
</body>

</html>