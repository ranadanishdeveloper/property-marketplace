@extends('layouts.tenant-dashboard')

@section('title', $roleLabel . ' Marketplace Subscription')
@section('role_label', $roleLabel . ' Dashboard')
@section('tenant_summary', $roleSummary)
@section('profile_initials', $profileInitials)
@section('profile_name', $profileName)
@section('profile_subtitle', $profileSubtitle)

@section('sidebar_nav')
@include($sidebarView)
@endsection

@section('content')
<div id="marketplaceSubscriptionRoot"
    data-api-token="{{ $apiToken }}"
    data-tenant-id="{{ $tenantId }}"
    data-role="{{ $role }}"
    data-stripe-key="{{ config('stripe.public_key') }}">

    <div class="max-w-6xl mx-auto">
        <div class="mb-10 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-50 text-indigo-600 text-sm font-medium mb-4">
                <i data-lucide="shield-check" class="w-4 h-4"></i>
                Marketplace Subscription
            </div>
            <h1 class="text-3xl font-bold text-slate-900">Choose Your Plan</h1>
            <p class="text-slate-500 mt-2 max-w-xl mx-auto">Select the perfect plan to grow your marketplace business. All plans include secure Stripe billing.</p>
        </div>

        @if($activeSubscription)
        <div class="mb-8 p-4 rounded-xl bg-gradient-to-r from-indigo-50 to-blue-50 border border-indigo-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-indigo-100 flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-5 h-5 text-indigo-600"></i>
                </div>
                <div>
                    <p class="text-sm text-slate-500">Current Plan</p>
                    <p class="font-semibold text-slate-900">{{ $currentPackage?->name }} <span class="text-slate-500 font-normal">· AED {{ number_format($currentPackage?->price ?? 0, 0) }}/mo</span></p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-sm">
                <span class="px-2 py-1 rounded-full text-xs font-medium {{ $activeSubscription->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                    {{ $activeSubscription->getStatusLabel() }}
                </span>
                @if($activeSubscription->ends_at)
                <span class="text-slate-500">· Renews {{ $activeSubscription->ends_at->format('M d, Y') }}</span>
                @endif
            </div>
        </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            @foreach($packages as $package)
            @php
            $isCurrent = $activeSubscription
                ? (int) $activeSubscription->package_id === (int) $package->id
                : ($currentPackage && (int) $currentPackage->id === (int) $package->id);
            $isPopular = $package->price > 0 && $package->price < 500;
            @endphp
            <div class="relative rounded-xl border-2 {{ $isCurrent ? 'border-indigo-500 bg-indigo-50/50' : ($isPopular ? 'border-indigo-200 bg-white ring-1 ring-indigo-100' : 'border-slate-200 bg-white') }} p-6 transition-all hover:shadow-lg">
                @if($isCurrent)
                <div class="absolute -top-3 left-1/2 -translate-x-1/2 px-3 py-0.5 bg-indigo-500 text-white text-xs font-semibold rounded-full flex items-center gap-1">
                    <i data-lucide="check" class="w-3 h-3"></i> Current
                </div>
                @elseif($isPopular)
                <div class="absolute -top-3 left-1/2 -translate-x-1/2 px-3 py-0.5 bg-indigo-100 text-indigo-600 text-xs font-semibold rounded-full">
                    Popular
                </div>
                @endif

                <div class="text-center mb-6">
                    <h3 class="text-lg font-bold text-slate-900">{{ $package->name }}</h3>
                    <p class="text-slate-500 text-sm mt-1 min-h-[40px]">{{ $package->description }}</p>
                </div>

                <div class="text-center mb-6">
                    <span class="text-4xl font-bold text-slate-900">AED {{ number_format($package->price, 0) }}</span>
                    <span class="text-slate-500">/month</span>
                </div>

                <div class="space-y-3 text-sm mb-6 bg-slate-50 rounded-lg p-4">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600 flex items-center gap-2">
                            <i data-lucide="building-2" class="w-4 h-4 text-slate-400"></i>
                            Properties
                        </span>
                        <span class="font-semibold text-slate-900">{{ $package->max_properties === 0 ? 'Unlimited' : $package->max_properties }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600 flex items-center gap-2">
                            <i data-lucide="wrench" class="w-4 h-4 text-slate-400"></i>
                            Services
                        </span>
                        <span class="font-semibold text-slate-900">{{ $package->max_services === 0 ? 'Unlimited' : $package->max_services }}</span>
                    </div>
                </div>

                @if(!empty($package->features))
                <ul class="space-y-2 mb-6">
                    @foreach($package->features as $feature)
                    <li class="flex items-start gap-2 text-sm text-slate-600">
                        <i data-lucide="check" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                        <span>{{ $feature }}</span>
                    </li>
                    @endforeach
                </ul>
                @endif

                <button
                    class="w-full py-3 rounded-lg font-semibold transition-all {{ $isCurrent ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-md hover:shadow-lg' }}"
                    {{ $isCurrent ? 'disabled' : '' }}
                    onclick='handleMarketplacePlanSelection({{ $package->id }}, @json($package->name), {{ (float) $package->price }})'>
                    {{ $isCurrent ? 'Current Plan' : ($package->price > 0 ? 'Subscribe' : 'Select Free') }}
                </button>
            </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-6 rounded-xl bg-white border border-slate-200">
                <h3 class="font-semibold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="help-circle" class="w-5 h-5 text-indigo-600"></i>
                    Frequently Asked Questions
                </h3>
                <div class="space-y-4">
                    <details class="group">
                        <summary class="flex justify-between items-center font-medium text-slate-700 cursor-pointer list-none">
                            <span>Can I change plans later?</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <p class="text-sm text-slate-500 mt-2">Yes, you can upgrade or downgrade your plan at any time. Changes take effect at the start of your next billing cycle.</p>
                    </details>
                    <details class="group">
                        <summary class="flex justify-between items-center font-medium text-slate-700 cursor-pointer list-none">
                            <span>What payment methods are accepted?</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <p class="text-sm text-slate-500 mt-2">We accept all major credit cards through Stripe, including Visa, Mastercard, and American Express.</p>
                    </details>
                    <details class="group">
                        <summary class="flex justify-between items-center font-medium text-slate-700 cursor-pointer list-none">
                            <span>Is my data secure?</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <p class="text-sm text-slate-500 mt-2">Yes, all payments are processed securely through Stripe. We never store your card details on our servers.</p>
                    </details>
                </div>
            </div>

            <div class="p-6 rounded-xl bg-slate-900 text-white">
                <h3 class="font-semibold mb-4 flex items-center gap-2">
                    <i data-lucide="shield" class="w-5 h-5 text-indigo-400"></i>
                    Secure Payment
                </h3>
                <p class="text-slate-400 text-sm mb-4">Your payment is secured by Stripe, a PCI Level 1 certified payment processor.</p>
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2 px-3 py-2 bg-slate-800 rounded-lg text-xs">
                        <i data-lucide="lock" class="w-4 h-4 text-emerald-400"></i>
                        <span class="text-slate-300">256-bit SSL</span>
                    </div>
                    <div class="flex items-center gap-2 px-3 py-2 bg-slate-800 rounded-lg text-xs">
                        <i data-lucide="shield-check" class="w-4 h-4 text-emerald-400"></i>
                        <span class="text-slate-300">PCI Compliant</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://js.stripe.com/v3/"></script>
<script>
    let marketplaceStripe = null;
    let marketplaceCardElement = null;

    function getMarketplaceRoot() {
        return document.getElementById('marketplaceSubscriptionRoot');
    }

    function getMarketplaceHeaders() {
        const root = getMarketplaceRoot();
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + root.dataset.apiToken,
        };
    }

    async function handleMarketplacePlanSelection(packageId, packageName, price) {
        if (price === 0) {
            if (!confirm(`Switch to ${packageName}?`)) return;
            await activateFreeMarketplacePlan(packageId);
            return;
        }
        openMarketplacePaymentModal(packageId, packageName, price);
    }

    async function activateFreeMarketplacePlan(packageId) {
        const root = getMarketplaceRoot();
        try {
            const response = await fetch('/api/marketplace-packages/purchase', {
                method: 'POST',
                headers: getMarketplaceHeaders(),
                credentials: 'include',
                body: JSON.stringify({
                    package_id: packageId,
                    tenant_id: root.dataset.tenantId,
                    role: root.dataset.role,
                }),
            });
            const data = await response.json();
            if (!data.success) throw new Error(data.message);
            window.location.reload();
        } catch (error) {
            alert(error.message || 'Failed to activate plan.');
        }
    }

    function openMarketplacePaymentModal(packageId, packageName, price) {
        const root = getMarketplaceRoot();
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-md';
        modal.id = 'marketplacePaymentModal';
        modal.innerHTML = `
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" onclick="event.stopPropagation()">
                <div class="bg-gradient-to-r from-indigo-600 to-indigo-500 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center border border-white/20">
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z" fill="currentColor"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold">Complete Your Subscription</h2>
                                <p class="text-indigo-200 text-sm">Secure payment powered by Stripe</p>
                            </div>
                        </div>
                        <button type="button" onclick="closeMarketplacePaymentModal()" class="p-2 rounded-lg hover:bg-white/20 text-white/80 hover:text-white transition-colors">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>
                
                <div class="p-6">
                    <div class="flex items-center gap-2 mb-6 p-3 rounded-lg bg-emerald-50 border border-emerald-100">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center">
                            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-emerald-800">Verified & Secure</p>
                            <p class="text-xs text-emerald-600">256-bit SSL encryption protects your data</p>
                        </div>
                    </div>

                    <div class="p-5 rounded-xl bg-slate-50 border border-slate-100 mb-6">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-4">
                            <div>
                                <p class="text-xs text-slate-500 uppercase tracking-wide font-semibold">Order Summary</p>
                                <p class="font-semibold text-slate-900 mt-1">${packageName}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-indigo-100 text-indigo-600 text-xs font-medium">Monthly</span>
                        </div>
                        <div class="flex justify-between items-center pt-2">
                            <span class="font-semibold text-slate-900">Total due today</span>
                            <span class="text-2xl font-bold text-indigo-600">AED ${price.toFixed(2)}</span>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="text-sm font-semibold text-slate-700 block mb-2">
                            <i data-lucide="credit-card" class="w-4 h-4 inline mr-1"></i>
                            Card Information
                        </label>
                        <div class="p-4 rounded-xl border-2 border-slate-200 focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-50 transition-all bg-white">
                            <div id="marketplace-card-element"></div>
                        </div>
                        <p class="text-red-500 text-xs mt-2 min-h-[1rem]" id="marketplace-card-errors"></p>
                    </div>

                    <div class="flex gap-3">
                        <button class="flex-1 py-3.5 rounded-xl font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors border border-slate-200" onclick="closeMarketplacePaymentModal()">
                            Cancel
                        </button>
                        <button class="flex-1 py-3.5 rounded-xl font-semibold text-white bg-gradient-to-r from-indigo-600 to-indigo-500 hover:from-indigo-700 hover:to-indigo-600 transition-all shadow-lg shadow-indigo-200 hover:shadow-indigo-300 flex items-center justify-center gap-2" id="marketplace-pay-button" onclick="submitMarketplacePayment(${packageId}, ${price})">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                            Pay AED ${price.toFixed(2)}
                        </button>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100">
                    <div class="flex items-center justify-center gap-6 text-slate-400">
                        <div class="flex items-center gap-2 text-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>
                            <span class="font-medium">SSL Secured</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
                            <span class="font-medium">PCI Compliant</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                            <span class="font-medium">Stripe Verified</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

        modal.addEventListener('click', closeMarketplacePaymentModal);
        document.body.appendChild(modal);
        lucide.createIcons();

        if (!marketplaceStripe) marketplaceStripe = Stripe(root.dataset.stripeKey);

        marketplaceCardElement = marketplaceStripe.elements().create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#0f172a',
                    '::placeholder': { color: '#94a3b8' }
                }
            }
        });
        marketplaceCardElement.mount('#marketplace-card-element');
        marketplaceCardElement.on('change', function(event) {
            document.getElementById('marketplace-card-errors').textContent = event.error ? event.error.message : '';
        });
    }

    function closeMarketplacePaymentModal() {
        if (marketplaceCardElement) { marketplaceCardElement.unmount(); marketplaceCardElement = null; }
        const modal = document.getElementById('marketplacePaymentModal');
        if (modal) modal.remove();
    }

    async function submitMarketplacePayment(packageId, price) {
        const root = getMarketplaceRoot();
        const payButton = document.getElementById('marketplace-pay-button');
        payButton.disabled = true;
        payButton.innerHTML = '<svg class="animate-spin w-5 h-5" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>';

        try {
            const purchaseResponse = await fetch('/api/marketplace-packages/purchase', {
                method: 'POST',
                headers: getMarketplaceHeaders(),
                credentials: 'include',
                body: JSON.stringify({ package_id: packageId, tenant_id: root.dataset.tenantId, role: root.dataset.role }),
            });
            const purchaseData = await purchaseResponse.json();
            if (!purchaseData.success) throw new Error(purchaseData.message);

            const { error, paymentIntent } = await marketplaceStripe.confirmCardPayment(purchaseData.client_secret, {
                payment_method: { card: marketplaceCardElement, billing_details: { name: @json($profileName) } }
            });
            if (error) throw new Error(error.message);

            const confirmResponse = await fetch('/api/marketplace-packages/confirm', {
                method: 'POST',
                headers: getMarketplaceHeaders(),
                credentials: 'include',
                body: JSON.stringify({ subscription_id: purchaseData.subscription_id, payment_intent_id: paymentIntent.id }),
            });
            const confirmData = await confirmResponse.json();
            if (!confirmData.success) throw new Error(confirmData.message);

            window.location.reload();
        } catch (error) {
            document.getElementById('marketplace-card-errors').textContent = error.message;
            payButton.disabled = false;
            payButton.innerHTML = '<i data-lucide="lock" class="w-4 h-4"></i> Pay AED ' + price.toFixed(2);
            lucide.createIcons();
        }
    }

    lucide.createIcons();
</script>
@endsection