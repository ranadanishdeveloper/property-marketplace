@php
$displayName = $seller->company_name ?: $seller->user->name;
$profileInitials = \Illuminate\Support\Str::of($displayName)
->explode(' ')
->filter()
->take(2)
->map(fn ($part) => strtoupper(substr($part, 0, 1)))
->implode('');
@endphp

@extends('layouts.tenant-dashboard')

@section('title', 'Seller Plans & Pricing')
@section('role_label', 'Seller')
@section('tenant_summary', 'Upgrade your plan')
@section('hero_eyebrow', 'Subscription')
@section('hero_title', 'Choose Your Plan')
@section('hero_description', 'Select the perfect plan to grow your property business. Upgrade anytime as your needs change.')

@section('sidebar_nav')
@include('seller.partials.sidebar')
@endsection

@section('hero_actions')
<a class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-sm font-semibold rounded-lg border border-white/20 backdrop-blur transition-all" href="{{ route('seller.dashboard', ['tenant' => $tenantId]) }}">
    <i data-lucide="arrow-left" class="w-4 h-4 inline mr-2"></i> Back to Dashboard
</a>
@endsection

<style>
    .plan-card {
        background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
    }

    .plan-card:hover {
        transform: translateY(-4px);
    }

    .plan-card.popular {
        border-color: #3b82f6;
        box-shadow: 0 20px 40px -12px rgba(59, 130, 246, 0.25);
    }

    .popular-badge {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    }

    .feature-icon {
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    }

    /* Modal Styles */
    .modal-backdrop {
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.6) 0%, rgba(15, 23, 42, 0.9) 100%);
        backdrop-filter: blur(12px);
    }

    .modal-content {
        animation: modalSlideIn 0.3s ease-out;
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: scale(0.95) translateY(10px);
        }

        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    .loader {
        border-color: #3b82f6;
        border-bottom-color: transparent;
    }

    .stripe-element {
        background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
    }

    .stripe-element:focus-within {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .success-checkmark {
        animation: checkmarkPop 0.4s ease-out;
    }

    @keyframes checkmarkPop {
        0% {
            transform: scale(0);
        }

        50% {
            transform: scale(1.2);
        }

        100% {
            transform: scale(1);
        }
    }
</style>

@section('content')
@if($activeSubscription)
<div class="relative overflow-hidden bg-gradient-to-r from-emerald-500 to-teal-600 rounded-2xl p-6 mb-8 shadow-lg">
    <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -mr-16 -mt-16"></div>
    <div class="absolute bottom-0 left-0 w-24 h-24 bg-white/5 rounded-full -ml-12 -mb-12"></div>
    <div class="relative flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-white/20 rounded-2xl flex items-center justify-center backdrop-blur">
                <i data-lucide="check-circle" class="w-7 h-7 text-white"></i>
            </div>
            <div>
                <p class="text-emerald-100 text-sm font-medium">Current Plan</p>
                <h3 class="text-white text-xl font-bold">{{ $activeSubscription->package->name }}</h3>
                <p class="text-emerald-200 text-sm mt-1">
                    @if($activeSubscription->expires_at)
                    Valid until {{ $activeSubscription->expires_at->format('F d, Y') }}
                    @else
                    Unlimited access
                    @endif
                </p>
            </div>
        </div>
        <span class="px-4 py-2 bg-white/20 backdrop-blur text-white text-sm font-semibold rounded-full">Active</span>
    </div>
</div>
@endif

<div class="mb-8 text-center">
    <h2 class="text-2xl font-bold text-gray-900">Flexible Pricing for Every Stage</h2>
    <p class="text-gray-500 mt-2">Start free, upgrade when you're ready to scale</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="upgradeForm"
    data-api-token="{{ $apiToken }}"
    data-tenant-id="{{ $tenantId }}"
    data-stripe-key="{{ config('services.stripe.key') }}">

    @foreach($packages as $index => $package)
    @php
    $isCurrent = ($activeSubscription && $activeSubscription->marketplace_package_id === $package->id)
    || (!$activeSubscription && $package->price == 0);
    $isPopular = $package->price > 0 && $index === 1;
    $features = is_array($package->features) ? $package->features : json_decode($package->features, true) ?? [];
    @endphp

    <div class="relative bg-white rounded-2xl border-2 p-6 shadow-sm transition-all duration-300 hover:shadow-xl {{ $isCurrent ? 'border-blue-500 ring-4 ring-blue-500/10' : ($isPopular ? 'border-blue-400' : 'border-gray-100') }} {{ $isPopular ? 'plan-card popular' : 'plan-card' }}">
        @if($isPopular && !$isCurrent)
        <div class="absolute -top-4 left-1/2 -translate-x-1/2">
            <span class="popular-badge px-4 py-1.5 text-white text-xs font-bold rounded-full shadow-lg">Most Popular</span>
        </div>
        @endif

        @if($isCurrent)
        <div class="absolute -top-3 left-6">
            <span class="px-3 py-1 bg-blue-600 text-white text-xs font-bold rounded-full shadow-lg">Current Plan</span>
        </div>
        @endif

        <div class="text-center mb-6">
            <h3 class="text-lg font-bold text-gray-900 mb-2">{{ $package->name }}</h3>
            <div class="flex items-baseline justify-center gap-1">
                <span class="text-4xl font-bold text-gray-900">AED</span>
                <span class="text-5xl font-extrabold text-gray-900">{{ number_format($package->price, 0) }}</span>
                <span class="text-gray-500">/{{ $package->price == 0 ? 'forever' : 'year' }}</span>
            </div>
            @if($package->price > 0)
            <p class="text-sm text-gray-400 mt-2">Billed annually</p>
            @endif
        </div>

        <div class="space-y-4 mb-6">
            @foreach($features as $feature)
            <div class="flex items-start gap-3">
                <div class="feature-icon w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                    <i data-lucide="check" class="w-3.5 h-3.5 text-blue-600"></i>
                </div>
                <span class="text-sm text-gray-600">{{ $feature }}</span>
            </div>
            @endforeach
        </div>

        <button class="w-full py-3.5 px-4 rounded-xl font-semibold transition-all duration-200 {{ $isCurrent 
                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed' 
                    : ($isPopular 
                        ? 'bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white shadow-lg shadow-blue-600/25 hover:shadow-xl' 
                        : 'bg-gray-900 hover:bg-gray-800 text-white shadow-lg') }}"
            {{ $isCurrent ? 'disabled' : '' }}
            onclick="handleUpgrade({{ $package->id }}, '{{ $package->name }}', {{ $package->price }})">
            @if($isCurrent)
            <i data-lucide="check-circle" class="w-5 h-5 inline mr-2"></i> Current Plan
            @else
            <i data-lucide="{{ $package->price == 0 ? 'rocket' : 'zap' }}" class="w-5 h-5 inline mr-2"></i>
            {{ $package->price == 0 ? 'Get Started Free' : 'Upgrade Now' }}
            @endif
        </button>
    </div>
    @endforeach
</div>

<div class="mt-12 text-center">
    <p class="text-sm text-gray-500">Need help choosing? <a href="#" class="text-blue-600 hover:underline font-medium">Contact our team</a></p>
</div>

<!-- Payment Modal -->
<script src="https://js.stripe.com/v3/"></script>
<script>
    let stripeInstance = null;
    let cardElement = null;

    function createModalContent(type, data = {}) {
        if (type === 'payment') {
            const {
                packageName,
                price
            } = data;
            return `
                    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop" onclick="closeModal()">
                        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" onclick="event.stopPropagation()">
                            <div class="bg-gradient-to-br from-blue-600 to-blue-800 p-6 text-center">
                                <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                    <i data-lucide="shield-check" class="w-8 h-8 text-white"></i>
                                </div>
                                <h2 class="text-2xl font-bold text-white">Complete Your Upgrade</h2>
                                <p class="text-blue-100 mt-2">You're upgrading to ${packageName}</p>
                            </div>
                            
                            <div class="p-6">
                                <div class="bg-gray-50 rounded-xl p-4 mb-6">
                                    <div class="flex justify-between mb-2">
                                        <span class="text-gray-500">Plan</span>
                                        <span class="font-semibold text-gray-900">${packageName}</span>
                                    </div>
                                    <div class="flex justify-between mb-2">
                                        <span class="text-gray-500">Billing</span>
                                        <span class="font-semibold text-gray-900">Annual</span>
                                    </div>
                                    <div class="border-t border-gray-200 mt-3 pt-3 flex justify-between">
                                        <span class="font-semibold text-gray-700">Total</span>
                                        <span class="text-2xl font-bold text-blue-600">AED ${price}</span>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Card Details</label>
                                    <div class="stripe-element border-2 border-gray-200 rounded-xl p-4 transition-all">
                                        <div id="card-element"></div>
                                    </div>
                                    <p id="card-errors" class="text-red-500 text-sm mt-2 min-h-[20px]"></p>
                                </div>

                                <div class="flex gap-3">
                                    <button onclick="closeModal()" class="flex-1 py-3 px-4 border-2 border-gray-200 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                                    <button id="pay-btn" onclick="submitPayment(${data.packageId}, ${price})" class="flex-1 py-3 px-4 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg shadow-blue-600/25">
                                        <span id="pay-btn-text">Pay AED ${price}</span>
                                    </button>
                                </div>

                                <div class="mt-4 flex items-center justify-center gap-2 text-gray-400 text-sm">
                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                    <span>Secured by Stripe</span>
                                </div>
                            </div>
                        </div>
                    </div>`;
        } else if (type === 'success') {
            return `
                    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop">
                        <div class="modal-content bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden text-center p-8" onclick="event.stopPropagation()">
                            <div class="success-checkmark w-20 h-20 bg-gradient-to-br from-emerald-400 to-emerald-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                                <i data-lucide="check" class="w-10 h-10 text-white"></i>
                            </div>
                            <h2 class="text-2xl font-bold text-gray-900 mb-2">Upgrade Successful!</h2>
                            <p class="text-gray-500 mb-6">Your new plan is now active. Enjoy all the premium features!</p>
                            <button onclick="location.reload()" class="w-full py-3 px-4 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg shadow-blue-600/25">
                                Go to Dashboard
                            </button>
                        </div>
                    </div>`;
        }
    }

    async function handleUpgrade(packageId, packageName, price) {
        if (price === 0) {
            if (confirm(`Switch to ${packageName} plan?`)) {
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
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + apiToken
                },
                body: JSON.stringify({
                    package_id: packageId,
                    tenant_id: '{{ $tenantId }}',
                    role: 'seller'
                })
            });
            const data = await response.json();
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Failed to activate plan.');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An unexpected error occurred.');
        }
    }

    function showPaymentModal(packageId, packageName, price) {
        const modal = document.createElement('div');
        modal.id = 'paymentModal';
        modal.innerHTML = createModalContent('payment', {
            packageId,
            packageName,
            price
        });
        document.body.appendChild(modal);
        lucide.createIcons();

        if (!stripeInstance) {
            stripeInstance = Stripe(document.getElementById('upgradeForm').dataset.stripeKey);
        }
        const elements = stripeInstance.elements();
        cardElement = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#1f2937',
                    fontFamily: 'system-ui, sans-serif',
                    '::placeholder': {
                        color: '#9ca3af'
                    }
                },
                invalid: {
                    color: '#ef4444'
                }
            }
        });
        cardElement.mount('#card-element');
        cardElement.on('change', (event) => {
            document.getElementById('card-errors').textContent = event.error ? event.error.message : '';
        });
    }

    function closeModal() {
        const modal = document.getElementById('paymentModal');
        if (modal) modal.remove();
        cardElement = null;
    }

    async function submitPayment(packageId, price) {
        const payBtn = document.getElementById('pay-btn');
        const payBtnText = document.getElementById('pay-btn-text');
        const errorDisplay = document.getElementById('card-errors');

        payBtn.disabled = true;
        payBtnText.innerHTML = '<span class="loader inline-block w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin mr-2"></span> Processing...';

        try {
            const apiToken = document.getElementById('upgradeForm').dataset.apiToken;
            const response = await fetch('/api/marketplace-packages/purchase', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + apiToken
                },
                body: JSON.stringify({
                    package_id: packageId,
                    tenant_id: '{{ $tenantId }}',
                    role: 'seller'
                })
            });
            const data = await response.json();
            if (!data.success) throw new Error(data.message);

            const {
                error,
                paymentIntent
            } = await stripeInstance.confirmCardPayment(data.client_secret, {
                payment_method: {
                    card: cardElement,
                    billing_details: {
                        name: '{{ auth()->user()->name }}'
                    }
                }
            });

            if (error) {
                errorDisplay.textContent = error.message;
                payBtn.disabled = false;
                payBtnText.textContent = `Pay AED ${price}`;
            } else if (paymentIntent.status === 'succeeded') {
                const confirmRes = await fetch('/api/marketplace-packages/confirm', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + apiToken
                    },
                    body: JSON.stringify({
                        payment_intent_id: paymentIntent.id,
                        subscription_id: data.subscription_id
                    })
                });
                const confirmData = await confirmRes.json();
                if (confirmData.success) {
                    const modal = document.getElementById('paymentModal');
                    modal.innerHTML = createModalContent('success');
                    lucide.createIcons();
                } else {
                    alert('Payment succeeded but confirmation failed.');
                    location.reload();
                }
            }
        } catch (error) {
            errorDisplay.textContent = error.message || 'An unexpected error occurred.';
            payBtn.disabled = false;
            payBtnText.textContent = `Pay AED ${price}`;
        }
    }
</script>
@endsection