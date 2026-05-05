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

@section('title', 'Plans & Subscription - Vendor')
@section('role_label', 'Vendor')
@section('tenant_summary', 'Manage your plan')
@section('hero_eyebrow', 'Subscription')
@section('hero_title', 'Vendor Plans')
@section('hero_description', 'Boost your business visibility with premium plans.')

@section('sidebar_nav')
    @include('vendor.partials.sidebar')
@endsection

@section('hero_actions')
    <a class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg border border-gray-200 hover:border-gray-300 transition-all" href="{{ route('vendor.dashboard', ['tenant' => $tenantId]) }}">
        Dashboard
    </a>
@endsection

@section('content')
@if($activeSubscription)
<div class="bg-emerald-50 border border-emerald-200 rounded-xl p-5 mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-gray-900">Current Plan: <span class="text-emerald-600">{{ $activeSubscription->package->name }}</span></h3>
            <p class="text-sm text-gray-600 mt-1">Active until {{ $activeSubscription->expires_at->format('M d, Y') }}</p>
        </div>
        <span class="px-3 py-1.5 bg-emerald-100 text-emerald-700 text-sm font-semibold rounded-full">Active</span>
    </div>
</div>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="upgradeForm" 
     data-api-token="{{ $apiToken }}" 
     data-tenant-id="{{ $tenantId }}"
     data-stripe-key="{{ config('services.stripe.key') }}">
    
    @foreach($packages as $package)
        @php
            $isCurrent = ($activeSubscription && $activeSubscription->marketplace_package_id === $package->id) 
                      || (!$activeSubscription && $package->price == 0);
        @endphp
        <div class="bg-white rounded-2xl border-2 p-6 shadow-sm transition-all hover:shadow-lg {{ $isCurrent ? 'border-blue-500 bg-blue-50/30' : 'border-gray-200' }}">
            @if($isCurrent)
                <span class="inline-block px-3 py-1 bg-blue-600 text-white text-xs font-semibold rounded-full mb-4">Current Plan</span>
            @endif
            
            <h2 class="text-xl font-bold text-gray-900 mb-2">{{ $package->name }}</h2>
            <div class="flex items-baseline gap-1 mb-4">
                <span class="text-3xl font-bold text-gray-900">AED {{ number_format($package->price, 0) }}</span>
                <span class="text-gray-500 text-sm">/{{ $package->price == 0 ? 'month' : 'year' }}</span>
            </div>
            
            <ul class="space-y-3 mb-6">
                @php $features = is_array($package->features) ? $package->features : json_decode($package->features, true) ?? []; @endphp
                @foreach($features as $feature)
                    <li class="flex items-start gap-2 text-sm text-gray-600">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 mt-0.5 flex-shrink-0"></i>
                        {{ $feature }}
                    </li>
                @endforeach
            </ul>
            
            <button class="w-full py-3 px-4 rounded-xl font-semibold transition-all {{ $isCurrent ? 'bg-gray-100 text-gray-500 cursor-default' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20' }}"
                    {{ $isCurrent ? 'disabled' : '' }}
                    onclick="handleUpgrade({{ $package->id }}, '{{ $package->name }}', {{ $package->price }})">
                @if($isCurrent)
                    <i data-lucide="check" class="w-4 h-4 inline mr-2"></i> Active
                @else
                    <i data-lucide="zap" class="w-4 h-4 inline mr-2"></i> {{ $package->price == 0 ? 'Get Started' : 'Upgrade Now' }}
                @endif
            </button>
        </div>
    @endforeach
</div>

