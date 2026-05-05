@extends('layouts.admin')

@section('title', 'Configure Subscription Package')
@section('page_title')
<div class="flex items-center gap-2">
    <a href="{{ route('admin.packages.index') }}" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-500 hover:bg-primary hover:text-white hover:border-primary transition-all">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
    </a>
    <span class="font-bold text-secondary">Plan Configuration</span>
</div>
@endsection

@section('content')
<div class="max-w-4xl mx-auto pb-12">
    @if($errors->any())
        <div class="mb-6 p-4 bg-red-50 border-2 border-red-200 text-red-700 rounded-xl">
            <ul class="space-y-1">
                @foreach($errors->all() as $error)
                    <li class="text-sm">— {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl p-8 relative">
        <!-- Badge -->
        <div class="absolute top-6 right-6 px-4 py-2 bg-blue-50 text-blue-700 text-xs font-bold rounded-lg border border-blue-200">
            ID: #PKG-{{ $package->id }}
        </div>
        
        <form action="{{ route('admin.packages.update', $package->id) }}" method="POST">
            @csrf
            @method('PUT')
            
            <!-- Core Plan Attributes -->
            <div class="mb-8">
                <h4 class="text-lg font-bold text-secondary mb-6 flex items-center gap-2">
                    <i data-lucide="edit-3" class="w-5 h-5 text-primary"></i>
                    Core Plan Attributes
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Tier Designation</label>
                        <input type="text" name="name" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="e.g. Premium Business Tier" value="{{ old('name', $package->name) }}" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Market Value (AED / month)</label>
                        <input type="number" step="0.01" name="price" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="0.00" value="{{ old('price', $package->price) }}" required>
                    </div>
                </div>
            </div>

            <!-- Account Quotas -->
            <div class="mb-8">
                <h4 class="text-lg font-bold text-secondary mb-6 flex items-center gap-2">
                    <i data-lucide="layers" class="w-5 h-5 text-primary"></i>
                    Account Quotas
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Max Organizations Allowable</label>
                        <input type="number" name="max_organizations" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="5" value="{{ old('max_organizations', $package->max_organizations) }}" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Value-Added Features</label>
                        <input type="text" name="features" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="Feature 1, Feature 2" value="{{ old('features', $package->features) }}">
                    </div>
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex flex-col sm:flex-row gap-4 pt-4">
                <a href="{{ route('admin.packages.index') }}" class="flex-1 flex items-center justify-center gap-2 px-6 py-4 bg-slate-100 text-slate-600 font-bold rounded-xl hover:bg-slate-200 transition-all">
                    Return to List
                </a>
                <button type="submit" class="flex-1 flex items-center justify-center gap-3 px-6 py-4 bg-secondary text-white font-bold rounded-xl hover:bg-primary transition-all shadow-lg">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    Sync Performance Tier
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();
</script>
@endsection