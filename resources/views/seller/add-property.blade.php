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

@section('title', $tenantId . ' Add Property')
@section('role_label', 'Seller')
@section('tenant_summary', 'Add a new property')
@section('hero_eyebrow', 'Add Property')
@section('hero_title', 'Create New Property')
@section('hero_description', 'Fill out the form below to add a new property listing.')

@section('sidebar_nav')
    @include('seller.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('seller.my-listings', ['tenant' => $tenantId]) }}">
        View Listings
    </a>
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('seller.dashboard', ['tenant' => $tenantId]) }}">
        Dashboard
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <form method="POST" action="{{ route('seller.add-property.store', ['tenant' => $tenantId]) }}" enctype="multipart/form-data" class="p-6">
            @csrf

            <div class="grid grid-cols-2 gap-5">
                <div class="col-span-2">
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1.5">Property Title</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" placeholder="e.g., Modern 3BR House in Downtown" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                    @error('title')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1.5">Description</label>
                    <textarea id="description" name="description" rows="4" placeholder="Describe the property, its features, and any special amenities..." class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all resize-none">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="price" class="block text-sm font-medium text-gray-700 mb-1.5">Price</label>
                    <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price') }}" placeholder="0.00" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                    @error('price')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700 mb-1.5">Location</label>
                    <input id="location" name="location" type="text" value="{{ old('location') }}" placeholder="City, neighborhood, or address" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                    @error('location')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="property_type" class="block text-sm font-medium text-gray-700 mb-1.5">Property Type</label>
                    @php($selectedType = old('property_type', 'residential'))
                    <select id="property_type" name="property_type" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all bg-white">
                        <option value="residential" @selected($selectedType === 'residential')>Residential</option>
                        <option value="commercial" @selected($selectedType === 'commercial')>Commercial</option>
                        <option value="land" @selected($selectedType === 'land')>Land</option>
                    </select>
                    @error('property_type')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1.5">Status</label>
                    @php($selectedStatus = old('status', 'active'))
                    <select id="status" name="status" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all bg-white">
                        <option value="active" @selected($selectedStatus === 'active')>Active</option>
                        <option value="inactive" @selected($selectedStatus === 'inactive')>Inactive</option>
                        <option value="sold" @selected($selectedStatus === 'sold')>Sold</option>
                    </select>
                    @error('status')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="bedrooms" class="block text-sm font-medium text-gray-700 mb-1.5">Bedrooms</label>
                    <input id="bedrooms" name="bedrooms" type="number" min="0" value="{{ old('bedrooms', 0) }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                    @error('bedrooms')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="bathrooms" class="block text-sm font-medium text-gray-700 mb-1.5">Bathrooms</label>
                    <input id="bathrooms" name="bathrooms" type="number" min="0" value="{{ old('bathrooms', 0) }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                    @error('bathrooms')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="col-span-2">
                    <label for="area" class="block text-sm font-medium text-gray-700 mb-1.5">Area (sq ft)</label>
                    <input id="area" name="area" type="number" min="0" step="0.01" value="{{ old('area') }}" placeholder="Property size in square feet" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                    @error('area')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="col-span-2">
                    <label for="images" class="block text-sm font-medium text-gray-700 mb-1.5">Images</label>
                    <input id="images" name="images[]" type="file" accept="image/*" multiple class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                    <p class="text-xs text-gray-500 mt-1">Upload property images (JPEG, PNG, GIF). Max 2MB per image.</p>
                    @error('images.*')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex gap-3 mt-6 pt-6 border-t border-gray-100">
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">
                    Create Property
                </button>
                <a href="{{ route('seller.my-listings', ['tenant' => $tenantId]) }}" class="px-6 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection