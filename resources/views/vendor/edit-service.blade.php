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

@section('title', $tenantId . ' Edit Service')
@section('role_label', 'Vendor')
@section('tenant_summary', 'Edit service details')
@section('hero_eyebrow', 'Edit Service')
@section('hero_title', 'Edit: ' . $service->title)
@section('hero_description', 'Update service details below.')

@section('sidebar_nav')
    @include('vendor.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'list']) }}">
        View Services
    </a>
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('vendor.dashboard', ['tenant' => $tenantId]) }}">
        Dashboard
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <form method="POST" action="{{ route('vendor.dashboard.services.update', ['tenant' => $tenantId, 'id' => $service->id]) }}" class="p-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-5">
                        <div class="col-span-2">
                            <label for="title" class="block text-sm font-medium text-gray-700 mb-1.5">Service Title</label>
                            <input id="title" name="title" type="text" value="{{ old('title', $service->title) }}" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('title')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-2">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-1.5">Description</label>
                            <textarea id="description" name="description" rows="4" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all resize-none">{{ old('description', $service->description) }}</textarea>
                            @error('description')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="price" class="block text-sm font-medium text-gray-700 mb-1.5">Price</label>
                            <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $service->price) }}" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('price')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1.5">Category</label>
                            @php($selectedCategory = old('category_id', $service->category_id))
                            <select id="category_id" name="category_id" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all bg-white">
                                <option value="">Select category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700 mb-1.5">Location</label>
                            <input id="location" name="location" type="text" value="{{ old('location', $service->location) }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('location')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-1.5">Status</label>
                            @php($selectedStatus = old('status', $service->status))
                            <select id="status" name="status" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all bg-white">
                                <option value="active" @selected($selectedStatus === 'active')>Active</option>
                                <option value="inactive" @selected($selectedStatus === 'inactive')>Inactive</option>
                            </select>
                            @error('status')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="col-span-2">
                            <label for="video_url" class="block text-sm font-medium text-gray-700 mb-1.5">Video or Portfolio URL</label>
                            <input id="video_url" name="video_url" type="url" value="{{ old('video_url', $service->video_url) }}" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                            @error('video_url')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex gap-3 mt-6 pt-6 border-t border-gray-100">
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">
                            Update Service
                        </button>
                        <a href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'list']) }}" class="px-6 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div>
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Service Details</h2>
                
                <div class="space-y-4">
                    <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Status</span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $service->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ ucfirst($service->status) }}
                        </span>
                    </div>
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Category</span>
                        <span class="text-sm font-medium text-gray-900">{{ $service->category?->name ?: 'Unassigned' }}</span>
                    </div>
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Price</span>
                        <span class="text-sm font-bold text-gray-900">${{ number_format((float) $service->price, 0) }}</span>
                    </div>
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Location</span>
                        <span class="text-sm font-medium text-gray-900">{{ $service->location ?: 'Not specified' }}</span>
                    </div>
                    <div class="pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500 block mb-1">Portfolio</span>
                        @if ($service->video_url)
                            <a href="{{ $service->video_url }}" target="_blank" rel="noreferrer" class="text-sm text-blue-600 hover:underline">View Link</a>
                        @else
                            <span class="text-sm text-gray-400">Not provided</span>
                        @endif
                    </div>
                    <div class="flex justify-between pb-3 border-b border-gray-100">
                        <span class="text-sm text-gray-500">Created</span>
                        <span class="text-sm font-medium text-gray-900">{{ $service->created_at->format('M d, Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-500">Updated</span>
                        <span class="text-sm font-medium text-gray-900">{{ $service->updated_at->format('M d, Y') }}</span>
                    </div>
                </div>

                <div class="mt-6 pt-6 border-t border-gray-100">
                    <form method="POST" action="{{ route('vendor.dashboard.services.destroy', ['tenant' => $tenantId, 'id' => $service->id]) }}" onsubmit="return confirm('Are you sure? This cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full px-4 py-2.5 bg-red-50 hover:bg-red-100 text-red-600 text-sm font-semibold rounded-lg border border-red-200 hover:border-red-300 transition-all">
                            Delete Service
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection