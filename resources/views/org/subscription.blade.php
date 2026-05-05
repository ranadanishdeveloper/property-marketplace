@extends('layouts.org-dashboard')

@section('title', 'Subscription')
@section('page_title', 'Subscription & Plans')

@section('content')
@if(session('success'))
<div class="sub-alert sub-alert--success">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
    <span>{{ session('success') }}</span>
</div>
@endif

@php
$user = auth()->user();
$ownedOrgsCount = $user->ownedTenants()->count();
$maxOrgs = $user->max_organizations;
@endphp

<div class="sub-page">
    <div class="sub-hero">
        <div class="sub-hero__content">
            <h1 class="sub-hero__title">Subscription & Plans</h1>
            <p class="sub-hero__text">Manage your subscription and choose the plan that fits your needs</p>
        </div>
        <div class="sub-hero__graphic">
            <svg viewBox="0 0 200 120" fill="none">
                <rect x="20" y="30" width="160" height="60" rx="12" fill="url(#grad1)"/>
                <rect x="35" y="45" width="80" height="8" rx="4" fill="rgba(255,255,255,0.5)"/>
                <rect x="35" y="60" width="60" height="6" rx="3" fill="rgba(255,255,255,0.3)"/>
                <circle cx="150" cy="60" r="20" fill="rgba(255,255,255,0.15)"/>
                <path d="M142 60L148 66L158 54" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <defs>
                    <linearGradient id="grad1" x1="20" y1="30" x2="180" y2="90" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#2C3947"/>
                        <stop offset="0.5" stop-color="#547A95"/>
                        <stop offset="1" stop-color="#C2A56D"/>
                    </linearGradient>
                </defs>
            </svg>
        </div>
    </div>

    <div class="sub-grid">
        <div class="sub-sidebar">
            <div class="sub-card sub-current-plan">
                <div class="sub-card__header">
                    <span class="sub-card__badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                        Current Plan
                    </span>
                    <h2 class="sub-current-plan__name">{{ $currentPackage->name }}</h2>
                </div>
                <div class="sub-current-plan__price">
                    <span class="sub-current-plan__amount">AED {{ number_format($currentPackage->price, 0) }}</span>
                    <span class="sub-current-plan__period">/month</span>
                </div>
                <div class="sub-current-plan__usage">
                    <div class="sub-usage-bar">
                        <div class="sub-usage-bar__fill" style="width: {{ ($ownedOrgsCount / $maxOrgs) * 100 }}%"></div>
                    </div>
                    <span class="sub-usage-text">{{ $ownedOrgsCount }} of {{ $maxOrgs }} organizations</span>
                </div>
            </div>

            <div class="sub-card">
                <h3 class="sub-card__title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    Subscription Details
                </h3>
                <div class="sub-details">
                    <div class="sub-detail">
                        <span class="sub-detail__label">Status</span>
                        <span class="sub-detail__value sub-detail__value--active">
                            <span class="sub-status-dot"></span>
                            Active
                        </span>
                    </div>
                    <div class="sub-detail">
                        <span class="sub-detail__label">Next Billing</span>
                        <span class="sub-detail__value">{{ \Carbon\Carbon::parse($tenant->subscription_ends_at)->format('M d, Y') }}</span>
                    </div>
                    <div class="sub-detail">
                        <span class="sub-detail__label">Billing Cycle</span>
                        <span class="sub-detail__value">Monthly</span>
                    </div>
                    <div class="sub-detail">
                        <span class="sub-detail__label">Payment Method</span>
                        <span class="sub-detail__value">Credit Card</span>
                    </div>
                </div>
                <a href="{{ route('org.billing', ['tenant' => $tenant->id]) }}" class="sub-link">
                    <span>View Billing History</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <div class="sub-main">
            <div class="sub-plans">
                <div class="sub-plans__header">
                    <div>
                        <h2 class="sub-plans__title">Available Plans</h2>
                        <p class="sub-plans__subtitle">Select a plan to upgrade your subscription</p>
                    </div>
                    <button class="sub-btn sub-btn--primary" id="upgradeBtn" onclick="handleUpgrade()">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                        <span>Upgrade Plan</span>
                    </button>
                </div>

                <div class="sub-plans__grid">
                    @forelse($packages as $pkg)
                    @php
                        $isCurrent = $currentPackage->id == $pkg->id;
                        $planTier = strtolower($pkg->name);
                    @endphp
                    <div class="sub-plan-card {{ $isCurrent ? 'current' : '' }} tier-{{ $planTier }}" onclick="selectPackage({{ $pkg->id }})" data-id="{{ $pkg->id }}">
                        <input type="radio" name="package_id" value="{{ $pkg->id }}" id="pkg-{{ $pkg->id }}" {{ $isCurrent ? 'checked' : '' }}>
                        <div class="sub-plan-card__header">
                            <span class="sub-plan-card__name">{{ $pkg->name }}</span>
                            @if($pkg->name === 'Premium')
                            <span class="sub-plan-card__tag">Popular</span>
                            @endif
                        </div>
                        <div class="sub-plan-card__price">
                            <span class="sub-plan-card__amount">AED {{ number_format($pkg->price, 0) }}</span>
                            <span class="sub-plan-card__period">/month</span>
                        </div>
                        <div class="sub-plan-card__orgs">{{ $pkg->max_organizations }} organization{{ $pkg->max_organizations > 1 ? 's' : '' }}</div>
                        <div class="sub-plan-card__features">
                            @foreach(explode(',', $pkg->features) as $feature)
                            <div class="sub-plan-card__feature">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
                                <span>{{ trim($feature) }}</span>
                            </div>
                            @endforeach
                        </div>
                        @if($isCurrent)
                        <div class="sub-plan-card__current-badge">Current Plan</div>
                        @endif
                    </div>
                    @empty
                    <div class="sub-empty">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        <p>No plans available</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<form id="upgradeForm" action="{{ route('org.upgrade', ['tenant' => $tenant->id]) }}" data-upgrade-url="{{ route('org.upgrade', ['tenant' => $tenant->id]) }}" data-stripe-key="{{ config('stripe.public_key') }}" data-current-package="{{ $currentPackage->id }}" data-api-token="{{ $apiToken }}" method="POST"></form>

<script src="https://js.stripe.com/v3/"></script>
<script>
    let selectedPackageId = '{{ $currentPackage->id }}';
    const currentPackageId = '{{ $currentPackage->id }}';
    let stripeInstance = null;
    window.paymentProcessing = false;

    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('upgradeBtn');
        btn.disabled = true;
        btn.classList.add('disabled');
        btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span>Current Plan</span>';
        lucide.createIcons();
    });

    function selectPackage(id) {
        const clickedCard = event.currentTarget;
        
        if (id == currentPackageId) {
            return;
        }
        
        if (selectedPackageId == id && clickedCard.classList.contains('selected')) {
            clickedCard.classList.remove('selected');
            document.getElementById('pkg-' + id).checked = false;
            selectedPackageId = null;
            
            const btn = document.getElementById('upgradeBtn');
            btn.disabled = true;
            btn.classList.add('disabled');
            btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg><span>Upgrade Plan</span>';
            
            lucide.createIcons();
            return;
        }
        
        selectedPackageId = id;
        document.getElementById('pkg-' + id).checked = true;
        
        document.querySelectorAll('.sub-plan-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        clickedCard.classList.add('selected');
        
        const btn = document.getElementById('upgradeBtn');
        if (id == currentPackageId) {
            btn.disabled = true;
            btn.classList.add('disabled');
            btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span>Current Plan</span>';
        } else {
            btn.disabled = false;
            btn.classList.remove('disabled');
            btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg><span>Upgrade Plan</span>';
        }
        
        lucide.createIcons();
    }

    function handleUpgrade() {
        if (!selectedPackageId || selectedPackageId == currentPackageId || selectedPackageId === null) return;

        const btn = document.getElementById('upgradeBtn');
        btn.disabled = true;
        btn.innerHTML = '<svg class="sub-spin" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg><span>Processing...</span>';
        lucide.createIcons();

        processUpgrade(selectedPackageId);
    }

    async function processUpgrade(packageId) {
        try {
            const upgradeUrl = document.getElementById('upgradeForm').dataset.upgradeUrl;
            const apiToken = document.getElementById('upgradeForm').dataset.apiToken;
            const response = await fetch(upgradeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-Token': document.querySelector('input[name="_token"]').value,
                    'Authorization': 'Bearer ' + apiToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ package_id: packageId })
            });

            const data = await response.json();

            if (data.success && data.action === 'upgrade') {
                showPaymentModal(data.package, data.tenant, packageId);
            } else {
                location.reload();
            }
        } catch (error) {
            console.error('Error:', error);
            const btn = document.getElementById('upgradeBtn');
            btn.disabled = false;
            btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg><span>Upgrade Plan</span>';
            lucide.createIcons();
            alert('An error occurred. Please try again.');
        }
    }

    function showPaymentModal(pkg, tenant, packageId) {
        const modal = document.createElement('div');
        modal.id = 'paymentModal';
        modal.className = 'sub-modal-overlay';

        modal.innerHTML = `
            <div class="sub-modal" onclick="event.stopPropagation()">
                <button class="sub-modal__close" onclick="closePaymentModal()">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
                <div class="sub-modal__header">
                    <div class="sub-modal__icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    </div>
                    <div class="sub-modal__title-wrap">
                        <h3 class="sub-modal__title">Complete Payment</h3>
                        <p class="sub-modal__subtitle">Upgrade to ${pkg.name}</p>
                    </div>
                </div>

                <div class="sub-modal__badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Secure Payment via Stripe
                </div>

                <div class="sub-modal__summary">
                    <div class="sub-modal__row">
                        <span>Plan</span>
                        <span>${pkg.name}</span>
                    </div>
                    <div class="sub-modal__row">
                        <span>Price</span>
                        <span>AED ${pkg.price}/month</span>
                    </div>
                    <div class="sub-modal__row sub-modal__row--total">
                        <span>Total Due</span>
                        <span>AED ${pkg.price}</span>
                    </div>
                </div>

                <div class="sub-modal__secure">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#37353E" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <span>Your payment is encrypted and secure</span>
                </div>

                <div class="sub-modal__field">
                    <label>Cardholder Name</label>
                    <input type="text" id="cardholderName" placeholder="Name on card" value="{{ Auth::user()->name }}">
                </div>

                <div class="sub-modal__field">
                    <label>Card Details</label>
                    <div id="cardElement"></div>
                    <div class="sub-modal__error" id="cardErrors"></div>
                </div>

                <div class="sub-modal__footer">
                    <p>All transactions are securely processed by Stripe</p>
                </div>

                <div class="sub-modal__actions">
                    <button class="sub-modal__btn sub-modal__btn--cancel" onclick="closePaymentModal()">Cancel</button>
                    <button class="sub-modal__btn sub-modal__btn--pay" id="payBtn" onclick="processPayment(${packageId},'${tenant.id}',${pkg.price})">
                        <span id="payBtnText">Pay AED ${pkg.price}</span>
                    </button>
                </div>
            </div>
        `;

        modal.onclick = function(e) {
            if (e.target === modal && !window.paymentProcessing) {
                closePaymentModal();
            }
        };

        document.body.appendChild(modal);
        lucide.createIcons();

        if (!stripeInstance) {
            stripeInstance = Stripe(document.getElementById('upgradeForm').dataset.stripeKey);
        }
        const elements = stripeInstance.elements();
        const card = elements.create('card', {
            style: {
                base: {
                    fontSize: '15px',
                    color: '#1e293b',
                    '::placeholder': { color: '#94a3b8' }
                },
                invalid: { color: '#dc2626' }
            }
        });
        card.mount('#cardElement');

        card.on('change', (event) => {
            const errorDiv = document.getElementById('cardErrors');
            errorDiv.textContent = event.error ? event.error.message : '';
        });

        window.currentCardElement = card;
    }

    function closePaymentModal() {
        if (window.paymentProcessing) return;
        const modal = document.getElementById('paymentModal');
        if (modal) modal.remove();
        if (window.currentCardElement) {
            window.currentCardElement.unmount();
            window.currentCardElement = null;
        }
        const btn = document.getElementById('upgradeBtn');
        btn.disabled = false;
        btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg><span>Upgrade Plan</span>';
        lucide.createIcons();
    }

    function showPaymentSuccess(pkgName) {
        const modal = document.getElementById('paymentModal');
        if (!modal) return;
        
        modal.innerHTML = `
            <div class="sub-modal sub-modal--success">
                <div class="sub-success">
                    <div class="sub-success__icon">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
                    </div>
                    <h3 class="sub-success__title">Payment Successful!</h3>
                    <p class="sub-success__text">Your plan has been upgraded to <strong>${pkgName}</strong></p>
                    <button class="sub-success__btn" onclick="window.location.reload()">Continue</button>
                </div>
            </div>
        `;
        lucide.createIcons();
    }

    async function processPayment(packageId, tenantId, price) {
        window.paymentProcessing = true;
        
        const payBtn = document.getElementById('payBtn');
        const payBtnText = document.getElementById('payBtnText');
        const cardholderName = document.getElementById('cardholderName').value || '{{ Auth::user()->name }}';
        
        payBtn.disabled = true;
        payBtnText.innerHTML = '<svg class="sub-spin" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Processing...';

        if (!stripeInstance) {
            stripeInstance = Stripe(document.getElementById('upgradeForm').dataset.stripeKey);
        }

        try {
            const apiToken = document.getElementById('upgradeForm').dataset.apiToken;
            const headers = { 
                'Content-Type': 'application/json', 
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + apiToken
            };

            const response = await fetch('/api/payments/create-intent', {
                method: 'POST',
                headers,
                credentials: 'include',
                body: JSON.stringify({ package_id: packageId, tenant_name: '{{ $tenant->name }}' })
            });

            const paymentData = await response.json();
            if (!paymentData.success) throw new Error(paymentData.message);

            const { error, paymentIntent } = await stripeInstance.confirmCardPayment(paymentData.client_secret, {
                payment_method: {
                    card: window.currentCardElement,
                    billing_details: { name: cardholderName }
                }
            });

            if (error) {
                document.getElementById('cardErrors').textContent = error.message;
                payBtn.disabled = false;
                payBtnText.innerHTML = 'Pay AED ' + price;
                window.paymentProcessing = false;
                return;
            }

            if (paymentIntent.status === 'succeeded') {
                const confirmResponse = await fetch('/api/payments/confirm-upgrade/{{ $tenant->id }}', {
                    method: 'POST',
                    headers,
                    credentials: 'include',
                    body: JSON.stringify({ subscription_id: paymentData.subscription_id, package_id: packageId })
                });

                const confirmData = await confirmResponse.json();

                if (confirmData.success) {
                    showPaymentSuccess(confirmData.package?.name || 'Pro');
                } else {
                    throw new Error(confirmData.message);
                }
            }
        } catch (error) {
            console.error('Payment error:', error);
            document.getElementById('cardErrors').textContent = error.message || 'Payment failed. Please try again.';
            payBtn.disabled = false;
            payBtnText.innerHTML = 'Try Again';
            window.paymentProcessing = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('upgradeBtn');
        btn.disabled = true;
        btn.classList.add('disabled');
        btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg><span>Current Plan</span>';
        lucide.createIcons();
    });
</script>
@endsection