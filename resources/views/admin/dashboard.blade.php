@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')
<div class="space-y-8">
    <!-- Welcome Section -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-secondary via-primary-dark to-primary p-8 text-white shadow-xl">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="flex-1">
                <h1 class="text-3xl font-extrabold mb-2">Welcome back, Super Admin</h1>
                <p class="text-white/80 text-lg max-w-xl">Monitor your marketplace ecosystem, manage organizations, and oversee platform growth.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.organizations.index') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-white text-secondary font-bold rounded-xl hover:bg-white/90 transition-colors shadow-lg">
                    <i data-lucide="building-2" class="w-5 h-5"></i>
                    Manage Organization
                </a>
                <a href="{{ route('admin.packages.index') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-white/20 text-white font-bold rounded-xl border border-white/30 hover:bg-white/30 transition-colors">
                    <i data-lucide="package" class="w-5 h-5"></i>
                    Manage Packages
                </a>
            </div>
        </div>
        <!-- Decorative circles -->
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
        <div class="absolute bottom-0 right-1/4 w-32 h-32 bg-primary/30 rounded-full translate-y-1/2"></div>
        <div class="absolute bottom-4 right-8 w-16 h-16 bg-white/10 rounded-full"></div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Total Organizations -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg transition-all duration-300 group relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-primary"></div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 rounded-xl bg-primary/10 flex items-center justify-center">
                    <i data-lucide="building-2" class="w-7 h-7 text-primary"></i>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full">
                    <i data-lucide="trending-up" class="w-3 h-3"></i>
                    +8.5%
                </span>
            </div>
            <div class="text-3xl font-extrabold text-secondary mb-1">{{ number_format($stats['total_organizations']) }}</div>
            <p class="text-sm font-medium text-slate-500">Total Organizations</p>
            <div class="mt-4 h-1.5 bg-surface rounded-full overflow-hidden">
                <div class="h-full bg-primary rounded-full" style="width: 75%"></div>
            </div>
        </div>

        <!-- Active Organizations -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg transition-all duration-300 group relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-emerald-500"></div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 rounded-xl bg-emerald-100 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-7 h-7 text-emerald-600"></i>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full">
                    <i data-lucide="trending-up" class="w-3 h-3"></i>
                    +4.2%
                </span>
            </div>
            <div class="text-3xl font-extrabold text-secondary mb-1">{{ number_format($stats['active_organizations']) }}</div>
            <p class="text-sm font-medium text-slate-500">Active Organizations</p>
            <div class="mt-4 h-1.5 bg-surface rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: 85%"></div>
            </div>
        </div>

        <!-- Total Users -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg transition-all duration-300 group relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-violet-500"></div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 rounded-xl bg-violet-100 flex items-center justify-center">
                    <i data-lucide="users" class="w-7 h-7 text-violet-600"></i>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-violet-50 text-violet-700 text-xs font-bold rounded-full">
                    <i data-lucide="trending-up" class="w-3 h-3"></i>
                    +12%
                </span>
            </div>
            <div class="text-3xl font-extrabold text-secondary mb-1">{{ number_format($stats['total_users']) }}</div>
            <p class="text-sm font-medium text-slate-500">Total Platform Users</p>
            <div class="mt-4 h-1.5 bg-surface rounded-full overflow-hidden">
                <div class="h-full bg-violet-500 rounded-full" style="width: 60%"></div>
            </div>
        </div>

        <!-- Packages -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-lg transition-all duration-300 group relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-amber-500"></div>
            <div class="flex items-start justify-between mb-4">
                <div class="w-14 h-14 rounded-xl bg-amber-100 flex items-center justify-center">
                    <i data-lucide="package" class="w-7 h-7 text-amber-600"></i>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-600 text-xs font-bold rounded-full">
                    Active
                </span>
            </div>
            <div class="text-3xl font-extrabold text-secondary mb-1">{{ number_format($stats['total_packages']) }}</div>
            <p class="text-sm font-medium text-slate-500">Available Packages</p>
            <div class="mt-4 h-1.5 bg-surface rounded-full overflow-hidden">
                <div class="h-full bg-amber-500 rounded-full" style="width: 45%"></div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Organizations Table -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h3 class="text-lg font-bold text-secondary">Recent Organizations</h3>
                    <span class="px-2.5 py-1 bg-surface text-secondary text-xs font-semibold rounded-full">{{ $recent_organizations->count() }} records</span>
                </div>
                <a href="{{ route('admin.organizations.index') }}" class="inline-flex items-center gap-1 text-primary font-semibold text-sm hover:text-primary-dark transition-colors">
                    View All
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-surface">
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Organization</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Owner</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Package</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recent_organizations as $org)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary to-primary-dark flex items-center justify-center text-white font-bold text-sm">
                                        {{ substr($org->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-secondary">{{ $org->name }}</p>
                                        <p class="text-xs text-slate-500">Business</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-secondary">{{ $org->owner->name ?? 'N/A' }}</p>
                                <p class="text-sm text-slate-500">{{ $org->owner->email ?? 'N/A' }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1.5 bg-surface text-secondary text-xs font-semibold rounded-lg border border-slate-200">
                                    {{ $org->package->name ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold
                                    {{ $org->status === 'Active' ? 'bg-emerald-50 text-emerald-700' : 
                                       ($org->status === 'Suspended' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600') }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                    {{ $org->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-500 font-medium">
                                {{ $org->created_at->format('M d, Y') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="text-lg font-bold text-secondary">Recent Activity</h3>
            </div>
            <div class="p-4 space-y-4">
                <!-- Activity Item 1 -->
                <div class="flex gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="user-plus" class="w-5 h-5 text-emerald-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-secondary text-sm">New Organization</p>
                        <p class="text-sm text-slate-500 truncate">Alpha Real Estate joined the platform</p>
                        <p class="text-xs text-slate-400 mt-1">2 hours ago</p>
                    </div>
                </div>

                <!-- Activity Item 2 -->
                <div class="flex gap-3">
                    <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="credit-card" class="w-5 h-5 text-primary"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-secondary text-sm">Subscription Upgraded</p>
                        <p class="text-sm text-slate-500 truncate">Tech Solutions Inc. upgraded to Premium</p>
                        <p class="text-xs text-slate-400 mt-1">5 hours ago</p>
                    </div>
                </div>

                <!-- Activity Item 3 -->
                <div class="flex gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-secondary text-sm">Payment Failed</p>
                        <p class="text-sm text-slate-500 truncate">Daily Cleaners LLC payment declined</p>
                        <p class="text-xs text-slate-400 mt-1">1 day ago</p>
                    </div>
                </div>

                <!-- Activity Item 4 -->
                <div class="flex gap-3">
                    <div class="w-10 h-10 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="user-check" class="w-5 h-5 text-violet-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-secondary text-sm">Admin Assigned</p>
                        <p class="text-sm text-slate-500 truncate">Robert King assigned to Global Properties</p>
                        <p class="text-xs text-slate-400 mt-1">2 days ago</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 flex items-center justify-center">
                    <i data-lucide="dollar-sign" class="w-6 h-6 text-emerald-600"></i>
                </div>
                <div>
                    <p class="text-2xl font-extrabold text-secondary">$24,580</p>
                    <p class="text-sm font-medium text-slate-500">Monthly Revenue</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-100 flex items-center justify-center">
                    <i data-lucide="clock" class="w-6 h-6 text-amber-600"></i>
                </div>
                <div>
                    <p class="text-2xl font-extrabold text-secondary">12</p>
                    <p class="text-sm font-medium text-slate-500">Pending Approvals</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-red-100 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-6 h-6 text-red-600"></i>
                </div>
                <div>
                    <p class="text-2xl font-extrabold text-secondary">5</p>
                    <p class="text-sm font-medium text-slate-500">Expiring Subscriptions</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>
@endsection