<style>
.payment-modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; z-index: 10000; }
.modal-card { background: white; border-radius: 24px; padding: 2rem; width: 90%; max-width: 480px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); }
.payment-flow__icon-wrap { width: 56px; height: 56px; background: #2563eb; border-radius: 14px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; }
.payment-flow__summary { background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem; }
.payment-flow__summary-row { display: flex; justify-content: space-between; margin-bottom: 0.5rem; }
.payment-flow__total-row { display: flex; justify-content: space-between; border-top: 1px solid #e2e8f0; margin-top: 0.75rem; padding-top: 0.75rem; }
.payment-flow__label { color: #6b7280; }
.payment-flow__value { font-weight: 600; }
.payment-flow__amount { font-weight: 800; color: #2563eb; font-size: 1.25rem; }
#card-element { padding: 1rem; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
#card-errors { color: #ef4444; font-size: 0.85rem; margin-top: 0.5rem; min-height: 1.25rem; }
.payment-flow__actions { display: grid; grid-template-columns: 1fr 2fr; gap: 1rem; margin-top: 1.5rem; }
.payment-flow__cancel { padding: 1rem; border-radius: 12px; border: 1px solid #e2e8f0; background: white; font-weight: 600; cursor: pointer; }
.payment-flow__confirm { padding: 1rem; border-radius: 12px; border: none; background: #2563eb; color: white; font-weight: 700; cursor: pointer; }
.payment-flow__footer { text-align: center; margin-top: 1.5rem; font-size: 0.75rem; color: #9ca3af; display: flex; align-items: center; justify-content: center; gap: 0.5rem; }
.loader { width: 18px; height: 18px; border: 2px solid #FFF; border-bottom-color: transparent; border-radius: 50%; display: inline-block; animation: rotation 1s linear infinite; }
@keyframes rotation { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
.payment-success__icon-wrap { width: 80px; height: 80px; background: #dcfce7; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: #16a34a; }
.payment-success__title { text-align: center; font-size: 1.75rem; font-weight: 700; margin: 0; }
.payment-success__message { text-align: center; color: #6b7280; margin: 1rem 0 2rem; }
.payment-success__button { width: 100%; padding: 1rem; border-radius: 12px; border: none; background: #2563eb; color: white; font-weight: 700; cursor: pointer; }
</style>

<script src="https://js.stripe.com/v3/"></script>
<script>
    let stripeInstance = null;
    let cardElement = null;

    async function handleUpgrade(packageId, packageName, price) {
        if (price === 0) {
            if (confirm(`Do you want to switch to the ${packageName} plan?`)) {
                await processFreeActivation(packageId);
            }
            return;
        }
        showPaymentModal(packageId, packageName, price);
    }

    async function processFreeActivation(packageId) {
        try {
            const apiToken = document.getElementById('upgradeForm').dataset.apiToken;
            const response = await fetch('/api/marketplace-packages/purchase', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'Authorization': 'Bearer ' + apiToken },
                body: JSON.stringify({ package_id: packageId, tenant_id: '{{ $tenantId }}', role: 'vendor' })
            });
            const data = await response.json();
            if (data.success) { location.reload(); } else { alert(data.message || 'Failed to activate plan.'); }
        } catch (error) { console.error('Error:', error); alert('An unexpected error occurred.'); }
    }

    function showPaymentModal(packageId, packageName, price) {
        const modal = document.createElement('div');
        modal.id = 'paymentModal';
        modal.className = 'payment-modal-overlay';
        modal.innerHTML = `
            <div class="modal-card" onclick="event.stopPropagation()">
                <div class="text-center mb-6">
                    <div class="payment-flow__icon-wrap"><i data-lucide="shield-check" class="w-6 h-6"></i></div>
                    <h2 class="text-xl font-bold">Complete Upgrade</h2>
                    <p class="text-gray-500 mt-1">Upgrading to ${packageName}</p>
                </div>
                <div class="payment-flow__summary">
                    <div class="payment-flow__summary-row"><span class="payment-flow__label">Plan</span><span class="payment-flow__value">${packageName}</span></div>
                    <div class="payment-flow__summary-row"><span class="payment-flow__label">Billed</span><span class="payment-flow__value">Annually</span></div>
                    <div class="payment-flow__total-row"><span class="payment-flow__value">Total</span><span class="payment-flow__amount">AED ${price}</span></div>
                </div>
                <div id="payment-element-container"><div id="card-element"></div><div id="card-errors"></div></div>
                <div class="payment-flow__actions">
                    <button onclick="closeModal()" class="payment-flow__cancel">Cancel</button>
                    <button id="pay-btn" onclick="submitPayment(${packageId}, ${price})" class="payment-flow__confirm">Confirm & Pay</button>
                </div>
                <div class="payment-flow__footer"><i data-lucide="lock" class="w-3 h-3"></i> Securely processed by Stripe</div>
            </div>`;
        document.body.appendChild(modal);
        lucide.createIcons();
        if (!stripeInstance) { stripeInstance = Stripe(document.getElementById('upgradeForm').dataset.stripeKey); }
        const elements = stripeInstance.elements();
        cardElement = elements.create('card', { style: { base: { fontSize: '16px', color: '#1f2937', fontFamily: '-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif', '::placeholder': { color: '#9ca3af' } } } });
        cardElement.mount('#card-element');
    }

    function closeModal() { const modal = document.getElementById('paymentModal'); if (modal) modal.remove(); cardElement = null; }

    async function submitPayment(packageId, price) {
        const payBtn = document.getElementById('pay-btn');
        const errorDisplay = document.getElementById('card-errors');
        payBtn.disabled = true; payBtn.innerHTML = '<span class="loader"></span> Processing...';
        try {
            const apiToken = document.getElementById('upgradeForm').dataset.apiToken;
            const response = await fetch('/api/marketplace-packages/purchase', {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'Authorization': 'Bearer ' + apiToken },
                body: JSON.stringify({ package_id: packageId, tenant_id: '{{ $tenantId }}', role: 'vendor' })
            });
            const data = await response.json();
            if (!data.success) throw new Error(data.message);
            const { error, paymentIntent } = await stripeInstance.confirmCardPayment(data.client_secret, { payment_method: { card: cardElement, billing_details: { name: '{{ auth()->user()->name }}' } } });
            if (error) { errorDisplay.textContent = error.message; payBtn.disabled = false; payBtn.innerHTML = 'Confirm & Pay'; }
            else if (paymentIntent.status === 'succeeded') {
                const confirmRes = await fetch('/api/marketplace-packages/confirm', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'Authorization': 'Bearer ' + apiToken }, body: JSON.stringify({ payment_intent_id: paymentIntent.id, subscription_id: data.subscription_id }) });
                const confirmData = await confirmRes.json();
                if (confirmData.success) { showSuccess(); } else { alert('Payment succeeded but confirmation failed.'); location.reload(); }
            }
        } catch (error) { errorDisplay.textContent = error.message || 'An unexpected error occurred.'; payBtn.disabled = false; payBtn.innerHTML = 'Confirm & Pay'; }
    }

    function showSuccess() {
        const modal = document.getElementById('paymentModal');
        modal.innerHTML = `<div class="modal-card text-center"><div class="payment-success__icon-wrap"><i data-lucide="check-circle" class="w-10 h-10"></i></div><h2 class="payment-success__title">Success!</h2><p class="payment-success__message">Your subscription has been upgraded successfully.</p><button onclick="location.reload()" class="payment-success__button">Go to Dashboard</button></div>`;
        lucide.createIcons();
    }
</script>
@endsection