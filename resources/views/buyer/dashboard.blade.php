@php use Illuminate\Support\Str; @endphp
@php
    $displayName = $user->name;
    $profileInitials = \Illuminate\Support\Str::of($displayName)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

@extends('layouts.tenant-dashboard')

@section('title', $tenantId . ' Buyer Dashboard')
@section('role_label', 'Buyer')
@section('tenant_summary', 'Browse properties and services')
@section('hero_eyebrow', 'Buyer Workspace')
@section('hero_title', 'Welcome back, ' . $displayName)
@section('hero_description', 'Browse properties and services, manage your orders, and track your purchases.')

@section('sidebar_nav')
    @include('buyer.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-lg shadow-blue-600/20 transition-all" href="{{ route('buyer.properties', ['tenant' => $tenantId]) }}">
        Browse Properties
    </a>
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('buyer.services', ['tenant' => $tenantId]) }}">
        Browse Services
    </a>
@endsection

@section('hero_side_items')
    <div class="text-sm">
        <span class="text-gray-500">Account</span>
        <p class="font-medium text-gray-900">{{ $user->name }}</p>
    </div>
    <div class="text-sm">
        <span class="text-gray-500">Total Spent</span>
        <p class="font-medium text-gray-900">${{ number_format($stats['spent'], 2) }}</p>
    </div>
@endsection

@section('stats')
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-blue-600">{{ $stats['properties'] }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Properties</p>
</article>
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-emerald-600">{{ $stats['services'] }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Services</p>
</article>
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-gray-900">{{ $stats['orders'] }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Orders</p>
</article>
<article class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <p class="text-3xl font-bold text-gray-900">${{ number_format($stats['spent'], 0) }}</p>
    <p class="text-sm text-gray-500 font-medium mt-1">Total Spent</p>
</article>
@endsection

@section('content')
    @if($isFree)
    <div class="bg-gradient-to-r from-blue-50 to-emerald-50 border border-blue-200 rounded-xl p-5 mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-gray-900">Become a Premium Buyer</h3>
                <p class="text-sm text-gray-600 mt-1">Unlock priority support and exclusive listings.</p>
            </div>
            <a href="{{ route('buyer.subscription', ['tenant' => $tenantId]) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">
                View Plans
            </a>
        </div>
    </div>
    @endif

    <!-- Recent Orders -->
    @if(!$orders->isEmpty())
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-8">
        <div class="p-5 border-b border-gray-100">
            <h2 class="text-lg font-bold text-gray-900">Recent Orders</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-5 py-4">Order #</th>
                        <th class="px-5 py-4">Items</th>
                        <th class="px-5 py-4">Total</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Payment</th>
                        <th class="px-5 py-4">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($orders as $order)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-4 font-medium text-gray-900">{{ $order->order_number }}</td>
                        <td class="px-5 py-4 text-gray-600">{{ $order->items->count() }} item{{ $order->items->count() !== 1 ? 's' : '' }}</td>
                        <td class="px-5 py-4 font-semibold text-gray-900">${{ number_format($order->total_amount, 2) }}</td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $order->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($order->payment_status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $order->payment_status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-gray-500">{{ $order->created_at->format('M d, Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Available Properties -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-8">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Available Properties</h2>
                <p class="text-sm text-gray-500 mt-1">{{ $properties->count() }} listing{{ $properties->count() !== 1 ? 's' : '' }} available</p>
            </div>
            <a href="{{ route('buyer.properties', ['tenant' => $tenantId]) }}" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View All</a>
        </div>
        @if($properties->isEmpty())
        <div class="p-8 text-center text-gray-500">No properties available</div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-5 py-4">Property</th>
                        <th class="px-5 py-4">Type</th>
                        <th class="px-5 py-4">Location</th>
                        <th class="px-5 py-4">Price</th>
                        <th class="px-5 py-4">Seller</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($properties->take(5) as $property)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-4">
                            <div>
                                <p class="font-medium text-gray-900">{{ $property->title }}</p>
                                @if($property->bedrooms || $property->bathrooms)
                                <p class="text-xs text-gray-500 mt-0.5">
                                    {{ $property->bedrooms ? $property->bedrooms . ' bed' : '' }}
                                    {{ $property->bathrooms ? ' · ' . $property->bathrooms . ' bath' : '' }}
                                    {{ $property->area ? ' · ' . number_format($property->area) . ' sqft' : '' }}
                                </p>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            @if($property->property_type)
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">{{ $property->property_type }}</span>
                            @else
                            <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-gray-600">{{ $property->location }}</td>
                        <td class="px-5 py-4 font-semibold text-gray-900">${{ number_format($property->price, 0) }}</td>
                        <td class="px-5 py-4 text-gray-600">{{ $property->seller?->user?->name ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <!-- Available Services -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Available Services</h2>
                <p class="text-sm text-gray-500 mt-1">{{ $services->count() }} service{{ $services->count() !== 1 ? 's' : '' }} available</p>
            </div>
            <a href="{{ route('buyer.services', ['tenant' => $tenantId]) }}" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View All</a>
        </div>
        @if($services->isEmpty())
        <div class="p-8 text-center text-gray-500">No services available</div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-5 py-4">Service</th>
                        <th class="px-5 py-4">Category</th>
                        <th class="px-5 py-4">Location</th>
                        <th class="px-5 py-4">Price</th>
                        <th class="px-5 py-4">Vendor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($services->take(5) as $service)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-4">
                            <div>
                                <p class="font-medium text-gray-900">{{ $service->title }}</p>
                                @if($service->description)
                                <p class="text-xs text-gray-500 mt-0.5">{{ Str::limit($service->description, 50) }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            @if($service->category)
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">{{ $service->category->name }}</span>
                            @else
                            <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-gray-600">{{ $service->location ?? '—' }}</td>
                        <td class="px-5 py-4 font-semibold text-gray-900">${{ number_format($service->price, 0) }}</td>
                        <td class="px-5 py-4 text-gray-600">{{ $service->vendor?->user?->name ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
@endsection