@extends('layouts.org-dashboard')

@section('title', 'Marketplace Packages')
@section('page_title')
    <span class="text-white">Marketplace Packages</span>
@endsection

@section('content')
<div class="space-y-5">
    <!-- Header Section - Compact -->
    <div class="bg-gradient-to-r from-primary to-primary-light rounded-xl p-4 shadow-lg shadow-primary/20">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                    <i data-lucide="package" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-white">Marketplace Packages</h1>
                    <p class="text-white/70 text-xs">Manage subscription packages</p>
                </div>
            </div>
            <a href="{{ route('org.marketplace-packages.create', ['tenant' => $tenant->id]) }}" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-white text-primary text-sm font-semibold rounded-lg hover:bg-slate-50 transition-all">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Create</span>
            </a>
        </div>
    </div>

    <!-- Stats Bar - Compact -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-primary/10 rounded-lg flex items-center justify-center">
                    <i data-lucide="layers" class="w-4 h-4 text-primary"></i>
                </div>
                <div>
                    <div class="text-lg font-bold text-secondary">{{ $packages->count() }}</div>
                    <div class="text-xs text-slate-500">Total</div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                </div>
                <div>
                    <div class="text-lg font-bold text-secondary">{{ $packages->where('is_active', true)->count() }}</div>
                    <div class="text-xs text-slate-500">Active</div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="gift" class="w-4 h-4 text-amber-600"></i>
                </div>
                <div>
                    <div class="text-lg font-bold text-secondary">{{ $packages->where('is_free', true)->count() }}</div>
                    <div class="text-xs text-slate-500">Free</div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-violet-100 rounded-lg flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4 text-violet-600"></i>
                </div>
                <div>
                    <div class="text-lg font-bold text-secondary">{{ $packages->pluck('role')->unique()->count() }}</div>
                    <div class="text-xs text-slate-500">Roles</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerts -->
    @if(session('success'))
    <div class="flex items-center gap-2 p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-700 text-sm font-medium">
        <i data-lucide="check-circle" class="w-4 h-4"></i>
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="flex items-center gap-2 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm font-medium">
        <i data-lucide="alert-circle" class="w-4 h-4"></i>
        {{ session('error') }}
    </div>
    @endif

    @if($packages->isEmpty())
    <!-- Empty State - Compact -->
    <div class="bg-white rounded-xl border-2 border-dashed border-slate-300 p-8 text-center">
        <div class="w-16 h-16 mx-auto bg-primary/10 rounded-full flex items-center justify-center mb-4">
            <i data-lucide="package-open" class="w-8 h-8 text-primary"></i>
        </div>
        <h3 class="text-base font-bold text-secondary mb-1">No packages yet</h3>
        <p class="text-slate-500 text-sm mb-4">Create your first marketplace package</p>
        <a href="{{ route('org.marketplace-packages.create', ['tenant' => $tenant->id]) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-dark transition-colors">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Create Package
        </a>
    </div>
    @else
    <!-- Filter Tabs - Compact -->
    <div class="flex items-center gap-1.5 overflow-x-auto" id="filterTabs">
        <button onclick="filterPackages('all')" class="filter-btn active px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md transition-all" data-filter="all">All</button>
        <button onclick="filterPackages('active')" class="filter-btn px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-medium rounded-md hover:bg-slate-200 transition-colors" data-filter="active">Active</button>
        <button onclick="filterPackages('inactive')" class="filter-btn px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-medium rounded-md hover:bg-slate-200 transition-colors" data-filter="inactive">Inactive</button>
        <button onclick="filterPackages('free')" class="filter-btn px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-medium rounded-md hover:bg-slate-200 transition-colors" data-filter="free">Free</button>
        <button onclick="filterPackages('premium')" class="filter-btn px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-medium rounded-md hover:bg-slate-200 transition-colors" data-filter="premium">Premium</button>
    </div>

    <!-- Packages Grid - Compact -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4" id="packagesGrid">
        @foreach($packages as $package)
        <div class="package-card bg-white rounded-xl border border-slate-200 overflow-hidden hover:shadow-lg hover:shadow-primary/10 transition-all group flex flex-col" data-active="{{ $package->is_active ? 'true' : 'false' }}" data-free="{{ $package->is_free ? 'true' : 'false' }}">
            <!-- Card Header -->
            <div class="relative p-4 pb-3">
                <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-primary to-primary-light"></div>
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-secondary/10 text-secondary">
                            {{ ucfirst($package->role) }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $package->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $package->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        @if($package->is_free)
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-400 text-white text-[10px]">
                            <i data-lucide="gift" class="w-2.5 h-2.5 inline mr-0.5"></i>Free
                        </span>
                        @endif
                    </div>
                </div>
                <h3 class="text-base font-bold text-secondary group-hover:text-primary transition-colors">{{ $package->name }}</h3>
                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $package->description ?: 'Monthly subscription package.' }}</p>
            </div>

            <!-- Price Section -->
            <div class="px-4 py-3 bg-slate-50 border-y border-slate-100">
                <div class="flex items-baseline gap-1">
                    <span class="text-2xl font-extrabold text-secondary">{{ number_format($package->price, 2) }}</span>
                    <span class="text-sm font-semibold text-primary">AED</span>
                    <span class="text-xs text-slate-400">/ {{ $package->interval ?? 'month' }}</span>
                </div>
            </div>

            <!-- Limits Grid -->
            <div class="px-4 py-3 border-b border-slate-100">
                <div class="grid grid-cols-2 gap-2">
                    @if($package->role === 'seller')
                        <div class="bg-primary/5 rounded-lg p-2 text-center col-span-2">
                            <div class="text-lg font-bold text-primary">{{ $package->max_properties === 0 ? '∞' : $package->max_properties }}</div>
                            <div class="text-[10px] text-slate-500 uppercase">Properties</div>
                        </div>
                    @elseif($package->role === 'vendor')
                        <div class="bg-primary/5 rounded-lg p-2 text-center col-span-2">
                            <div class="text-lg font-bold text-primary">{{ $package->max_services === 0 ? '∞' : $package->max_services }}</div>
                            <div class="text-[10px] text-slate-500 uppercase">Services</div>
                        </div>
                    @elseif($package->role === 'buyer')
                        <div class="bg-primary/5 rounded-lg p-2 text-center">
                            <div class="text-lg font-bold text-primary">{{ $package->max_property_purchases === 0 ? '∞' : $package->max_property_purchases }}</div>
                            <div class="text-[10px] text-slate-500 uppercase">Property Purchases</div>
                        </div>
                        <div class="bg-primary/5 rounded-lg p-2 text-center">
                            <div class="text-lg font-bold text-primary">{{ $package->max_service_purchases === 0 ? '∞' : $package->max_service_purchases }}</div>
                            <div class="text-[10px] text-slate-500 uppercase">Service Purchases</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Features List -->
            <div class="px-4 py-3 flex-1">
                <h4 class="text-[10px] font-semibold text-slate-400 uppercase mb-2">Features</h4>
                <div class="space-y-1.5">
                    @forelse($package->features ?? [] as $index => $feature)
                    @if($index < 3)
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 bg-primary/10 rounded-full flex items-center justify-center">
                            <i data-lucide="check" class="w-2 h-2 text-primary"></i>
                        </div>
                        <span class="text-xs text-slate-600">{{ $feature }}</span>
                    </div>
                    @endif
                    @empty
                    <div class="text-xs text-slate-400 italic">No features listed</div>
                    @endforelse
                </div>
            </div>

            <!-- Actions Footer -->
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                <div class="flex items-center gap-2">
                    <a href="{{ route('org.marketplace-packages.edit', ['tenant' => $tenant->id, 'id' => $package->id]) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-primary text-white rounded-lg text-xs font-semibold hover:bg-primary-dark transition-colors">
                        <i data-lucide="settings-2" class="w-3.5 h-3.5"></i>
                        Configure
                    </a>
                    <form action="{{ route('org.marketplace-packages.toggle-status', ['tenant' => $tenant->id, 'id' => $package->id]) }}" method="POST" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border {{ $package->is_active ? 'border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-600 hover:bg-emerald-100' }} transition-all" title="{{ $package->is_active ? 'Deactivate' : 'Activate' }}">
                            <i data-lucide="{{ $package->is_active ? 'pause-circle' : 'play-circle' }}" class="w-4 h-4"></i>
                        </button>
                    </form>
                    <form action="{{ route('org.marketplace-packages.delete', ['tenant' => $tenant->id, 'id' => $package->id]) }}" method="POST" class="inline" onsubmit="return confirm('Delete this package?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:border-red-200 hover:bg-red-50 hover:text-red-500 transition-all" title="Delete">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Pagination Info -->
    <div class="flex items-center justify-between text-xs text-slate-500">
        <span>Showing {{ $packages->count() }} package{{ $packages->count() !== 1 ? 's' : '' }}</span>
    </div>
    @endif
