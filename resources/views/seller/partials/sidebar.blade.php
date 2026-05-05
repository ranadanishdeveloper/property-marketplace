<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('seller.dashboard') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('seller.dashboard', ['tenant' => $tenantId]) }}">
    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
    <span>Dashboard</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('seller.add-property') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('seller.add-property', ['tenant' => $tenantId]) }}">
    <i data-lucide="plus-circle" class="w-4 h-4"></i>
    <span>Add Property</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('seller.my-listings') || request()->routeIs('seller.edit-property') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('seller.my-listings', ['tenant' => $tenantId]) }}">
    <i data-lucide="list" class="w-4 h-4"></i>
    <span>My Listings</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('seller.subscription') ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-slate-800 hover:text-white' }}" href="{{ route('seller.subscription', ['tenant' => $tenantId]) }}">
    <i data-lucide="credit-card" class="w-4 h-4"></i>
    <span>Plans</span>
</a>
<a class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all text-gray-300 hover:bg-slate-800 hover:text-white" href="{{ url('/' . $tenantId) }}">
    <i data-lucide="home" class="w-4 h-4"></i>
    <span>Organization</span>
</a>

@php
    $currentUser = auth()->user();
    $showVendorSwitch = $currentUser && $currentUser->hasMultipleRoles() && $currentUser->vendorProfile;
    $showBuyerSwitch = $currentUser && $currentUser->hasMultipleRoles() && $currentUser->buyerProfile;
@endphp

@if($showVendorSwitch || $showBuyerSwitch)
    <div class="border-t border-slate-700/50 pt-3 mt-3">
        <span class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Switch Role</span>
        <div class="mt-2 space-y-1">
            @if($showVendorSwitch)
                <button class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium w-full text-gray-300 hover:bg-slate-800 hover:text-white transition-all" onclick="switchToRole('vendor', '{{ $tenantId }}')">
                    <i data-lucide="repeat" class="w-4 h-4"></i>
                    <span>Switch to Vendor</span>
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