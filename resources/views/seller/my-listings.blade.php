@php
$displayName = $seller->company_name ?: $seller->user->name;
$profileInitials = \Illuminate\Support\Str::of($displayName)
->explode(' ')
->filter()
->take(2)
->map(fn ($part) => strtoupper(substr($part, 0, 1)))
->implode('');
@endphp

@extends('layouts.tenant-dashboard')

@section('title', $tenantId . ' My Listings')
@section('role_label', 'Seller')
@section('tenant_summary', 'View and manage properties')
@section('hero_eyebrow', 'My Listings')
@section('hero_title', 'Your Properties')
@section('hero_description', 'Search, filter, edit, and remove your property listings.')

@section('sidebar_nav')
    @include('seller.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-lg shadow-blue-600/20 transition-all" href="{{ route('seller.add-property', ['tenant' => $tenantId]) }}">
        Add Property
    </a>
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('seller.dashboard', ['tenant' => $tenantId]) }}">
        Dashboard
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-6">
        <form method="GET" action="{{ route('seller.my-listings', ['tenant' => $tenantId]) }}" class="p-4">
            <div class="flex flex-wrap items-center gap-3">
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search by title or location..." class="flex-1 min-w-[200px] px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm">
                
                <select name="status" class="px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm bg-white">
                    <option value="">Status</option>
                    <option value="active" @selected(($filters['status'] ?? '' )==='active' )>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '' )==='inactive' )>Inactive</option>
                    <option value="sold" @selected(($filters['status'] ?? '' )==='sold' )>Sold</option>
                </select>

                <select name="type" class="px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm bg-white">
                    <option value="">Type</option>
                    <option value="residential" @selected(($filters['type'] ?? '' )==='residential' )>Residential</option>
                    <option value="commercial" @selected(($filters['type'] ?? '' )==='commercial' )>Commercial</option>
                    <option value="land" @selected(($filters['type'] ?? '' )==='land' )>Land</option>
                </select>

                <button type="submit" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">Apply</button>
                <a href="{{ route('seller.my-listings', ['tenant' => $tenantId]) }}" class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all">Reset</a>
                
                <span class="ml-auto text-sm text-gray-500">{{ $properties->count() }} {{ \Illuminate\Support\Str::plural('property', $properties->count()) }}</span>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Your Properties</h2>
                <p class="text-sm text-gray-500 mt-1">Click Edit to modify or Delete to remove.</p>
            </div>
            <a href="{{ route('seller.add-property', ['tenant' => $tenantId]) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">
                Add Property
            </a>
        </div>

        @if ($properties->isEmpty())
        <div class="p-12 text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="building" class="w-8 h-8 text-gray-400"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">No properties found</h3>
            <p class="text-gray-500 mb-4">No properties matched your filters. Create your first listing to get started.</p>
            <a href="{{ route('seller.add-property', ['tenant' => $tenantId]) }}" class="inline-flex px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">Create Listing</a>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-5 py-4">Property</th>
                        <th class="px-5 py-4">Type</th>
                        <th class="px-5 py-4">Price</th>
                        <th class="px-5 py-4">Location</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($properties as $property)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-4">
                                <div class="w-20 h-20 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0">
                                    @if ($property->primary_image_url)
                                    <img src="{{ $property->primary_image_url }}" alt="{{ $property->title }}" class="w-full h-full object-cover">
                                    @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-400 text-xs">No image</div>
                                    @endif
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">{{ $property->title }}</p>
                                    <p class="text-sm text-gray-500 mt-0.5">{{ \Illuminate\Support\Str::limit($property->description ?: 'No description.', 80) }}</p>
                                    @if ($property->images->isNotEmpty())
                                    <p class="text-xs text-gray-400 mt-1">{{ $property->images->count() }} image{{ $property->images->count() === 1 ? '' : 's' }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-gray-600">{{ ucfirst($property->property_type ?: 'Unassigned') }}</td>
                        <td class="px-5 py-4 font-semibold text-gray-900">${{ number_format((float) $property->price, 0) }}</td>
                        <td class="px-5 py-4 text-gray-500">{{ $property->location }}</td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $property->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($property->status === 'sold' ? 'bg-gray-100 text-gray-600' : 'bg-amber-100 text-amber-700') }}">
                                {{ ucfirst($property->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex gap-2">
                                <a href="{{ route('seller.edit-property', ['tenant' => $tenantId, 'id' => $property->id]) }}" class="px-3 py-1.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg border border-gray-200 hover:border-gray-300 transition-all">Edit</a>
                                <form method="POST" action="{{ route('seller.my-listings.destroy', ['tenant' => $tenantId, 'id' => $property->id]) }}" onsubmit="return confirm('Are you sure you want to delete this property?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-sm font-medium rounded-lg border border-red-200 hover:border-red-300 transition-all">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
@endsection