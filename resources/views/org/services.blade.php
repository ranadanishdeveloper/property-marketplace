@extends('layouts.org-dashboard')

@section('title', 'Services')
@section('page_title', 'Manage Services')

@section('content')
@php
    $totalServices = $services->count();
    $activeServices = $services->where('status', 'active')->count();
    $pendingServices = $services->where('status', 'pending')->count();
    $inactiveServices = $services->where('status', 'inactive')->count();
@endphp

<div class="services-page">
    <!-- Stats Overview -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-icon--total">
                <i data-lucide="briefcase"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $totalServices }}</span>
                <span class="stat-label">Total Services</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--active">
                <i data-lucide="check-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $activeServices }}</span>
                <span class="stat-label">Active</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--pending">
                <i data-lucide="clock"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $pendingServices }}</span>
                <span class="stat-label">Pending</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--inactive">
                <i data-lucide="power"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $inactiveServices }}</span>
                <span class="stat-label">Inactive</span>
            </div>
        </div>
    </div>

    <!-- Services Table -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Service</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Price</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($services as $service)
                <tr>
                    <td>
                        <div class="service-info">
                            <div class="service-icon">
                                <i data-lucide="wrench"></i>
                            </div>
                            <div class="service-details">
                                <span class="service-name">{{ $service->name }}</span>
                                <span class="service-vendor">by {{ $service->vendor->user->name ?? 'Vendor' }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($service->category)
                        <span class="category-badge">{{ $service->category->name }}</span>
                        @else
                        <span class="category-badge category-badge--gray">Uncategorized</span>
                        @endif
                    </td>
                    <td>
                        <span class="status-badge status-{{ strtolower($service->status) }}">
                            {{ $service->status }}
                        </span>
                    </td>
                    <td>
                        <span class="price">${{ number_format($service->price, 2) }}</span>
                    </td>
                    <td class="date-cell">
                        {{ $service->created_at->format('M d, Y') }}
                    </td>
                    <td>
                        <form action="{{ route('org.services.status', ['tenant' => $tenant->id, 'id' => $service->id]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <select name="status" onchange="this.form.submit()" class="status-select">
                                <option value="active" {{ $service->status == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="pending" {{ $service->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="rejected" {{ $service->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                <option value="inactive" {{ $service->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6">
                        <div class="empty-state">
                            <div class="empty-state__icon">
                                <i data-lucide="briefcase"></i>
                            </div>
                            <h3 class="empty-state__title">No services found</h3>
                            <p class="empty-state__text">No services have been added yet.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<style>
    .services-page {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
    }

    @media (max-width: 1024px) {
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 640px) {
        .stats-grid { grid-template-columns: 1fr; }
    }

    .stat-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.25rem;
        background: white;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    .stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 0.75rem;
    }

    .stat-icon svg { width: 24px; height: 24px; }

    .stat-icon--total {
        background: linear-gradient(135deg, #3F72AF 0%, #5a8dd1 100%);
        color: white;
    }

    .stat-icon--active {
        background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
        color: white;
    }

    .stat-icon--pending {
        background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
        color: white;
    }

    .stat-icon--inactive {
        background: linear-gradient(135deg, #6b7280 0%, #9ca3af 100%);
        color: white;
    }

    .stat-content { display: flex; flex-direction: column; }

    .stat-value { font-size: 1.5rem; font-weight: 700; color: #1f2937; }

    .stat-label { font-size: 0.875rem; color: #6b7280; }

    .table-container {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        overflow: hidden;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table thead {
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
    }

    .data-table th {
        padding: 1rem 1.25rem;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6b7280;
    }

    .data-table td {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f3f4f6;
        vertical-align: middle;
    }

    .data-table tbody tr:hover { background: #f9fafb; }

    .data-table tbody tr:last-child td { border-bottom: none; }

    .service-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .service-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #3F72AF 0%, #5a8dd1 100%);
        border-radius: 0.625rem;
    }

    .service-icon svg { width: 20px; height: 20px; color: white; }

    .service-details { display: flex; flex-direction: column; }

    .service-name {
        font-size: 0.875rem;
        font-weight: 600;
        color: #1f2937;
    }

    .service-vendor {
        font-size: 0.75rem;
        color: #9ca3af;
    }

    .category-badge {
        display: inline-flex;
        padding: 0.25rem 0.625rem;
        background: #e0e7ff;
        color: #4338ca;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .category-badge--gray {
        background: #f3f4f6;
        color: #6b7280;
    }

    .status-badge {
        display: inline-flex;
        padding: 0.375rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: capitalize;
    }

    .status-active { background: #d1fae5; color: #065f46; }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-rejected { background: #fee2e2; color: #991b1b; }
    .status-inactive { background: #f3f4f6; color: #6b7280; }

    .price {
        font-size: 0.875rem;
        font-weight: 600;
        color: #3F72AF;
    }

    .date-cell {
        font-size: 0.875rem;
        color: #6b7280;
    }

    .status-select {
        padding: 0.375rem 1.5rem 0.375rem 0.625rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        color: #374151;
        background: white;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.375rem center;
    }

    .status-select:focus {
        outline: none;
        border-color: #3F72AF;
    }

    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 4rem 2rem;
        text-align: center;
    }

    .empty-state__icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 80px;
        height: 80px;
        margin-bottom: 1.5rem;
        background: #f3f4f6;
        border-radius: 50%;
    }

    .empty-state__icon svg { width: 40px; height: 40px; color: #9ca3af; }

    .empty-state__title { margin: 0 0 0.5rem; font-size: 1.25rem; font-weight: 600; color: #1f2937; }

    .empty-state__text { margin: 0; font-size: 0.875rem; color: #6b7280; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>
@endsection