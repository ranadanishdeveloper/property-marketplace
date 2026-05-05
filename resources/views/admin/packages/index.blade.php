@extends('layouts.admin')

@section('title', 'Subscription Packages')
@section('page_title', 'Subscription Packages')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <p class="text-slate-500 font-medium">Manage the tiers and resource limits for your organization partners.</p>
        <a href="{{ route('admin.packages.create') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all shadow-lg shadow-primary/20">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Create New Plan
        </a>
    </div>

    <!-- Success Alert -->
    @if(session('success'))
    <div class="flex items-center gap-3 px-5 py-4 bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold rounded-xl">
        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
        {{ session('success') }}
    </div>
    @endif

    <!-- Packages Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($packages as $index => $pkg)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden group">
            <!-- Header -->
            <div class="px-6 pt-6">
                <span class="inline-block px-3 py-1 rounded-lg text-xs font-bold {{ $pkg->price > 0 ? 'bg-primary/10 text-primary' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ $pkg->price > 0 ? 'Standard' : 'Complimentary' }}
                </span>
            </div>

            <!-- Content -->
            <div class="p-6">
                <h3 class="text-xl font-extrabold text-secondary mb-4">{{ $pkg->name }}</h3>

                <!-- Price -->
                <div class="flex items-baseline gap-2 mb-6">
                    <span class="text-4xl font-black text-primary">{{ number_format($pkg->price, 0) }}</span>
                    <span class="text-slate-500 font-semibold">AED</span>
                    <span class="text-slate-400 text-sm">/ month</span>
                </div>

                <!-- Max Organizations -->
                <div class="flex items-center justify-between py-3 border-b border-slate-100">
                    <span class="text-sm font-medium text-slate-600">Max Organizations</span>
                    <span class="text-lg font-bold text-secondary">{{ $pkg->max_organizations }}</span>
                </div>

                <!-- Features -->
                <div class="py-4 space-y-3">
                    @if($pkg->features)
                        @foreach(explode(',', $pkg->features) as $feat)
                        <div class="flex items-center gap-3">
                            <div class="w-5 h-5 rounded-full bg-emerald-100 flex items-center justify-center">
                                <i data-lucide="check" class="w-3 h-3 text-emerald-600"></i>
                            </div>
                            <span class="text-sm font-medium text-slate-600">{{ trim($feat) }}</span>
                        </div>
                        @endforeach
                    @else
                        <div class="flex items-center gap-3">
                            <div class="w-5 h-5 rounded-full bg-surface flex items-center justify-center">
                                <i data-lucide="check" class="w-3 h-3 text-slate-400"></i>
                            </div>
                            <span class="text-sm font-medium text-slate-500">Standard platform benefits</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="px-6 pb-6 pt-0 flex gap-3">
                <a href="{{ route('admin.packages.edit', $pkg->id) }}" class="flex-1 flex items-center justify-center gap-2 px-4 py-3 bg-secondary text-white font-bold rounded-xl hover:bg-primary transition-all">
                    <i data-lucide="settings" class="w-4 h-4"></i>
                    Configure
                </a>
                <form action="{{ route('admin.packages.delete', $pkg->id) }}" method="POST" onsubmit="return confirm('Delete this subscription plan?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-12 h-12 flex items-center justify-center border border-red-200 text-red-500 rounded-xl hover:bg-red-500 hover:text-white transition-all">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
</div>

<script>
    lucide.createIcons();
</script>
@endsection