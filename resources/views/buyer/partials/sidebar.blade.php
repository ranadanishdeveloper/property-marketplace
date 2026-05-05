<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('buyer.dashboard') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('buyer.dashboard', ['tenant' => $tenantId]) }}">
    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
    <span>Dashboard</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('buyer.properties') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('buyer.properties', ['tenant' => $tenantId]) }}">
    <i data-lucide="building" class="w-4 h-4"></i>
    <span>Properties</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('buyer.services') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('buyer.services', ['tenant' => $tenantId]) }}">
    <i data-lucide="briefcase" class="w-4 h-4"></i>
    <span>Services</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('buyer.orders') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('buyer.orders', ['tenant' => $tenantId]) }}">
    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
    <span>Orders</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('buyer.subscription') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('buyer.subscription', ['tenant' => $tenantId]) }}">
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
    $showVendorSwitch = $currentUser && $currentUser->hasMultipleRoles() && $currentUser->vendorProfile;
@endphp

@if($showSellerSwitch || $showVendorSwitch)
    <div class="border-t border-slate-700/50 pt-3 mt-3">
        <span class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Switch Role</span>
        <div class="mt-2 space-y-1">
            @if($showSellerSwitch)
                <button class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium w-full text-gray-300 hover:bg-slate-800 hover:text-white transition-all" onclick="switchToRole('seller', '{{ $tenantId }}')">
                    <i data-lucide="repeat" class="w-4 h-4"></i>
                    <span>Switch to Seller</span>
                </button>
            @endif
            @if($showVendorSwitch)
                <button class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium w-full text-gray-300 hover:bg-slate-800 hover:text-white transition-all" onclick="switchToRole('vendor', '{{ $tenantId }}')">
                    <i data-lucide="repeat" class="w-4 h-4"></i>
                    <span>Switch to Vendor</span>
                </button>
            @endif
        </div>
    </div>
@endif