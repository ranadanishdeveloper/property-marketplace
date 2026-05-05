<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Organization Dashboard') - WesilaConnect</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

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

    @vite(['resources/css/organization-admin.css'])
</head>

<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo-box">W</div>
            <div class="logo-text">Wesila<span>Connect</span></div>
        </div>

        @if(isset($organizations) && $organizations->count() > 1)
        <div class="org-switcher">
            <div class="org-dropdown" id="orgDropdown">
                <button class="org-dropdown-btn" onclick="toggleOrgDropdown()">
                    <i data-lucide="building-2"></i>
                    <span>{{ $tenant->name }}</span>
                    <i data-lucide="chevron-down" class="org-dropdown-chevron"></i>
                </button>
                <div class="org-dropdown-menu">
                    @foreach($organizations as $org)
                        @if($org->id !== $tenant->id)
                        <a href="{{ route('org.dashboard', ['tenant' => $org->id]) }}" class="org-dropdown-item">
                            <i data-lucide="building-2"></i>
                            <span>{{ $org->name }}</span>
                        </a>
                        @else
                        <div class="org-dropdown-item active">
                            <i data-lucide="check"></i>
                            <span>{{ $org->name }}</span>
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <nav class="sidebar-nav">
            <div class="nav-group">
                <div class="nav-group-title">Management</div>
                <a href="{{ route('org.dashboard', ['tenant' => $tenant->id]) }}" class="nav-item {{ request()->routeIs('org.dashboard') ? 'active' : '' }}">
                    <span class="nav-icon"><i data-lucide="layout-dashboard"></i></span>
                    <span class="nav-text">Dashboard</span>
                </a>
                <a href="{{ route('org.services', ['tenant' => $tenant->id]) }}" class="nav-item {{ request()->routeIs('org.services') ? 'active' : '' }}">
                    <span class="nav-icon"><i data-lucide="briefcase"></i></span>
                    <span class="nav-text">Services</span>
                </a>
                <a href="{{ route('org.properties', ['tenant' => $tenant->id]) }}" class="nav-item {{ request()->routeIs('org.properties') ? 'active' : '' }}">
                    <span class="nav-icon"><i data-lucide="building-2"></i></span>
                    <span class="nav-text">Properties</span>
                </a>
                <a href="{{ route('org.users', ['tenant' => $tenant->id]) }}" class="nav-item {{ request()->routeIs('org.users') ? 'active' : '' }}">
                    <span class="nav-icon"><i data-lucide="users"></i></span>
                    <span class="nav-text">Users</span>
                </a>
                <a href="{{ route('org.marketplace-packages.index', ['tenant' => $tenant->id]) }}" class="nav-item {{ request()->routeIs('org.marketplace-packages.*') ? 'active' : '' }}">
                    <span class="nav-icon"><i data-lucide="package"></i></span>
                    <span class="nav-text">Marketplace Packages</span>
                </a>
            </div>

            <div class="nav-group">
                <div class="nav-group-title">Account</div>
                <div class="nav-collapsible {{ in_array(Route::currentRouteName(), ['org.subscription', 'org.billing']) ? 'open' : '' }}">
                    <button class="nav-item nav-collapsible-trigger" onclick="toggleCollapse(this)">
                        <span class="nav-icon"><i data-lucide="credit-card"></i></span>
                        <span class="nav-text">Payment</span>
                        <span class="nav-chevron"><i data-lucide="chevron-down"></i></span>
                    </button>
                    <div class="nav-collapsible-content">
                        <a href="{{ route('org.subscription', ['tenant' => $tenant->id]) }}" class="nav-subitem {{ Route::currentRouteName() === 'org.subscription' ? 'active' : '' }}">
                            <span class="nav-dot"></span>
                            <span>Subscription</span>
                        </a>
                        <a href="{{ route('org.billing', ['tenant' => $tenant->id]) }}" class="nav-subitem {{ Route::currentRouteName() === 'org.billing' ? 'active' : '' }}">
                            <span class="nav-dot"></span>
                            <span>Billing</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="sidebar-footer">
            <form id="logout-form" action="{{ route('tenant.dashboard.logout', ['tenant' => $tenant->id]) }}" method="POST" class="layouts-org-dashboard__logout-form">
                @csrf
            </form>
            <form action="{{ route('api.organizations.destroy', ['id' => $tenant->id]) }}" method="POST" onsubmit="return confirm('ARE YOU SURE? This will permanently delete the organization and all its data.')" class="layouts-org-dashboard__delete-form">
                @csrf
                @method('DELETE')
                <button type="submit" class="danger-btn">
                    <i data-lucide="trash-2"></i>
                    Delete Organization
                </button>
            </form>
            <button type="button" class="logout-btn" onclick="localStorage.removeItem('user'); localStorage.removeItem('token'); document.getElementById('logout-form').submit();">
                <i data-lucide="log-out"></i>
                Logout
            </button>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <div class="topbar-title">@yield('page_title', 'Dashboard')</div>
            </div>

            <div class="topbar-actions">
                <button class="icon-btn" title="Notifications">
                    <i data-lucide="bell" class="layouts-org-dashboard__inline-1"></i>
                </button>
                <button class="icon-btn" title="Help">
                    <i data-lucide="help-circle" class="layouts-org-dashboard__inline-2"></i>
                </button>
                <div class="user-menu">
                    <div class="user-info">
                        <span class="user-name">{{ auth()->user()->name }}</span>
                        <span class="user-org">{{ $tenant->name }}</span>
                    </div>
                    <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&background=6366f1&color=fff" alt="Avatar" class="avatar">
                </div>
            </div>
        </header>

        <main class="content">
            @yield('content')
        </main>
    </div>

    <script>
        lucide.createIcons();

        function toggleCollapse(btn) {
            const collapsible = btn.closest('.nav-collapsible');
            collapsible.classList.toggle('open');
        }

        function toggleOrgDropdown() {
            const dropdown = document.getElementById('orgDropdown');
            if (dropdown) {
                dropdown.classList.toggle('open');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const currentRoute = window.location.pathname;
            if (currentRoute.includes('/org/subscription') || currentRoute.includes('/org/billing')) {
                const collapsible = document.querySelector('.nav-collapsible');
                if (collapsible) collapsible.classList.add('open');
            }

            document.addEventListener('click', function(e) {
                const dropdown = document.getElementById('orgDropdown');
                if (dropdown && !dropdown.contains(e.target)) {
                    dropdown.classList.remove('open');
                }
            });
        });
    </script>
    @yield('scripts')
</body>

</html>
