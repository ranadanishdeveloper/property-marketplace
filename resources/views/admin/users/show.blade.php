@extends('layouts.admin')

@section('title', $user->name)
@section('page_title')
<div class="flex items-center gap-2">
    <a href="{{ route('admin.users.index') }}" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-500 hover:bg-primary hover:text-white hover:border-primary transition-all">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
    </a>
    <span class="font-bold text-secondary">{{ $user->name }}</span>
</div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Profile Sidebar -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Profile Header -->
            <div class="bg-gradient-to-br from-primary to-secondary p-6 text-center">
                <div class="w-24 h-24 mx-auto bg-white rounded-2xl flex items-center justify-center text-primary text-4xl font-extrabold shadow-lg mb-4">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <h2 class="text-xl font-bold text-white">{{ $user->name }}</h2>
                <p class="text-white/80 text-sm mt-1">{{ $user->email }}</p>
                <div class="mt-4">
                    @if($user->is_super_admin)
                        <span class="px-4 py-1.5 bg-red-500/20 text-red-100 text-xs font-bold rounded-full border border-red-400/30">
                            Master Administrator
                        </span>
                    @else
                        <span class="px-4 py-1.5 bg-emerald-500/20 text-emerald-100 text-xs font-bold rounded-full border border-emerald-400/30">
                            Verified Platform User
                        </span>
                    @endif
                </div>
            </div>

            <!-- Profile Details -->
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-slate-600">
                    <i data-lucide="calendar" class="w-5 h-5 text-primary"></i>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase">Member Since</p>
                        <p class="font-semibold">{{ $user->created_at->format('F d, Y') }}</p>
                    </div>
                </div>

                @if($user->ownedTenants->count() > 0)
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase mb-2">Owned Organizations</p>
                    <div class="space-y-2">
                        @foreach($user->ownedTenants as $owned)
                            <a href="{{ route('admin.organizations.show', $owned->id) }}" 
                                class="flex items-center gap-2 p-2 rounded-lg bg-surface hover:bg-primary/10 hover:text-primary transition-colors text-sm font-medium">
                                <i data-lucide="building" class="w-4 h-4"></i>
                                {{ $owned->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Status Display -->
                <div class="flex items-center gap-3 px-4 py-3 rounded-xl {{ $user->status === 'active' ? 'bg-emerald-50 border border-emerald-200' : 'bg-red-50 border border-red-200' }}">
                    <div class="w-3 h-3 rounded-full {{ $user->status === 'active' ? 'bg-emerald-500 animate-pulse' : 'bg-red-500' }}"></div>
                    <span class="font-bold text-sm {{ $user->status === 'active' ? 'text-emerald-700' : 'text-red-700' }}">
                        {{ $user->status === 'active' ? 'Active Account' : 'Inactive Account' }}
                    </span>
                </div>
            </div>

            <!-- Actions -->
            <div class="p-6 pt-0">
                @if(!$user->is_super_admin)
                <button id="toggle-status-btn" 
                    onclick="toggleUserStatus({{ $user->id }})"
                    class="w-full flex items-center justify-center gap-2 px-4 py-3 font-bold rounded-xl transition-colors
                    {{ $user->status === 'active' 
                        ? 'border border-red-200 text-red-600 hover:bg-red-50' 
                        : 'border border-emerald-200 text-emerald-600 hover:bg-emerald-50' }}">
                    @if($user->status === 'active')
                        <i data-lucide="ban" class="w-4 h-4"></i>
                        Deactivate Account
                    @else
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        Activate Account
                    @endif
                </button>
                @else
                <div class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-slate-100 text-slate-400 font-bold rounded-xl text-sm">
                    <i data-lucide="shield" class="w-4 h-4"></i>
                    Super Admin - Cannot be deactivated
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Activity and Tenant Data -->
    <div class="lg:col-span-3 space-y-6">
        @if(count($combinedData) > 0)
            @foreach($combinedData as $tenantId => $info)
                <!-- Workspace Section -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 bg-surface border-b border-slate-200 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center">
                            <i data-lucide="layers" class="w-5 h-5 text-primary"></i>
                        </div>
                        <h3 class="text-lg font-bold text-secondary">Workspace: {{ $info['tenant_name'] }}</h3>
                    </div>

                    <!-- Roles -->
                    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap gap-2">
                        @foreach($info['data']['roles'] as $role)
                            <span class="px-3 py-1.5 rounded-full text-xs font-bold
                                {{ $role === 'seller' ? 'bg-indigo-100 text-indigo-700' : 
                                   ($role === 'vendor' ? 'bg-violet-100 text-violet-700' : 
                                   ($role === 'buyer' ? 'bg-cyan-100 text-cyan-700' : 
                                   'bg-slate-100 text-slate-600')) }}">
                                {{ ucfirst($role) }}
                            </span>
                        @endforeach
                    </div>

                    <!-- Data Grid -->
                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Properties (Seller Role) -->
                        <div class="bg-surface rounded-xl border border-slate-200 overflow-hidden">
                            <div class="px-4 py-3 bg-white border-b border-slate-100 flex items-center gap-2">
                                <i data-lucide="home" class="w-4 h-4 text-primary"></i>
                                <h4 class="font-bold text-secondary">Properties</h4>
                                <span class="ml-auto px-2 py-0.5 bg-surface text-xs font-bold text-slate-600 rounded-full">
                                    {{ count($info['data']['properties']) }}
                                </span>
                            </div>
                            <div class="p-4 space-y-3 max-h-64 overflow-y-auto">
                                @forelse($info['data']['properties'] as $prop)
                                    <div class="flex items-center justify-between p-2 bg-white rounded-lg border border-slate-100">
                                        <span class="font-medium text-secondary text-sm truncate">{{ $prop->title }}</span>
                                        <span class="text-xs font-bold text-primary">{{ number_format($prop->price) }} SR</span>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-400 text-center py-4">No properties listed.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Services (Vendor Role) -->
                        <div class="bg-surface rounded-xl border border-slate-200 overflow-hidden">
                            <div class="px-4 py-3 bg-white border-b border-slate-100 flex items-center gap-2">
                                <i data-lucide="tool" class="w-4 h-4 text-violet-600"></i>
                                <h4 class="font-bold text-secondary">Services</h4>
                                <span class="ml-auto px-2 py-0.5 bg-surface text-xs font-bold text-slate-600 rounded-full">
                                    {{ count($info['data']['services']) }}
                                </span>
                            </div>
                            <div class="p-4 space-y-3 max-h-64 overflow-y-auto">
                                @forelse($info['data']['services'] as $service)
                                    <div class="flex items-center justify-between p-2 bg-white rounded-lg border border-slate-100">
                                        <span class="font-medium text-secondary text-sm truncate">{{ $service->name }}</span>
                                        <span class="text-xs font-bold text-violet-600">{{ number_format($service->price) }} SR</span>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-400 text-center py-4">No services offered.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Purchases/Orders (Buyer Role) -->
                        <div class="bg-surface rounded-xl border border-slate-200 overflow-hidden">
                            <div class="px-4 py-3 bg-white border-b border-slate-100 flex items-center gap-2">
                                <i data-lucide="shopping-cart" class="w-4 h-4 text-cyan-600"></i>
                                <h4 class="font-bold text-secondary">Recent Purchases</h4>
                                <span class="ml-auto px-2 py-0.5 bg-surface text-xs font-bold text-slate-600 rounded-full">
                                    {{ count($info['data']['orders']) }}
                                </span>
                            </div>
                            <div class="p-4 space-y-3 max-h-64 overflow-y-auto">
                                @forelse($info['data']['orders'] as $order)
                                    <div class="p-2 bg-white rounded-lg border border-slate-100">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="font-bold text-secondary text-sm">Order #{{ $order->order_number }}</span>
                                            <span class="text-xs font-bold text-cyan-600">{{ number_format($order->total_amount) }} SR</span>
                                        </div>
                                        <span class="text-xs text-slate-400">{{ $order->created_at->format('M d, Y') }}</span>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-400 text-center py-4">No purchase history.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <!-- Empty State -->
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
                <div class="w-16 h-16 mx-auto bg-surface rounded-2xl flex items-center justify-center mb-4">
                    <i data-lucide="activity" class="w-8 h-8 text-slate-400"></i>
                </div>
                <h3 class="text-lg font-bold text-secondary mb-2">No Marketplace Activity Detected</h3>
                <p class="text-sm text-slate-500 max-w-md mx-auto">This user has not interacted with any marketplace workspaces yet. They may be a pure administrator or a newly registered account.</p>
            </div>
        @endif
    </div>
</div>

<script>
    lucide.createIcons();

    async function toggleUserStatus(userId) {
        const btn = document.getElementById('toggle-status-btn');
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Processing...';
        lucide.createIcons();

        try {
            const response = await fetch(`/admin/users/${userId}/toggle-status`, {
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
                location.reload();
            }
        } catch (error) {
            alert('An error occurred. Please try again.');
            location.reload();
        }
    }
</script>
@endsection