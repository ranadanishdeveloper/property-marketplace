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

@section('title', $tenantId . ' My Services')
@section('role_label', 'Vendor')
@section('tenant_summary', 'View and manage services')
@section('hero_eyebrow', 'My Services')
@section('hero_title', 'Your Services')
@section('hero_description', 'Search, filter, edit, and remove your service offerings.')

@section('sidebar_nav')
    @include('vendor.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-lg shadow-blue-600/20 transition-all" href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'add']) }}">
        Add Service
    </a>
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('vendor.dashboard', ['tenant' => $tenantId]) }}">
        Dashboard
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-6">
        <form method="GET" action="{{ route('vendor.dashboard', ['tenant' => $tenantId]) }}" class="p-4">
            <input type="hidden" name="screen" value="list">
            <div class="flex flex-wrap items-center gap-3">
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search by title or location..." class="flex-1 min-w-[200px] px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm">
                
                <select name="status" class="px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm bg-white">
                    <option value="">Status</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>

                <select name="category" class="px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm bg-white">
                    <option value="">Category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">Apply</button>
                <a href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'list']) }}" class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all">Reset</a>
                
                <span class="ml-auto text-sm text-gray-500">{{ $services->count() }} {{ \Illuminate\Support\Str::plural('service', $services->count()) }}</span>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Your Services</h2>
                <p class="text-sm text-gray-500 mt-1">Click Edit to modify or Delete to remove.</p>
            </div>
            <a href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'add']) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">
                Add Service
            </a>
        </div>

        @if ($services->isEmpty())
        <div class="p-12 text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="briefcase" class="w-8 h-8 text-gray-400"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">No services found</h3>
            <p class="text-gray-500 mb-4">No services matched your filters. Create your first service to get started.</p>
            <a href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'add']) }}" class="inline-flex px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-all">Create Service</a>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-5 py-4">Service</th>
                        <th class="px-5 py-4">Category</th>
                        <th class="px-5 py-4">Price</th>
                        <th class="px-5 py-4">Location</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($services as $service)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-4">
                            <div>
                                <p class="font-medium text-gray-900">{{ $service->title }}</p>
                                <p class="text-sm text-gray-500 mt-0.5">{{ \Illuminate\Support\Str::limit($service->description ?: 'No description.', 80) }}</p>
                                @if ($service->video_url)
                                <a href="{{ $service->video_url }}" target="_blank" rel="noreferrer" class="text-xs text-blue-600 hover:underline mt-1 block">View portfolio</a>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-4 text-gray-600">{{ $service->category?->name ?: 'Unassigned' }}</td>
                        <td class="px-5 py-4 font-semibold text-gray-900">${{ number_format((float) $service->price, 0) }}</td>
                        <td class="px-5 py-4 text-gray-500">{{ $service->location ?: 'Not specified' }}</td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $service->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ ucfirst($service->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex gap-2">
                                <a href="{{ route('vendor.dashboard', ['tenant' => $tenantId, 'screen' => 'list', 'edit' => $service->id]) }}" class="px-3 py-1.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg border border-gray-200 hover:border-gray-300 transition-all">Edit</a>
                                <form method="POST" action="{{ route('vendor.dashboard.services.destroy', ['tenant' => $tenantId, 'id' => $service->id]) }}" onsubmit="return confirm('Are you sure you want to delete this service?');">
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