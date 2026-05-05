@extends('layouts.org-dashboard')

@section('title', 'Billing')
@section('page_title', 'Billing & Payment Details')

@section('content')
@php
$user = auth()->user();
$ownedOrgsCount = $user->ownedTenants()->count();
$maxOrgs = $user->max_organizations;
@endphp

@if(session('success'))
<div class="billing-alert billing-alert--success">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
    <span>{{ session('success') }}</span>
</div>
@endif

<div class="billing-page">
    <div class="billing-hero">
        <div class="billing-hero__content">
            <h1 class="billing-hero__title">Billing & Payments</h1>
            <p class="billing-hero__text">Manage your subscription, payment methods, and view billing history</p>
        </div>
        <div class="billing-hero__graphic">
            <svg viewBox="0 0 200 120" fill="none">
                <rect x="20" y="30" width="160" height="60" rx="12" fill="url(#billingGrad)"/>
                <rect x="35" y="45" width="80" height="8" rx="4" fill="rgba(255,255,255,0.5)"/>
                <rect x="35" y="60" width="60" height="6" rx="3" fill="rgba(255,255,255,0.3)"/>
                <circle cx="150" cy="60" r="20" fill="rgba(255,255,255,0.15)"/>
                <path d="M142 60L148 66L158 54" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <defs>
                    <linearGradient id="billingGrad" x1="20" y1="30" x2="180" y2="90" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#37353E"/>
                        <stop offset="0.5" stop-color="#44444E"/>
                        <stop offset="1" stop-color="#715A5A"/>
                    </linearGradient>
                </defs>
            </svg>
        </div>
    </div>

    <div class="billing-grid">
        <div class="billing-sidebar">
            <div class="billing-card billing-current-plan">
                <div class="billing-card__header">
                    <span class="billing-card__badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                        Current Plan
                    </span>
                    <h2 class="billing-current-plan__name">{{ $currentPackage->name }}</h2>
                </div>
                <div class="billing-current-plan__price">
                    <span class="billing-current-plan__amount">AED {{ number_format($currentPackage->price, 0) }}</span>
                    <span class="billing-current-plan__period">/month</span>
                </div>
                <div class="billing-current-plan__usage">
                    <div class="billing-usage-bar">
                        <div class="billing-usage-bar__fill" style="width: {{ ($ownedOrgsCount / $maxOrgs) * 100 }}%"></div>
                    </div>
                    <span class="billing-usage-text">{{ $ownedOrgsCount }} of {{ $maxOrgs }} organizations</span>
                </div>
                <a href="{{ route('org.subscription', ['tenant' => $tenant->id]) }}" class="billing-change-plan">
                    <span>Change Plan</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="billing-card">
                <h3 class="billing-card__title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    Billing Details
                </h3>
                <div class="billing-details">
                    <div class="billing-detail">
                        <span class="billing-detail__label">Organizations</span>
                        <span class="billing-detail__value">{{ $ownedOrgsCount }} / {{ $maxOrgs }}</span>
                    </div>
                    <div class="billing-detail">
                        <span class="billing-detail__label">Status</span>
                        <span class="billing-detail__value billing-detail__value--active">
                            <span class="billing-status-dot"></span>
                            Active
                        </span>
                    </div>
                    <div class="billing-detail">
                        <span class="billing-detail__label">Next Billing</span>
                        <span class="billing-detail__value">{{ \Carbon\Carbon::parse($tenant->subscription_ends_at)->format('M d, Y') }}</span>
                    </div>
                    <div class="billing-detail">
                        <span class="billing-detail__label">Billing Cycle</span>
                        <span class="billing-detail__value">Monthly</span>
                    </div>
                </div>
            </div>

            <div class="billing-card">
                <h3 class="billing-card__title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/></svg>
                    Payment Method
                </h3>
                <div class="billing-payment-card">
                    <div class="billing-payment-card__icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#37353E" stroke-width="1.5">
                            <rect x="1" y="4" width="22" height="16" rx="2"/>
                            <line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                    </div>
                    <div class="billing-payment-card__info">
                        <span class="billing-payment-card__number">•••• •••• •••• 4242</span>
                        <span class="billing-payment-card__expiry">Expires 12/28</span>
                    </div>
                    <span class="billing-payment-card__badge">Default</span>
                </div>
                <button class="billing-update-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15"/></svg>
                    Update Payment Method
                </button>
            </div>
        </div>

        <div class="billing-main">
            <div class="billing-history">
                <div class="billing-history__header">
                    <div>
                        <h2 class="billing-history__title">Billing History</h2>
                        <p class="billing-history__subtitle">View your past payments and invoices</p>
                    </div>
                    <div class="billing-history__controls">
                        <div class="billing-search">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                            <input type="text" id="billingSearch" placeholder="Search transactions...">
                        </div>
                    </div>
                </div>

                <div class="billing-table-wrapper">
                    <table class="billing-table" id="billingTable">
                        <thead>
                            <tr>
                                <th>Package</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Transaction ID</th>
                                <th>Period</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="billingTableBody">
                            @forelse($billingHistories as $history)
                            <tr data-package="{{ strtolower($history->package->name ?? '') }}" data-transaction="{{ strtolower($history->stripe_payment_intent_id ?? $history->transaction_id ?? '') }}">
                                <td><strong>{{ $history->package->name ?? 'Plan' }}</strong></td>
                                <td class="billing-amount">AED {{ number_format($history->amount, 0) }}</td>
                                <td>
                                    <span class="billing-status billing-status--{{ $history->status }}">
                                        {{ ucfirst($history->status) }}
                                    </span>
                                </td>
                                <td class="billing-transaction">
                                    {{ $history->stripe_payment_intent_id ? Str::limit($history->stripe_payment_intent_id, 12) : '-' }}
                                </td>
                                <td>
                                    @if($history->billing_start_date && $history->billing_end_date)
                                    {{ \Carbon\Carbon::parse($history->billing_start_date)->format('M d') }} - {{ \Carbon\Carbon::parse($history->billing_end_date)->format('M d, Y') }}
                                    @else
                                    -
                                    @endif
                                </td>
                                <td>{{ $history->created_at->format('M d, Y h:i A') }}</td>
                            </tr>
                            @empty
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($billingHistories->isEmpty())
                <div class="billing-empty" id="emptyTable">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10 9 9 9 8 9"/>
                    </svg>
                    <p>No billing history found</p>
                    <span>Your billing records will appear here once you make a payment.</span>
                </div>
                @endif

                <div class="billing-pagination" id="tableFooter">
                    <div class="billing-pagination__info" id="tableInfo">
                        @if($billingHistories->count() > 0)
                        Showing 1 to {{ $billingHistories->count() }} of {{ $billingHistories->count() }} entries
                        @else
                        Showing 0 to 0 of 0 entries
                        @endif
                    </div>
                    <div class="billing-pagination__controls">
                        <button class="billing-pagination__btn" id="prevBtn" disabled>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
                            Previous
                        </button>
                        <button class="billing-pagination__btn" id="nextBtn" {{ $billingHistories->count() <= 10 ? 'disabled' : '' }}>
                            Next
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const billingHistories = {!! json_encode($billingHistories->toArray()) !!};
    
    if (billingHistories.length === 0) {
        const emptyTable = document.getElementById('emptyTable');
        if (emptyTable) emptyTable.style.display = 'flex';
        return;
    }

    const tableBody = document.getElementById('billingTableBody');
    const searchInput = document.getElementById('billingSearch');
    const tableFooter = document.getElementById('tableFooter');
    const tableInfo = document.getElementById('tableInfo');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');

    let currentPage = 1;
    let entriesPerPage = 10;
    let filteredData = [...billingHistories];

    function renderTable() {
        const start = (currentPage - 1) * entriesPerPage;
        const end = start + entriesPerPage;
        const pageData = filteredData.slice(start, end);

        if (pageData.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="6" class="billing-empty-row">No data available</td></tr>';
        } else {
            tableBody.innerHTML = pageData.map(history => `
                <tr>
                    <td><strong>${history.package?.name || 'Plan'}</strong></td>
                    <td class="billing-amount">AED ${parseFloat(history.amount || 0).toLocaleString()}</td>
                    <td><span class="billing-status billing-status--${history.status}">${history.status.charAt(0).toUpperCase() + history.status.slice(1)}</span></td>
                    <td class="billing-transaction">${history.stripe_payment_intent_id ? history.stripe_payment_intent_id.substring(0, 12) + '...' : '-'}</td>
                    <td>${history.billing_start_date && history.billing_end_date ? 
                        new Date(history.billing_start_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric'}) + ' - ' + 
                        new Date(history.billing_end_date).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'}) : '-'}</td>
                    <td>${new Date(history.created_at).toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit'})}</td>
                </tr>
            `).join('');
        }

        const total = filteredData.length;
        const showing = total > 0 ? start + 1 : 0;
        const to = Math.min(end, total);
        tableInfo.textContent = `Showing ${showing} to ${to} of ${total} entries`;

        prevBtn.disabled = currentPage === 1;
        nextBtn.disabled = end >= total;

        tableFooter.style.display = 'flex';
    }

    function filterData() {
        const search = searchInput.value.toLowerCase();
        filteredData = billingHistories.filter(item => {
            const pkgName = (item.package?.name || '').toLowerCase();
            const transactionId = (item.stripe_payment_intent_id || item.transaction_id || '').toLowerCase();
            return pkgName.includes(search) || transactionId.includes(search);
        });
        currentPage = 1;
        renderTable();
    }

    searchInput.addEventListener('input', filterData);

    prevBtn.addEventListener('click', function() {
        if (currentPage > 1) {
            currentPage--;
            renderTable();
        }
    });

    nextBtn.addEventListener('click', function() {
        const total = filteredData.length;
        if (currentPage * entriesPerPage < total) {
            currentPage++;
            renderTable();
        }
    });

    renderTable();
    lucide.createIcons();
});
</script>
@endsection