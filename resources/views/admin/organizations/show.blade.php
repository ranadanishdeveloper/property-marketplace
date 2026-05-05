@extends('layouts.admin')

@section('title', $organization->name)
@section('page_title')
<div class="flex items-center gap-2">
    <a href="{{ route('admin.organizations.index') }}" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-500 hover:bg-primary hover:text-white hover:border-primary transition-all">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
    </a>
    <span class="font-bold text-secondary">{{ $organization->name }}</span>
</div>
@endsection

@section('content')
<div class="space-y-8">
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Sidebar - Organization Info -->
        <div class="lg:col-span-1 space-y-6">
            <!-- Profile Card -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
                <!-- Profile Header with Gradient -->
                <div class="bg-gradient-to-br from-primary to-secondary p-8 text-center">
                    <div class="w-24 h-24 mx-auto bg-white rounded-2xl flex items-center justify-center text-primary text-4xl font-extrabold shadow-lg mb-4 ring-4 ring-white/30">
                        {{ strtoupper(substr($organization->name, 0, 1)) }}
                    </div>
                    <h2 class="text-2xl font-bold text-white">{{ $organization->name }}</h2>
                    <span class="inline-flex items-center gap-2 mt-3 px-4 py-1.5 rounded-full text-xs font-bold
                        {{ $organization->status === 'active' ? 'bg-emerald-400/20 text-emerald-100 ring-1 ring-emerald-400/30' : 
                           ($organization->status === 'inactive' ? 'bg-red-400/20 text-red-100 ring-1 ring-red-400/30' : 
                           'bg-white/20 text-white/80 ring-1 ring-white/30') }}">
                        <span class="w-2 h-2 rounded-full bg-current {{ $organization->status === 'active' ? 'animate-pulse' : '' }}"></span>
                        {{ ucfirst($organization->status) }}
                    </span>
                </div>

                <!-- Organization Details -->
                <div class="p-6 space-y-5">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center flex-shrink-0">
                            <i data-lucide="package" class="w-5 h-5 text-primary"></i>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Subscription Package</p>
                            <p class="text-secondary font-semibold mt-1">{{ $organization->package->name ?? 'Free Tier' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="calendar" class="w-5 h-5 text-blue-600"></i>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Renewal Date</p>
                            <p class="text-secondary font-semibold mt-1">
                                {{ $organization->subscription_ends_at ? \Carbon\Carbon::parse($organization->subscription_ends_at)->format('M d, Y') : 'Lifetime' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="user" class="w-5 h-5 text-purple-600"></i>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Owner Information</p>
                            <p class="text-secondary font-semibold mt-1">{{ $organization->owner->name ?? 'N/A' }}</p>
                            <p class="text-sm text-slate-500">{{ $organization->owner->email ?? 'N/A' }}</p>
                        </div>
                    </div>

                    @if($organization->domains->count() > 0)
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="globe" class="w-5 h-5 text-emerald-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Domains</p>
                            @foreach($organization->domains as $domain)
                            <a href="http://{{ $domain->domain }}" target="_blank"
                                class="block text-primary hover:text-primary-dark font-medium text-sm mb-1 hover:underline">
                                {{ $domain->domain }}
                            </a>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Actions Card -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-sm font-bold text-secondary mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <!-- Status Display -->
                    <div class="flex items-center gap-3 px-4 py-3 rounded-xl {{ $organization->status === 'active' ? 'bg-emerald-50 border border-emerald-200' : 'bg-red-50 border border-red-200' }}">
                        <div class="w-3 h-3 rounded-full {{ $organization->status === 'active' ? 'bg-emerald-500 animate-pulse' : 'bg-red-500' }}"></div>
                        <span class="font-bold text-sm {{ $organization->status === 'active' ? 'text-emerald-700' : 'text-red-700' }}">
                            {{ ucfirst($organization->status) }} Organization
                        </span>
                    </div>

                    <button id="toggle-status-btn" 
                        onclick="toggleOrganizationStatus('{{ $organization->id }}')"
                        class="w-full flex items-center justify-center gap-2 px-4 py-3 font-semibold rounded-xl transition-colors duration-200
                        {{ $organization->status === 'active' 
                            ? 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100' 
                            : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }}">
                        @if($organization->status === 'active')
                            <i data-lucide="pause-circle" class="w-4 h-4"></i>
                            Suspend Organization
                        @else
                            <i data-lucide="play-circle" class="w-4 h-4"></i>
                            Activate Organization
                        @endif
                    </button>
                </div>
            </div>

            <!-- Technical Info -->
            <div class="bg-surface rounded-2xl border border-slate-200 p-6">
                <h3 class="text-sm font-bold text-secondary mb-4">Technical Metadata</h3>
                <div class="space-y-4">
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Tenant ID</p>
                        <code class="inline-block text-sm font-mono bg-white px-3 py-1.5 rounded-lg border border-slate-200 text-secondary">
                            {{ $organization->id }}
                        </code>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Database Name</p>
                        <code class="inline-block text-sm font-mono bg-white px-3 py-1.5 rounded-lg border border-slate-200 text-secondary">
                            tenant_{{ $organization->id }}
                        </code>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Content Area -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 rounded-xl bg-surface flex items-center justify-center">
                            <i data-lucide="users" class="w-6 h-6 text-primary"></i>
                        </div>
                        <span class="text-xs font-semibold text-slate-400 uppercase">Total</span>
                    </div>
                    <p class="text-3xl font-bold text-secondary">{{ $userCount }}</p>
                    <p class="text-sm text-slate-500 mt-1">Registered Users</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center">
                            <i data-lucide="shield-check" class="w-6 h-6 text-emerald-600"></i>
                        </div>
                        <span class="text-xs font-semibold text-slate-400 uppercase">Status</span>
                    </div>
                    <p class="text-3xl font-bold text-secondary">Verified</p>
                    <p class="text-sm text-slate-500 mt-1">Account Status</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center">
                            <i data-lucide="clock" class="w-6 h-6 text-amber-600"></i>
                        </div>
                        <span class="text-xs font-semibold text-slate-400 uppercase">Uptime</span>
                    </div>
                    <p class="text-3xl font-bold text-secondary">Active</p>
                    <p class="text-sm text-slate-500 mt-1">Current Status</p>
                </div>
            </div>

            <!-- Sellers Section -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-5 bg-gradient-to-r from-surface to-white border-b border-slate-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-secondary flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center">
                                <i data-lucide="store" class="w-5 h-5 text-primary"></i>
                            </div>
                            Sellers
                        </h3>
                        <span class="px-3 py-1.5 bg-surface text-primary text-xs font-bold rounded-full">
                            {{ $sellers->count() }} Total
                        </span>
                    </div>
                </div>

                <div class="p-6">
                    @if($sellers->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($sellers as $seller)
                        <div class="flex items-center gap-4 p-4 bg-surface rounded-xl border border-slate-200 hover:border-primary hover:shadow-md transition-all duration-200 group">
                            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-primary to-primary-dark flex items-center justify-center text-white font-bold text-lg shadow-lg flex-shrink-0">
                                {{ strtoupper(substr($seller->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-secondary truncate group-hover:text-primary transition-colors">{{ $seller->name }}</p>
                                <p class="text-sm text-slate-500 truncate">{{ $seller->email }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Active
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-12">
                        <div class="w-16 h-16 mx-auto bg-surface rounded-2xl flex items-center justify-center mb-4">
                            <i data-lucide="store" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 font-medium">No sellers found for this organization</p>
                        <p class="text-sm text-slate-400 mt-1">Sellers will appear here once they are added</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Vendors Section -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-5 bg-gradient-to-r from-surface to-white border-b border-slate-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-secondary flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center">
                                <i data-lucide="building-2" class="w-5 h-5 text-primary"></i>
                            </div>
                            Vendors
                        </h3>
                        <span class="px-3 py-1.5 bg-surface text-primary text-xs font-bold rounded-full">
                            {{ $vendors->count() }} Total
                        </span>
                    </div>
                </div>

                <div class="p-6">
                    @if($vendors->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($vendors as $vendor)
                        <div class="flex items-center gap-4 p-4 bg-surface rounded-xl border border-slate-200 hover:border-primary hover:shadow-md transition-all duration-200 group">
                            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-primary to-primary-dark flex items-center justify-center text-white font-bold text-lg shadow-lg flex-shrink-0">
                                {{ strtoupper(substr($vendor->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-secondary truncate group-hover:text-primary transition-colors">{{ $vendor->name }}</p>
                                <p class="text-sm text-slate-500 truncate">{{ $vendor->email }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Active
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-12">
                        <div class="w-16 h-16 mx-auto bg-surface rounded-2xl flex items-center justify-center mb-4">
                            <i data-lucide="building-2" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 font-medium">No vendors found for this organization</p>
                        <p class="text-sm text-slate-400 mt-1">Vendors will appear here once they are added</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Buyers Section -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-5 bg-gradient-to-r from-surface to-white border-b border-slate-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-secondary flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center">
                                <i data-lucide="shopping-cart" class="w-5 h-5 text-primary"></i>
                            </div>
                            Buyers
                        </h3>
                        <span class="px-3 py-1.5 bg-surface text-primary text-xs font-bold rounded-full">
                            {{ $buyers->count() }} Total
                        </span>
                    </div>
                </div>

                <div class="p-6">
                    @if($buyers->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($buyers as $buyer)
                        <div class="flex items-center gap-4 p-4 bg-surface rounded-xl border border-slate-200 hover:border-primary hover:shadow-md transition-all duration-200 group">
                            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-primary to-primary-dark flex items-center justify-center text-white font-bold text-lg shadow-lg flex-shrink-0">
                                {{ strtoupper(substr($buyer->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-secondary truncate group-hover:text-primary transition-colors">{{ $buyer->name }}</p>
                                <p class="text-sm text-slate-500 truncate">{{ $buyer->email }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-700 text-xs font-bold rounded-full border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Active
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-12">
                        <div class="w-16 h-16 mx-auto bg-surface rounded-2xl flex items-center justify-center mb-4">
                            <i data-lucide="shopping-cart" class="w-8 h-8 text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 font-medium">No buyers found for this organization</p>
                        <p class="text-sm text-slate-400 mt-1">Buyers will appear here once they are added</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Package Details Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-5 bg-surface/80 border-b border-slate-200">
                    <h3 class="text-lg font-bold text-secondary flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-surface flex items-center justify-center">
                            <i data-lucide="package" class="w-5 h-5 text-primary"></i>
                        </div>
                        Package Details
                    </h3>
                </div>

                <div class="p-6">
                    <h4 class="text-base font-bold text-secondary mb-4">
                        {{ $organization->package->name ?? 'Default Package' }} Features
                    </h4>

                    <div class="flex flex-wrap gap-2 mb-6">
                        @if(isset($organization->package->features))
                        @foreach(explode(',', $organization->package->features) as $feature)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-surface text-secondary text-sm font-semibold rounded-lg border border-slate-200">
                            <i data-lucide="check" class="w-3.5 h-3.5 text-primary"></i>
                            {{ trim($feature) }}
                        </span>
                        @endforeach
                        @else
                        <span class="text-slate-400 italic">No specific features listed for this tier.</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                        <div class="p-4 bg-surface rounded-xl border border-slate-200">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Organization Limit</p>
                            <p class="text-2xl font-bold text-primary">{{ $organization->package->max_organizations ?? 1 }}</p>
                            <p class="text-sm text-slate-500 mt-1">organizations per user</p>
                        </div>
                        <div class="p-4 bg-surface rounded-xl border border-slate-200">
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Billing Cycle</p>
                            <p class="text-2xl font-bold text-primary">Monthly</p>
                            <p class="text-sm text-slate-500 mt-1">recurring billing</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();

    async function toggleOrganizationStatus(organizationId) {
        const btn = document.getElementById('toggle-status-btn');
        const originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin mx-auto"></i>';
        lucide.createIcons();

        try {
            const response = await fetch(`/admin/organizations/${organizationId}/toggle-status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            const data = await response.json();

            if (data.success) {
                location.reload();
            } else {
                alert(data.error || 'Failed to update status');
                btn.innerHTML = originalHTML;
                lucide.createIcons();
                btn.disabled = false;
            }
        } catch (error) {
            alert('An error occurred. Please try again.');
            btn.innerHTML = originalHTML;
            lucide.createIcons();
            btn.disabled = false;
        }
    }
</script>
@endsection