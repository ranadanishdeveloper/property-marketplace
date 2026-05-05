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

@section('title', $tenantId . ' Edit Property')
@section('role_label', 'Seller')
@section('tenant_summary', 'Edit property details')
@section('hero_eyebrow', 'Edit Property')
@section('hero_title', 'Edit: ' . $property->title)
@section('hero_description', 'Update property details below.')

@section('sidebar_nav')
    @include('seller.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('seller.my-listings', ['tenant' => $tenantId]) }}">
        Back to Listings
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <form method="POST" action="{{ route('seller.edit-property.update', ['tenant' => $tenantId, 'id' => $property->id]) }}" enctype="multipart/form-data" class="p-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-5">
                        <div class="col-span-2">
                            <label for="title" class="block text-sm font-medium text-gray-700 mb-1.5">Property Title</label>
                            <input id="title" name="title" type="text" value="{{ old('title', $property->title) }}" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('title')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-2">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-1.5">Description</label>
                            <textarea id="description" name="description" rows="4" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all resize-none">{{ old('description', $property->description) }}</textarea>
                            @error('description')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="price" class="block text-sm font-medium text-gray-700 mb-1.5">Price</label>
                            <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $property->price) }}" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('price')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700 mb-1.5">Location</label>
                            <input id="location" name="location" type="text" value="{{ old('location', $property->location) }}" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('location')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="property_type" class="block text-sm font-medium text-gray-700 mb-1.5">Property Type</label>
                            @php($selectedType = old('property_type', $property->property_type))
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
                            @php($selectedStatus = old('status', $property->status))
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
                            <input id="bedrooms" name="bedrooms" type="number" min="0" value="{{ old('bedrooms', $property->bedrooms) }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('bedrooms')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="bathrooms" class="block text-sm font-medium text-gray-700 mb-1.5">Bathrooms</label>
                            <input id="bathrooms" name="bathrooms" type="number" min="0" value="{{ old('bathrooms', $property->bathrooms) }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('bathrooms')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-2">
                            <label for="area" class="block text-sm font-medium text-gray-700 mb-1.5">Area (sq ft)</label>
                            <input id="area" name="area" type="number" min="0" step="0.01" value="{{ old('area', $property->area) }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('area')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-2">
                            <label for="images" class="block text-sm font-medium text-gray-700 mb-1.5">Add More Images</label>
                            <input id="images" name="images[]" type="file" accept="image/*" multiple class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            <p class="text-xs text-gray-500 mt-1">Upload additional images (JPEG, PNG, GIF). Max 2MB per image.</p>
                            @error('images.*')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($property->images->isNotEmpty())
                        <div class="mt-6 pt-6 border-t border-gray-100">
                            <h3 class="text-sm font-semibold text-gray-900 mb-4">Current Images</h3>
                            <div class="grid grid-cols-4 sm:grid-cols-6 gap-3">
                                @foreach ($property->images as $image)
                                    <div class="relative rounded-lg overflow-hidden aspect-square border border-gray-200">
                                        <img src="{{ $image->image_url }}" alt="{{ $property->title }}" class="w-full h-full object-cover">
                                        @if ($image->is_primary)
                                            <span class="absolute top-2 left-2 px-2 py-0.5 bg-blue-600 text-white text-xs font-semibold rounded">Primary</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex gap-3 mt-6 pt-6 border-t border-gray-100">
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">
                            Update Property
                        </button>
                        <a href="{{ route('seller.my-listings', ['tenant' => $tenantId]) }}" class="px-6 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div>
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Property Details</h2>
                
                <div class="space-y-4">
                    <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Status</span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $property->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($property->status === 'sold' ? 'bg-gray-100 text-gray-600' : 'bg-amber-100 text-amber-700') }}">
                            {{ ucfirst($property->status) }}
                        </span>
                    </div>
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Type</span>
                        <span class="text-sm font-medium text-gray-900">{{ ucfirst($property->property_type ?: 'Unassigned') }}</span>
                    </div>
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Price</span>
                        <span class="text-sm font-bold text-gray-900">${{ number_format((float) $property->price, 0) }}</span>
                    </div>
                    @if ($property->bedrooms || $property->bathrooms)
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Rooms</span>
                        <span class="text-sm font-medium text-gray-900">{{ $property->bedrooms ?? 0 }} bed / {{ $property->bathrooms ?? 0 }} bath</span>
                    </div>
                    @endif
                    @if ($property->area)
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Area</span>
                        <span class="text-sm font-medium text-gray-900">{{ number_format((float) $property->area, 0) }} sq ft</span>
                    </div>
                    @endif
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Images</span>
                        <span class="text-sm font-medium text-gray-900">{{ $property->images->count() }}</span>
                    </div>
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Created</span>
                        <span class="text-sm font-medium text-gray-900">{{ $property->created_at->format('M d, Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Updated</span>
                        <span class="text-sm font-medium text-gray-900">{{ $property->updated_at->format('M d, Y') }}</span>
                    </div>
                </div>

                <div class="mt-6 pt-6 border-t border-gray-100">
                    <form method="POST" action="{{ route('seller.edit-property.destroy', ['tenant' => $tenantId, 'id' => $property->id]) }}" onsubmit="return confirm('Are you sure? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full px-4 py-2.5 bg-red-50 hover:bg-red-100 text-red-600 text-sm font-semibold rounded-lg border border-red-200 hover:border-red-300 transition-all">
                            Delete Property
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection