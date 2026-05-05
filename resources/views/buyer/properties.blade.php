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

@section('title', $tenantId . ' Properties')
@section('role_label', 'Buyer')
@section('tenant_summary', 'Browse available properties')
@section('hero_eyebrow', 'Marketplace')
@section('hero_title', 'Browse Properties')
@section('hero_description', 'Discover your next dream property.')

@section('sidebar_nav')
    @include('buyer.partials.sidebar')
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-6">
        <form method="GET" action="{{ route('buyer.properties', ['tenant' => $tenantId]) }}" class="p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Search</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search properties..." class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Type</label>
                    <select name="type" class="px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm bg-white">
                        <option value="">All types</option>
                        @foreach($propertyTypes as $type)
                            <option value="{{ $type }}" {{ $filters['type'] === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">Filter</button>
                @if($filters['q'] || $filters['type'])
                    <a href="{{ route('buyer.properties', ['tenant' => $tenantId]) }}" class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="p-5 border-b border-gray-100">
            <h2 class="text-lg font-bold text-gray-900">Property Listings</h2>
            <p class="text-sm text-gray-500 mt-1">Showing {{ $properties->count() }} of {{ $properties->total() }} listings</p>
        </div>

        @if($properties->isEmpty())
        <div class="p-12 text-center text-gray-500">
            No properties found matching your criteria.
        </div>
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
                        <th class="px-5 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($properties as $property)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-4">
                            <div>
                                <p class="font-medium text-gray-900">{{ $property->title }}</p>
                                @if($property->bedrooms || $property->bathrooms)
                                <p class="text-sm text-gray-500 mt-0.5">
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
                        <td class="px-5 py-4">
                            <button class="px-3 py-1.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg border border-gray-200 hover:border-gray-300 transition-all">View</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <div class="p-4 border-t border-gray-100">
            {{ $properties->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
@endsection