@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <h1 class="text-3xl font-bold mb-8">Subscribe to {{ $package->name }}</h1>

        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4">Package Details</h2>
            <div class="space-y-2 mb-6">
                <p class="text-gray-600"><strong>Plan:</strong> {{ $package->name }}</p>
                <p class="text-gray-600"><strong>Price:</strong> ${{ number_format($package->price, 2) }}/month</p>
                <p class="text-gray-600"><strong>Features:</strong> {{ $package->features ?? 'N/A' }}</p>
                <p class="text-gray-600"><strong>Max Organizations:</strong> {{ $package->max_organizations }}</p>
            </div>
        </div>

        <form id="checkout-form" class="bg-white rounded-lg shadow p-6">
            @csrf
            <input type="hidden" name="package_id" value="{{ $package->id }}">
            
            <div class="mb-6">
                <label for="tenant_name" class="block text-sm font-medium text-gray-700 mb-2">
                    Organization Name *
                </label>
                <input 
                    type="text" 
                    id="tenant_name" 
                    name="tenant_name"
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    placeholder="Enter your organization name"
                >
                <small class="text-gray-500">This will be the name of your organization in the system</small>
            </div>

            <div class="mb-6">
                <label for="domain" class="block text-sm font-medium text-gray-700 mb-2">
                    Domain Name (Optional)
                </label>
                <div class="flex gap-2">
                    <input 
                        type="text" 
                        id="domain" 
                        name="domain"
                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="subdomain"
                    >
                    <span class="py-2 px-3 bg-gray-100 rounded-lg">
                        .{{ config('tenancy.domain', 'app.local') }}
                    </span>
                </div>
                <small class="text-gray-500">Leave empty for auto-generated subdomain</small>
            </div>

            <!-- Stripe Card Element -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Payment Method *
                </label>
                <div id="card-element" class="relative block w-full px-4 py-3 border border-gray-300 rounded-lg bg-white text-gray-900"></div>
                <div id="card-errors" class="text-red-600 mt-2 text-sm"></div>
            </div>

            <!-- Billing Information -->
            <div class="grid grid-cols-2 gap-4 mb-6">
                <div>
                    <label for="card_holder_name" class="block text-sm font-medium text-gray-700 mb-2">
                        Cardholder Name *
                    </label>
                    <input 
                        type="text" 
                        id="card_holder_name"
                        required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Full name"
                    >
                </div>
                <div>
                    <label for="card_holder_email" class="block text-sm font-medium text-gray-700 mb-2">
                        Email *
                    </label>
                    <input 
                        type="email" 
                        id="card_holder_email"
                        required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Email address"
                        value="{{ auth()->user()->email }}"
                    >
                </div>
            </div>

            <!-- Summary -->
            <div class="bg-gray-50 p-4 rounded-lg mb-6">
                <div class="flex justify-between mb-2">
                    <span class="text-gray-600">Monthly subscription:</span>
                    <span class="font-semibold">${{ number_format($package->price, 2) }}</span>
                </div>
                <div class="border-t border-gray-200 pt-2">
                    <div class="flex justify-between">
                        <span class="font-medium">Total</span>
                        <span class="font-bold text-lg">${{ number_format($package->price, 2) }}/month</span>
                    </div>
                </div>
            </div>

            <!-- Terms -->
            <div class="mb-6">
                <label class="flex items-center">
                    <input 
                        type="checkbox" 
                        name="agree_terms"
                        required
                        class="w-4 h-4 text-blue-600 rounded focus:ring-2 focus:ring-blue-500"
                    >
                    <span class="ml-2 text-sm text-gray-700">
                        I agree to the terms and conditions and recurring monthly billing
                    </span>
                </label>
            </div>

            <!-- Loading State -->
            <div id="loading-overlay" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                <div class="bg-white p-4 rounded-lg">
                    <div class="flex items-center gap-3">
                        <div class="animate-spin">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <span class="text-sm font-medium">Processing payment...</span>
                    </div>
                </div>
            </div>

            <button 
                type="submit" 
                id="submit-btn"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-lg transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                Subscribe Now - ${{ number_format($package->price, 2) }}/month
            </button>

            <p class="text-xs text-gray-500 text-center mt-4">
                Your subscription will renew automatically each month. You can cancel anytime.
            </p>
        </form>

        <!-- Success Message -->
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                <p class="text-green-800">{{ session('success') }}</p>
            </div>
        @endif

        <!-- Error Message -->
        @if($errors->any())
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                @foreach($errors->all() as $error)
                    <p class="text-red-800">{{ $error }}</p>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- Load Stripe.js -->
<script src="https://js.stripe.com/v3/"></script>

<script>
    const stripe = Stripe('{{ config("stripe.public_key") }}');
    const elements = stripe.elements();
    const cardElement = elements.create('card');

    cardElement.mount('#card-element');

    // Handle real-time validation errors
    cardElement.on('change', function (event) {
        const displayError = document.getElementById('card-errors');
        if (event.error) {
            displayError.textContent = event.error.message;
        } else {
            displayError.textContent = '';
        }
    });

    // Handle form submission
    document.getElementById('checkout-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        const submitBtn = document.getElementById('submit-btn');
        const loadingOverlay = document.getElementById('loading-overlay');
        const tenantName = document.getElementById('tenant_name').value;
        const domain = document.getElementById('domain').value;
        const packageId = document.querySelector('input[name="package_id"]').value;

        if (!tenantName) {
            alert('Please enter an organization name');
            return;
        }

        submitBtn.disabled = true;
        loadingOverlay.classList.remove('hidden');

        try {
            // Step 1: Create payment intent on the server
            const intentsResponse = await fetch('/api/payments/create-intent', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                },
                body: JSON.stringify({
                    package_id: packageId,
                    tenant_name: tenantName,
                    domain: domain,
                }),
            });

            const intentData = await intentsResponse.json();

            if (!intentData.success) {
                throw new Error(intentData.message || 'Failed to create payment intent');
            }

            // Step 2: Confirm the card payment with Stripe
            const { error, paymentIntent } = await stripe.confirmCardPayment(
                intentData.client_secret,
                {
                    payment_method: {
                        card: cardElement,
                        billing_details: {
                            name: document.getElementById('card_holder_name').value,
                            email: document.getElementById('card_holder_email').value,
                        }
                    }
                }
            );

            if (error) {
                throw new Error(error.message);
            }

            // Step 3: Confirm payment on the server
            const confirmResponse = await fetch('/api/payments/confirm', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                },
                body: JSON.stringify({
                    subscription_id: intentData.subscription_id,
                    package_id: packageId,
                    tenant_name: tenantName,
                    domain: domain,
                }),
            });

            const confirmData = await confirmResponse.json();

            if (!confirmData.success) {
                throw new Error(confirmData.message || 'Failed to confirm payment');
            }

            // Success!
            alert('Payment successful! Your organization has been created.');
            window.location.href = '/dashboard';
        } catch (error) {
            console.error('Payment error:', error);
            document.getElementById('card-errors').textContent = error.message;
        } finally {
            submitBtn.disabled = false;
            loadingOverlay.classList.add('hidden');
        }
    });
</script>
@endsection