</div>

<script>
    lucide.createIcons();

    function filterPackages(filter) {
        const cards = document.querySelectorAll('.package-card');
        const buttons = document.querySelectorAll('.filter-btn');
        
        buttons.forEach(btn => {
            if (btn.dataset.filter === filter) {
                btn.classList.remove('bg-slate-100', 'text-slate-600');
                btn.classList.add('bg-primary', 'text-white', 'font-semibold');
            } else {
                btn.classList.remove('bg-primary', 'text-white', 'font-semibold');
                btn.classList.add('bg-slate-100', 'text-slate-600', 'font-medium');
            }
        });

        cards.forEach(card => {
            const isActive = card.dataset.active === 'true';
            const isFree = card.dataset.free === 'true';
            let show = false;

            switch(filter) {
                case 'all': show = true; break;
                case 'active': show = isActive; break;
                case 'inactive': show = !isActive; break;
                case 'free': show = isFree; break;
                case 'premium': show = !isFree; break;
            }

            if (show) {
                card.style.display = 'flex';
                card.style.animation = 'fadeIn 0.2s ease-out';
            } else {
                card.style.display = 'none';
            }
        });

        const noResults = document.getElementById('noResults');
        const visibleCards = document.querySelectorAll('.package-card[style="display: flex;"]');
        const allCards = document.querySelectorAll('.package-card');
        
        if (visibleCards.length === 0 && allCards.length > 0) {
            if (!noResults) {
                const grid = document.getElementById('packagesGrid');
                const msg = document.createElement('div');
                msg.id = 'noResults';
                msg.className = 'col-span-full text-center py-8';
                msg.innerHTML = `
                    <div class="w-12 h-12 mx-auto bg-slate-100 rounded-full flex items-center justify-center mb-3">
                        <i data-lucide="search" class="w-6 h-6 text-slate-400"></i>
                    </div>
                    <h3 class="text-sm font-bold text-secondary mb-1">No packages found</h3>
                    <p class="text-xs text-slate-500">No packages match the selected filter</p>
                `;
                grid.appendChild(msg);
                lucide.createIcons();
            }
        } else if (noResults) {
            noResults.remove();
        }
    }
</script>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endsection