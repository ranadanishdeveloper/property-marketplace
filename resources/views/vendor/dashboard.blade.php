@php
    $displayName = $vendor->company_name ?: $vendor->user->name;
    $profileInitials = \Illuminate\Support\Str::of($displayName)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

@extends('layouts.tenant-dashboard')

@section('title', $tenantId . ' Vendor Dashboard')
@section('role_label', 'Vendor')
@section('tenant_summary', 'Manage your service catalog')
@section('hero_eyebrow', 'Vendor Workspace')
@section('hero_title', 'Welcome, ' . $displayName)
@section('hero_description', 'Manage your services, add new offerings, and track your business performance.')

@section('sidebar_nav')
    @include('vendor.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-lg shadow-blue-600/20 transition-all" href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'add']) }}">
        Add Service
    </a>
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'list']) }}">
        View Services
    </a>
@endsection

@section('hero_side_items')
    <div class="text-sm">
        <span class="text-gray-500">Account</span>
        <p class="font-medium text-gray-900">{{ $vendor->user->name }}</p>
    </div>
    <div class="text-sm">
        <span class="text-gray-500">Organization</span>
        <p class="font-medium text-gray-900">{{ tenant('name') ?? $tenantId }}</p>
    </div>
@endsection

@section('stats')
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-blue-600">{{ $stats['total'] }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Total Services</p>
</article>
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-emerald-600">{{ $stats['active'] }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Active</p>
</article>
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-gray-900">${{ number_format($stats['average_price'], 0) }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Avg Price</p>
</article>
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-gray-900">{{ $stats['categories'] }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Categories</p>
</article>
@endsection

@section('content')
    @if($isFree)
    <div class="bg-gradient-to-r from-blue-50 to-emerald-50 border border-blue-200 rounded-xl p-5 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-gray-900">Upgrade your plan</h3>
                <p class="text-sm text-gray-600 mt-1">Unlock advanced features and more service listings.</p>
            </div>
            <a href="{{ route('vendor.subscription', ['tenant' => $tenantId]) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">
                View Plans
            </a>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h2>
            <div class="space-y-3">
                <a href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'add']) }}" class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 hover:border-blue-300 hover:bg-blue-50/50 transition-all group">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition-colors">
                        <i data-lucide="plus-circle" class="w-5 h-5 text-blue-600"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900">Add New Service</p>
                        <p class="text-xs text-gray-500">Create a new service listing</p>
                    </div>
                </a>
                <a href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'list']) }}" class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 hover:border-emerald-300 hover:bg-emerald-50/50 transition-all group">
                    <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center group-hover:bg-emerald-200 transition-colors">
                        <i data-lucide="list" class="w-5 h-5 text-emerald-600"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900">My Services</p>
                        <p class="text-xs text-gray-500">View and manage your listings</p>
                    </div>
                </a>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Plan Usage</h2>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-600">Service Usage</span>
                        <span class="font-medium text-gray-900">{{ $usage['used'] }} / {{ $usage['total'] == 0 ? '∞' : $usage['total'] }}</span>
                    </div>
                    <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-600 rounded-full transition-all" style="width: {{ $usage['total'] > 0 ? min(100, ($usage['used'] / $usage['total']) * 100) : 0 }}%"></div>
                    </div>
                </div>
                <div class="pt-3 border-t border-gray-100">
                    <p class="text-sm text-gray-500">Current Plan: <span class="font-medium text-gray-900">{{ $activeSubscription->package->name ?? 'Free' }}</span></p>
                    <p class="text-sm text-gray-500 mt-1">Remaining: <span class="font-medium text-emerald-600">{{ $usage['remaining'] == PHP_INT_MAX ? 'Unlimited' : $usage['remaining'] }}</span></p>
                </div>
            </div>
        </div>
    </div>
@endsection