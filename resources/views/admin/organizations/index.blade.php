@extends('layouts.admin')

@section('title', 'Organizations')
@section('page_title', 'All Organizations')

@section('content')
<div class="space-y-6">
    <!-- Bento Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-surface rounded-2xl border border-slate-200 p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-14 h-14 rounded-xl bg-primary/10 flex items-center justify-center">
                <i data-lucide="building-2" class="w-7 h-7 text-primary"></i>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-slate-500">Total Organizations</h4>
                <div class="text-3xl font-extrabold text-secondary">{{ $organizations->total() }}</div>
            </div>
        </div>
        <div class="bg-surface rounded-2xl border border-slate-200 p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-14 h-14 rounded-xl bg-emerald-100 flex items-center justify-center">
                <i data-lucide="check-circle-2" class="w-7 h-7 text-emerald-600"></i>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-slate-500">Active Tenants</h4>
                <div class="text-3xl font-extrabold text-secondary">{{ $organizations->where('status', 'active')->count() }}</div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-white/80 backdrop-blur-xl rounded-2xl border border-slate-200 p-4 sticky top-24 z-40 shadow-lg">
        <form action="{{ route('admin.organizations.index') }}" method="GET" class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1 relative">
                <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                <input type="text" name="search" placeholder="Search across organizations, IDs, or owners..." 
                    value="{{ request('search') }}"
                    class="w-full pl-12 pr-4 py-3 bg-surface border border-slate-200 rounded-xl text-secondary font-medium placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all">
            </div>
            <div class="flex gap-3">
                <select name="status" class="px-4 py-3 bg-surface border border-slate-200 rounded-xl font-semibold text-secondary cursor-pointer focus:outline-none focus:border-primary" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
                <button type="submit" class="px-5 py-3 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-colors">
                    Filter
                </button>
                <a href="{{ route('admin.organizations.index') }}" class="px-5 py-3 bg-surface text-secondary font-bold rounded-xl border border-slate-200 hover:bg-slate-100 transition-colors">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-surface">
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Organization Entity</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Account Holder</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Subscription</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Platform Status</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-slate-500 uppercase tracking-wider w-20">Management</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($organizations as $org)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-primary to-primary-dark flex items-center justify-center text-white font-bold text-lg shadow-lg">
                                    {{ substr($org->name, 0, 1) }}
                                </div>
                                <div>
                                    <h5 class="font-bold text-secondary">{{ $org->name }}</h5>
                                    <span class="text-xs text-slate-500">ID: #{{ $org->id }} • Joined {{ $org->created_at->format('M Y') }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-semibold text-secondary">{{ $org->owner->name ?? 'N/A' }}</p>
                            <p class="text-sm text-slate-500">{{ $org->owner->email ?? 'no-email' }}</p>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-bold text-secondary">{{ strtoupper($org->package->name ?? 'BASIC') }}</p>
                            <p class="text-sm text-slate-500">Ends: {{ $org->subscription_ends_at ? \Carbon\Carbon::parse($org->subscription_ends_at)->format('M d, Y') : 'Lifetime' }}</p>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold
                                {{ $org->status === 'Active' ? 'bg-emerald-50 text-emerald-700' : 
                                   ($org->status === 'Suspended' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600') }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                {{ strtoupper($org->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ route('admin.organizations.show', $org->id) }}" 
                                class="w-10 h-10 flex items-center justify-center rounded-xl bg-surface text-slate-500 hover:bg-primary hover:text-white transition-all border border-slate-200 hover:border-primary">
                                <i data-lucide="chevron-right" class="w-5 h-5"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 rounded-2xl bg-surface flex items-center justify-center mb-4">
                                    <i data-lucide="database-zap" class="w-8 h-8 text-slate-400"></i>
                                </div>
                                <h3 class="text-lg font-bold text-secondary mb-2">No Data Synchronized</h3>
                                <p class="text-sm text-slate-500 max-w-md">We couldn't find any organizations matching your current synchronization filters.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($organizations->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-surface flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="text-sm font-medium text-slate-500">
                Showing {{ $organizations->firstItem() }} to {{ $organizations->lastItem() }} of {{ $organizations->total() }} records
            </div>
            <div>
                {{ $organizations->links() }}
            </div>
        </div>
        @endif
    </div>
</div>

<script>
    lucide.createIcons();
</script>
@endsection