@extends('layouts.org-dashboard')

@section('title', 'Properties')
@section('page_title', 'Manage Properties')

@section('content')
<div class="properties-page">
    <!-- Stats Overview -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-icon--total">
                <i data-lucide="building-2"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $stats['total'] }}</span>
                <span class="stat-label">Total Properties</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--active">
                <i data-lucide="check-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $stats['active'] }}</span>
                <span class="stat-label">Active</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--pending">
                <i data-lucide="clock"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $stats['pending'] }}</span>
                <span class="stat-label">Pending</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--sold">
                <i data-lucide="check"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $stats['sold'] }}</span>
                <span class="stat-label">Sold</span>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('org.properties', ['tenant' => $tenant->id]) }}" class="filter-bar">
        <div class="filter-bar__search-wrap">
            <i data-lucide="search" class="filter-bar__search-icon"></i>
            <input
                type="text"
                name="q"
                value="{{ $filters['q'] ?? '' }}"
                placeholder="Search by title or location..."
                class="filter-bar__search">
        </div>

        <select name="status" class="filter-bar__select">
            <option value="">All Status</option>
            <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
            <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="sold" {{ ($filters['status'] ?? '') === 'sold' ? 'selected' : '' }}>Sold</option>
            <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
        </select>

        <select name="type" class="filter-bar__select">
            <option value="">All Types</option>
            <option value="residential" {{ ($filters['type'] ?? '') === 'residential' ? 'selected' : '' }}>Residential</option>
            <option value="commercial" {{ ($filters['type'] ?? '') === 'commercial' ? 'selected' : '' }}>Commercial</option>
            <option value="land" {{ ($filters['type'] ?? '') === 'land' ? 'selected' : '' }}>Land</option>
        </select>

        <button type="submit" class="filter-bar__btn filter-bar__btn--primary">
            <i data-lucide="filter"></i>
            Apply
        </button>

        @if($filters['q'] || $filters['status'] || $filters['type'])
        <a href="{{ route('org.properties', ['tenant' => $tenant->id]) }}" class="filter-bar__btn filter-bar__btn--ghost">
            <i data-lucide="x"></i>
            Clear
        </a>
        @endif

        <div class="filter-bar__count">
            {{ $properties->count() }} {{ Str::plural('property', $properties->count()) }}
        </div>
    </form>

    <!-- Properties Grid -->
    @if($properties->isEmpty())
    <div class="empty-state">
        <div class="empty-state__icon">
            <i data-lucide="building-2"></i>
        </div>
        <h3 class="empty-state__title">No properties found</h3>
        <p class="empty-state__text">
            @if($filters['q'] || $filters['status'] || $filters['type'])
            No properties match your filters. Try adjusting your search criteria.
            @else
            No properties have been added yet.
            @endif
        </p>
    </div>
    @else
    <div class="properties-grid">
        @foreach($properties as $property)
        <div class="property-card">
            <div class="property-card__image">
                <img src="{{ $property->primary_image_url ?? 'https://placehold.co/400x250/e2e8f0/64748b?text=No+Image' }}" 
                     alt="{{ $property->title }}"
                     onerror="this.src='https://placehold.co/400x250/e2e8f0/64748b?text=No+Image'">
                <span class="property-card__badge property-card__badge--{{ strtolower($property->status) }}">
                    {{ ucfirst($property->status) }}
                </span>
            </div>

            <div class="property-card__body">
                <div class="property-card__header">
                    <h3 class="property-card__title">{{ $property->title }}</h3>
                    <div class="property-card__location">
                        <i data-lucide="map-pin"></i>
                        {{ $property->location }}
                    </div>
                </div>

                <div class="property-card__details">
                    @if($property->property_type)
                    <div class="property-card__detail">
                        <i data-lucide="home"></i>
                        {{ ucfirst($property->property_type) }}
                    </div>
                    @endif
                    @if($property->bedrooms)
                    <div class="property-card__detail">
                        <i data-lucide="bed"></i>
                        {{ $property->bedrooms }} Beds
                    </div>
                    @endif
                    @if($property->bathrooms)
                    <div class="property-card__detail">
                        <i data-lucide="bath"></i>
                        {{ $property->bathrooms }} Baths
                    </div>
                    @endif
                    @if($property->area)
                    <div class="property-card__detail">
                        <i data-lucide="maximize-2"></i>
                        {{ number_format($property->area) }} sqft
                    </div>
                    @endif
                </div>

                <div class="property-card__footer">
                    <div class="property-card__price">${{ number_format($property->price) }}</div>

                    <form action="{{ route('org.properties.status', ['tenant' => $tenant->id, 'id' => $property->id]) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <select name="status" onchange="this.form.submit()" class="property-card__status-select">
                            <option value="active" {{ $property->status == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="pending" {{ $property->status == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="sold" {{ $property->status == 'sold' ? 'selected' : '' }}>Sold</option>
                            <option value="rejected" {{ $property->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                            <option value="inactive" {{ $property->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </form>
                </div>
            </div>

            <div class="property-card__meta">
                <span>Added {{ $property->created_at->format('M d, Y') }}</span>
                @if($property->seller)
                <span class="property-card__seller">
                    <i data-lucide="user"></i>
                    {{ $property->seller->company_name ?? $property->seller->user->name ?? 'Unknown' }}
                </span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>
@endsection