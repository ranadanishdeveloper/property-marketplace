@extends('layouts.org-dashboard')

@section('title', 'Dashboard')
@section('page_title', 'Organization Overview')

@section('content')
<div class="welcome-card animate-fade-in">
    <h1>Welcome back, {{ explode(' ', auth()->user()->name)[0] }}!</h1>
    <p>Monitor your organization's growth, manage vendors and listings, and oversee all marketplace activities.</p>
</div>

<div class="stats-grid animate-fade-in org-dashboard__inline-1">
    <div class="stat-card">
        <div class="stat-icon vendors">
            <i data-lucide="briefcase"></i>
        </div>
        <div class="stat-value">{{ number_format($stats['vendors_count']) }}</div>
        <div class="stat-label">Registered Vendors</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon sellers">
            <i data-lucide="user-plus"></i>
        </div>
        <div class="stat-value">{{ number_format($stats['sellers_count']) }}</div>
        <div class="stat-label">Registered Sellers</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon listings">
            <i data-lucide="layers"></i>
        </div>
        <div class="stat-value">{{ number_format($stats['listings_count']) }}</div>
        <div class="stat-label">Active Listings</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon tx">
            <i data-lucide="refresh-cw"></i>
        </div>
        <div class="stat-value">{{ number_format($stats['transactions_count']) }}</div>
        <div class="stat-label">Total Transactions</div>
    </div>
</div>

<div class="dashboard-grid animate-fade-in org-dashboard__inline-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Recent Listings</h3>
            <a href="{{ route('org.properties', ['tenant' => $tenant->id]) }}" class="btn-text">View All <i data-lucide="arrow-right"></i></a>
        </div>
        <div class="card-body">
            @if(count($stats['recent_listings']) > 0)
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stats['recent_listings'] as $listing)
                    <tr>
                        <td class="org-dashboard__inline-3">{{ $listing['title'] }}</td>
                        <td>{{ $listing['type'] }}</td>
                        <td>
                            <span class="status-badge status-{{ strtolower($listing['status']) }}">
                                {{ $listing['status'] }}
                            </span>
                        </td>
                        <td class="org-dashboard__inline-4">{{ $listing['date'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @else
            <div class="empty-state">
                <i data-lucide="inbox"></i>
                <p>No listings found yet.</p>
            </div>
            @endif
        </div>
        <div class="quick-actions">
            <a href="{{ route('org.properties', ['tenant' => $tenant->id]) }}" class="quick-action">
                <i data-lucide="home"></i> View Properties
            </a>
            <a href="{{ route('org.services', ['tenant' => $tenant->id]) }}" class="quick-action">
                <i data-lucide="briefcase"></i> Manage Services
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Activity Feed</h3>
        </div>
        <div class="card-body">
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-dot success">
                        <i data-lucide="check-circle"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-title">System Verified</div>
                        <div class="timeline-desc">Tenant database initialized successfully.</div>
                        <div class="timeline-time">Just now</div>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot info">
                        <i data-lucide="info"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-title">Dashboard Active</div>
                        <div class="timeline-desc">Organization dashboard is up and running.</div>
                        <div class="timeline-time">2 hours ago</div>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot warning">
                        <i data-lucide="alert-circle"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-title">Ready to Manage</div>
                        <div class="timeline-desc">Add vendors and start listing properties.</div>
                        <div class="timeline-time">Yesterday</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

