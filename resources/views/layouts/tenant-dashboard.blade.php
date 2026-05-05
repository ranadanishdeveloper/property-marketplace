<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace Dashboard')</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#2563eb',
                        secondary: '#10b981',
                    }
                }
            }
        }
    </script>
    @php
    $tenantLabel = \Illuminate\Support\Str::of($tenantId ?? '')
    ->replace('-', ' ')
    ->title();
    @endphp
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
    </style>
</head>

<body class="bg-gray-50 min-h-screen">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 text-white flex flex-col fixed h-full overflow-y-auto">
            <div class="p-5">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-11 h-11 bg-gradient-to-br from-blue-500 to-emerald-500 rounded-xl flex items-center justify-center font-bold text-white shadow-lg">WC</div>
                    <div>
                        <strong class="block text-sm font-semibold text-gray-100">@yield('role_label', 'Workspace')</strong>
                        <span class="text-xs text-gray-400">{{ $tenantLabel }}</span>
                    </div>
                </div>
                <div class="bg-slate-800/50 rounded-xl p-4 border border-slate-700/50">
                    <strong class="block text-sm font-medium text-gray-100 mb-1">{{ $tenantLabel }}</strong>
                    <span class="text-xs text-gray-400">@yield('tenant_summary', 'Organization workspace')</span>
                </div>
            </div>
            
            <nav class="flex-1 px-3 py-2">
                @yield('sidebar_nav')
            </nav>

            <div class="p-4 border-t border-slate-700/50">
                <form method="POST" action="{{ route('tenant.dashboard.logout', ['tenant' => $tenantId]) }}" onsubmit="window.localStorage.removeItem('user'); window.localStorage.removeItem('token');">
                    @csrf
                    <button type="submit" class="w-full px-4 py-2.5 text-sm font-medium text-gray-300 bg-slate-800 hover:bg-slate-700 rounded-lg border border-slate-700 hover:border-slate-600 transition-all">Logout</button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 ml-64 p-8">
            <div class="max-w-6xl mx-auto">
                <!-- Hero Section -->
                @if (trim($__env->getSection('hero_title')) || trim($__env->getSection('hero_description')))
                <div class="bg-white rounded-2xl p-8 border border-gray-200 shadow-sm mb-8">
                    <div class="flex gap-8">
                        <div class="flex-1">
                            @if (trim($__env->getSection('hero_eyebrow')))
                            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">@yield('hero_eyebrow')</span>
                            @endif
                            @if (trim($__env->getSection('hero_title')))
                            <h1 class="text-2xl font-bold text-gray-900 mt-1 mb-3">@yield('hero_title')</h1>
                            @endif
                            @if (trim($__env->getSection('hero_description')))
                            <p class="text-gray-500 mb-5">@yield('hero_description')</p>
                            @endif
                            @if (trim($__env->getSection('hero_actions')))
                            <div class="flex gap-3">
                                @yield('hero_actions')
                            </div>
                            @endif
                        </div>
                        @if (trim($__env->getSection('hero_side_items')))
                        <div class="w-72 shrink-0">
                            <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
                                @if (trim($__env->getSection('hero_side_title')))
                                <strong class="block text-sm font-semibold text-gray-900 mb-1">@yield('hero_side_title')</strong>
                                @endif
                                @if (trim($__env->getSection('hero_side_description')))
                                <span class="block text-xs text-gray-500 mb-4">@yield('hero_side_description')</span>
                                @endif
                                <div class="space-y-3">
                                    @yield('hero_side_items')
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Stats Grid -->
                <div class="grid grid-cols-4 gap-4 mb-8">
                    @yield('stats')
                </div>

                <!-- Alerts -->
                @if (session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg mb-6">{{ session('status') }}</div>
                @endif

                @if (session('error'))
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">{{ session('error') }}</div>
                @endif

                @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <strong>Please fix the following:</strong>
                    <ul class="list-disc list-inside mt-2">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    <script>
        lucide.createIcons();

        function switchToRole(role, tenantId) {
            fetch(`/${tenantId}/api/switch-role`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    },
                    body: JSON.stringify({ role: role }),
                })
                .then(response => response.json())
                .then(data => {
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else if (data.message) {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to switch role. Please try again.');
                });
        }
    </script>
</body>

</html>
