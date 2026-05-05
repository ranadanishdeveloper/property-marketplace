@extends('layouts.org-dashboard')

@section('title', 'Users')
@section('page_title', 'Organization Users')

@section('content')
@php
    $totalUsers = $users->count();
    $activeUsers = $users->filter(function($user) {
        $profile = $user->vendorProfile ?: $user->sellerProfile;
        return $profile && $profile->status === 'active';
    })->count();
    $pendingUsers = $users->filter(function($user) {
        $profile = $user->vendorProfile ?: $user->sellerProfile;
        return $profile && $profile->status === 'pending';
    })->count();
    $vendorCount = $users->filter(function($user) {
        return $user->roles->contains('slug', 'vendor');
    })->count();
    $sellerCount = $users->filter(function($user) {
        return $user->roles->contains('slug', 'seller');
    })->count();
    $buyerCount = $users->filter(function($user) {
        return $user->roles->contains('slug', 'buyer');
    })->count();
@endphp

<div class="users-page">
    <!-- Stats Overview -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-icon--total">
                <i data-lucide="users"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $totalUsers }}</span>
                <span class="stat-label">Total Users</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--active">
                <i data-lucide="user-check"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $activeUsers }}</span>
                <span class="stat-label">Active</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--pending">
                <i data-lucide="user-x"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $pendingUsers }}</span>
                <span class="stat-label">Pending</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon--vendors">
                <i data-lucide="store"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value">{{ $vendorCount + $sellerCount }}</span>
                <span class="stat-label">Vendors / Sellers</span>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>User Details</th>
                    <th>Roles</th>
                    <th>Joined</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>
                        <div class="user-cell">
                            <div class="user-avatar">
                                {{ substr($user->name, 0, 1) }}
                            </div>
                            <div class="user-info">
                                <span class="user-name">{{ $user->name }}</span>
                                <span class="user-email">{{ $user->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        @forelse($user->roles as $role)
                            <span class="role-badge role-{{ $role->slug }}">{{ $role->name }}</span>
                        @empty
                            <span class="role-badge role-buyer">Buyer</span>
                        @endforelse
                    </td>
                    <td class="date-cell">
                        {{ $user->created_at->format('M d, Y') }}
                    </td>
                    <td>
                        @php
                            $profile = $user->vendorProfile ?: $user->sellerProfile;
                            $status = $profile ? $profile->status : null;
                        @endphp

                        @if($profile)
                        <form action="{{ route('org.users.status', $user->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <select name="status" onchange="this.form.submit()" class="status-select">
                                <option value="active" {{ $status == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="inactive" {{ $status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </form>
                        @else
                        <span class="no-profile">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4">
                        <div class="empty-state">
                            <div class="empty-state__icon">
                                <i data-lucide="users"></i>
                            </div>
                            <h3 class="empty-state__title">No users found</h3>
                            <p class="empty-state__text">No users have been added to this organization yet.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<style>
    .users-page {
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

    .stat-icon--vendors {
        background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%);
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

    .user-cell {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .user-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #3F72AF 0%, #5a8dd1 100%);
        border-radius: 50%;
        color: white;
        font-size: 1rem;
        font-weight: 600;
    }

    .user-info { display: flex; flex-direction: column; }

    .user-name {
        font-size: 0.875rem;
        font-weight: 600;
        color: #1f2937;
    }

    .user-email {
        font-size: 0.75rem;
        color: #9ca3af;
    }

    .role-badge {
        display: inline-flex;
        padding: 0.25rem 0.625rem;
        border-radius: 0.5rem;
        font-size: 0.75rem;
        font-weight: 500;
        margin-right: 0.25rem;
    }

    .role-vendor {
        background: #ede9fe;
        color: #7c3aed;
    }

    .role-seller {
        background: #dbeafe;
        color: #2563eb;
    }

    .role-buyer {
        background: #d1fae5;
        color: #059669;
    }

    .role-owner {
        background: #fef3c7;
        color: #d97706;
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

    .no-profile {
        color: #9ca3af;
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