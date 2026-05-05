<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('vendor.dashboard') && !request()->has('screen') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('vendor.dashboard', ['tenant' => $tenantId]) }}">
    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
    <span>Dashboard</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->query('screen') === 'add' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'add']) }}">
    <i data-lucide="plus-circle" class="w-4 h-4"></i>
    <span>Add Service</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->query('screen') === 'list' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'list']) }}">
    <i data-lucide="briefcase" class="w-4 h-4"></i>
    <span>My Services</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('vendor.subscription') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('vendor.subscription', ['tenant' => $tenantId]) }}">
    <i data-lucide="credit-card" class="w-4 h-4"></i>
    <span>Plans</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all text-gray-300 hover:bg-slate-800 hover:text-white" href="{{ url('/' . $tenantId) }}">
    <i data-lucide="home" class="w-4 h-4"></i>
    <span>Organization</span>
</a>

@php
    $currentUser = auth()->user();
    $showSellerSwitch = $currentUser && $currentUser->hasMultipleRoles() && $currentUser->sellerProfile;
    $showBuyerSwitch = $currentUser && $currentUser->hasMultipleRoles() && $currentUser->buyerProfile;
@endphp

@if($showSellerSwitch || $showBuyerSwitch)
    <div class="border-t border-slate-700/50 pt-3 mt-3">
        <span class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Switch Role</span>
        <div class="mt-2 space-y-1">
            @if($showSellerSwitch)
                <button class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium w-full text-gray-300 hover:bg-slate-800 hover:text-white transition-all" onclick="switchToRole('seller', '{{ $tenantId }}')">
                    <i data-lucide="repeat" class="w-4 h-4"></i>
                    <span>Switch to Seller</span>
                </button>
            @endif
            @if($showBuyerSwitch)
                <button class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium w-full text-gray-300 hover:bg-slate-800 hover:text-white transition-all" onclick="switchToRole('buyer', '{{ $tenantId }}')">
                    <i data-lucide="repeat" class="w-4 h-4"></i>
                    <span>Switch to Buyer</span>
                </button>
            @endif
        </div>
    </div>
@endif