@extends('layouts.admin')

@section('title', 'Create Subscription Package')
@section('page_title')
<div class="flex items-center gap-2">
    <a href="{{ route('admin.packages.index') }}" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-500 hover:bg-primary hover:text-white hover:border-primary transition-all">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
    </a>
    <span class="font-bold text-secondary">New Service Tier</span>
</div>
@endsection

@section('content')
<div class="max-w-4xl mx-auto pb-12">
    @if($errors->any())
        <div class="mb-6 p-4 bg-red-50 border-2 border-red-200 text-red-700 rounded-xl">
            <div class="flex items-center gap-2 font-bold mb-3">
                <i data-lucide="alert-octagon" class="w-5 h-5"></i>
                Configuration Errors
            </div>
            <ul class="space-y-1">
                @foreach($errors->all() as $error)
                    <li class="text-sm">— {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl p-8">
        <form action="{{ route('admin.packages.store') }}" method="POST">
            @csrf
            
            <!-- General Description -->
            <div class="mb-8">
                <h4 class="text-lg font-bold text-secondary mb-6 flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5 text-primary"></i>
                    General Description
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Tier Name</label>
                        <input type="text" name="name" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="e.g. Enterprise Pro Max" value="{{ old('name') }}" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Monthly Rate (AED)</label>
                        <input type="number" step="0.01" name="price" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="0.00" value="{{ old('price') }}" required>
                    </div>
                </div>
            </div>

            <!-- Account Limits -->
            <div class="mb-8">
                <h4 class="text-lg font-bold text-secondary mb-6 flex items-center gap-2">
                    <i data-lucide="layers" class="w-5 h-5 text-primary"></i>
                    Account Limits
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Max Organizations</label>
                        <input type="number" name="max_organizations" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="5" value="{{ old('max_organizations', 1) }}" required>
                        <span class="flex items-center gap-2 text-xs text-slate-400 mt-2">
                            <i data-lucide="help-circle" class="w-4 h-4"></i>
                            Number of organizations a user can own
                        </span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Strategic Features</label>
                        <input type="text" name="features" class="w-full px-4 py-3 bg-surface border-2 border-slate-200 rounded-xl font-semibold text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all" placeholder="Analytics, SEO, Custom Domain" value="{{ old('features') }}">
                        <span class="flex items-center gap-2 text-xs text-slate-400 mt-2">
                            <i data-lucide="info" class="w-4 h-4"></i>
                            Separate with commas
                        </span>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-4">
                <button type="submit" class="w-full flex items-center justify-center gap-3 px-6 py-4 bg-primary text-white font-bold text-lg rounded-xl hover:bg-primary-dark transition-all shadow-xl shadow-primary/20 hover:shadow-2xl hover:shadow-primary/30 hover:-translate-y-1">
                    <i data-lucide="rocket" class="w-5 h-5"></i>
                    Initialize Subscription Tier
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();
</script>
@endsection