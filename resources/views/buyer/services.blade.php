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

@section('title', $tenantId . ' - Browse Services')
@section('role_label', 'Buyer Dashboard')
@section('tenant_summary', 'Browse all available services in the marketplace.')
@section('profile_initials', $profileInitials ?: 'BD')
@section('profile_name', $user->name)
@section('profile_subtitle', 'Buyer account')
@section('hero_eyebrow', 'Marketplace')
@section('hero_title', 'Browse Services')
@section('hero_description', 'Find the services you need. Filter by category to find exactly what you are looking for.')

@section('sidebar_nav')
    @include('buyer.partials.sidebar')
@endsection

@section('content')
    {{-- Search & Filter Bar --}}
    <section class="panel buyer-services__inline-1">
        <form method="GET" action="{{ route('buyer.services', ['tenant' => $tenantId]) }}" class="buyer-services__filter-form">
            <div class="buyer-services__inline-2">
                <label class="buyer-services__inline-3">Search</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search services…">
            </div>
            <div class="buyer-services__inline-4">
                <label class="buyer-services__inline-5">Category</label>
                <select name="category">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $filters['category'] == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="buyer-services__inline-6">
                <button type="submit" class="btn btn--primary">Filter</button>
                @if($filters['q'] || $filters['category'])
                    <a href="{{ route('buyer.services', ['tenant' => $tenantId]) }}" class="btn btn--ghost">Clear</a>
                @endif
            </div>
        </form>
    </section>

    <section class="table-panel">
        <div class="table-head buyer-services__inline-7">
            <div>
                <h2 class="section-title buyer-services__inline-8">Service Listings</h2>
                <p>Showing {{ $services->count() }} of {{ $services->total() }} total services</p>
            </div>
        </div>

        @if($services->isEmpty())
            <div class="buyer-services__inline-9">
                No services found matching your criteria.
            </div>
        @else
            <div class="table-wrap buyer-services__inline-10">
                <table>
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Category</th>
                            <th>Location</th>
                            <th>Price</th>
                            <th>Vendor</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($services as $service)
                            <tr>
                                <td>
                                    <strong class="buyer-services__inline-11">{{ $service->title }}</strong>
                                    @if($service->description)
                                        <span class="buyer-services__inline-12">{{ Str::limit($service->description, 60) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($service->category)
                                        <span class="badge badge--inactive">{{ $service->category->name }}</span>
                                    @else
                                        <span class="buyer-services__inline-13">—</span>
                                    @endif
                                </td>
                                <td class="buyer-services__inline-14">{{ $service->location ?? '—' }}</td>
                                <td><strong class="buyer-services__inline-15">${{ number_format($service->price, 0) }}</strong></td>
                                <td class="buyer-services__inline-16">
                                    {{ $service->vendor?->user?->name ?? '—' }}
                                </td>
                                <td>
                                    <button class="btn btn--ghost btn--sm">Book Now</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <div class="buyer-services__inline-17">
                {{ $services->appends(request()->query())->links() }}
            </div>
        @endif
    </section>
@endsection
