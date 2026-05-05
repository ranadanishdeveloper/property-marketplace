<template>
  <div class="payment-component">
    <h2>Purchase Organization Package</h2>

    <div class="package-info" v-if="selectedPackage">
      <h3>{{ selectedPackage.name }}</h3>
      <p class="price">${{ (selectedPackage.price).toFixed(2) }} <span class="period">/month</span></p>
      <p class="description">{{ selectedPackage.features }}</p>
    </div>

    <!-- Error Alert -->
    <div v-if="error" class="alert alert-danger">
      {{ error }}
    </div>

    <!-- Success Message -->
    <div v-if="paymentSuccess" class="alert alert-success">
      <h4>Payment Successful!</h4>
      <p>Your organization has been created successfully.</p>
      <p>Redirecting to your dashboard...</p>
    </div>

    <!-- Payment Form -->
    <form @submit.prevent="submitPayment" v-if="!paymentSuccess" class="payment-form">
      <div class="form-group">
        <label for="tenant_name">Organization Name</label>
        <input
          v-model="formData.tenant_name"
          type="text"
          id="tenant_name"
          class="form-control"
          placeholder="Enter organization name"
          required
          maxlength="100"
        />
      </div>

      <div class="form-group">
        <label for="domain">Domain (Optional)</label>
        <input
          v-model="formData.domain"
          type="text"
          id="domain"
          class="form-control"
          placeholder="your-domain"
          maxlength="50"
        />
        <small class="form-text text-muted">Your domain will be: {{ formData.domain || 'your-domain' }}.{{ appDomain }}</small>
      </div>

      <!-- Stripe Card Element -->
      <div class="form-group stripe-card-group">
        <label>Card Details</label>
        <div id="card-element" class="form-control stripe-card-element"></div>
        <div id="card-errors" class="text-danger mt-2"></div>
      </div>

      <!-- Summary -->
      <div class="payment-summary">
        <div class="summary-row">
          <span>Package Price:</span>
          <span>${{ (selectedPackage?.price || 0).toFixed(2) }}/month</span>
        </div>
        <div class="summary-row">
          <small class="text-muted">* This is a recurring monthly subscription</small>
        </div>
      </div>

      <button
        type="submit"
        class="btn btn-primary btn-lg w-100"
        :disabled="isProcessing"
      >
        <span v-if="isProcessing" class="spinner-border spinner-border-sm me-2"></span>
        {{ isProcessing ? 'Processing...' : 'Subscribe Now' }}
      </button>

      <p class="text-muted mt-3 text-center">
        <small>Your payment is securely processed by Stripe</small>
      </p>
    </form>
  </div>
</template>

<script>
export default {
  name: 'OrganizationPaymentForm',

  props: {
    packageId: {
      type: Number,
      required: true,
    },
    selectedPackage: {
      type: Object,
      required: true,
    },
    appDomain: {
      type: String,
      default: 'wesilaconnect.app',
    },
  },

  data() {
    return {
      stripe: null,
      elements: null,
      cardElement: null,
      isProcessing: false,
      paymentSuccess: false,
      error: null,
      formData: {
        tenant_name: '',
        domain: '',
      },
      subscription: {
        id: null,
        clientSecret: null,
      },
    };
  },

  mounted() {
    this.initializeStripe();
  },

  methods: {
    initializeStripe() {
      // Initialize Stripe
      this.stripe = window.Stripe(import.meta.env.VITE_STRIPE_PUBLIC_KEY);

      // Create Elements instance
      this.elements = this.stripe.elements();

      // Create Card Element
      this.cardElement = this.elements.create('card', {
        style: {
          base: {
            fontSize: '16px',
            color: '#32325d',
            '::placeholder': {
              color: '#aab7c4',
            },
          },
          invalid: {
            color: '#fa755a',
          },
        },
      });

      // Mount CardElement to DOM
      this.cardElement.mount('#card-element');

      // Listen for errors
      this.cardElement.addEventListener('change', (event) => {
        const displayError = document.getElementById('card-errors');
        if (event.error) {
          displayError.textContent = event.error.message;
          this.error = event.error.message;
        } else {
          displayError.textContent = '';
          this.error = null;
        }
      });
    },

    async submitPayment() {
      if (!this.formData.tenant_name.trim()) {
        this.error = 'Organization name is required';
        return;
      }

      this.isProcessing = true;
      this.error = null;

      try {
        // Step 1: Create payment intent on backend
        const intentResponse = await fetch('/api/payments/create-intent', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${this.getAuthToken()}`,
          },
          body: JSON.stringify({
            package_id: this.packageId,
            tenant_name: this.formData.tenant_name,
            domain: this.formData.domain,
          }),
        });

        if (!intentResponse.ok) {
          throw new Error('Failed to create payment intent');
        }

        const intentData = await intentResponse.json();

        if (!intentData.success) {
          throw new Error(intentData.message || 'Payment intent creation failed');
        }

        this.subscription.id = intentData.subscription_id;
        this.subscription.clientSecret = intentData.client_secret;

        // Step 2: Confirm payment with Stripe
        const confirmResult = await this.stripe.confirmCardPayment(
          this.subscription.clientSecret,
          {
            payment_method: {
              card: this.cardElement,
              billing_details: {
                name: this.formData.tenant_name,
              },
            },
          }
        );

        if (confirmResult.error) {
          throw new Error(confirmResult.error.message);
        }

        if (confirmResult.paymentIntent.status === 'succeeded' ||
            confirmResult.paymentIntent.status === 'requires_action') {

          // Step 3: Confirm payment on backend
          const confirmResponse = await fetch('/api/payments/confirm', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Authorization': `Bearer ${this.getAuthToken()}`,
            },
            body: JSON.stringify({
              subscription_id: this.subscription.id,
              package_id: this.packageId,
              tenant_name: this.formData.tenant_name,
              domain: this.formData.domain,
            }),
          });

          const confirmData = await confirmResponse.json();

          if (!confirmData.success) {
            throw new Error(confirmData.message || 'Payment confirmation failed');
          }

          // Payment successful
          this.paymentSuccess = true;

          // Emit success event
          this.$emit('payment-success', {
            subscription_id: this.subscription.id,
            tenant: confirmData.tenant,
            subscription_status: confirmData.subscription.status,
          });

          // Redirect after 3 seconds
          setTimeout(() => {
            window.location.href = '/dashboard/organization';
          }, 3000);
        }
      } catch (err) {
        console.error('Payment error:', err);
        this.error = err.message || 'Payment processing failed. Please try again.';
      } finally {
        this.isProcessing = false;
      }
    },

    getAuthToken() {
      // Get the authentication token from localStorage or your auth store
      return localStorage.getItem('auth_token') || '';
    },
  },

  beforeUnmount() {
    if (this.cardElement) {
      this.cardElement.unmount();
    }
  },
};
</script>

<style scoped>
.payment-component {
  max-width: 500px;
  margin: 2rem auto;
  padding: 2rem;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

h2 {
  margin-bottom: 1.5rem;
  color: #333;
}

.package-info {
  background: #f8f9fa;
  padding: 1.5rem;
  border-radius: 6px;
  margin-bottom: 2rem;
}

.package-info h3 {
  margin: 0 0 0.5rem 0;
  color: #333;
}

.package-info .price {
  font-size: 1.75rem;
  font-weight: bold;
  color: #007bff;
  margin: 0.5rem 0;
}

.package-info .price .period {
  font-size: 0.875rem;
  color: #666;
}

.package-info .description {
  margin: 0.5rem 0 0 0;
  color: #666;
  font-size: 0.9rem;
}

.alert {
  padding: 1rem;
  border-radius: 6px;
  margin-bottom: 1.5rem;
}

.alert-danger {
  background-color: #f8d7da;
  border: 1px solid #f5c6cb;
  color: #721c24;
}

.alert-success {
  background-color: #d4edda;
  border: 1px solid #c3e6cb;
  color: #155724;
}

.payment-form {
  margin-top: 1.5rem;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
  color: #333;
}

.form-control {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 1rem;
  font-family: inherit;
}

.form-control:focus {
  outline: none;
  border-color: #007bff;
  box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.form-text {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.875rem;
}

.stripe-card-element {
  padding: 0.75rem;
  background: #fff;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 1rem;
  min-height: 44px;
  display: flex;
  align-items: center;
}

.text-danger {
  color: #dc3545;
}

.mt-2 {
  margin-top: 0.5rem;
}

.me-2 {
  margin-right: 0.5rem;
}

.payment-summary {
  background: #f8f9fa;
  padding: 1rem;
  border-radius: 6px;
  margin-bottom: 1.5rem;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  padding: 0.5rem 0;
  font-size: 0.95rem;
  color: #333;
}

.btn {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 4px;
  font-size: 1rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn-primary {
  background-color: #007bff;
  color: white;
}

.btn-primary:hover:not(:disabled) {
  background-color: #0056b3;
  box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
}

.btn-primary:disabled {
  background-color: #ccc;
  cursor: not-allowed;
}

.btn-lg {
  padding: 1rem;
  font-size: 1.1rem;
}

.w-100 {
  width: 100%;
}

.spinner-border {
  display: inline-block;
  width: 1rem;
  height: 1rem;
  vertical-align: text-bottom;
  border: 0.25em solid currentColor;
  border-right-color: transparent;
  border-radius: 50%;
  animation: spinner-border 0.75s linear infinite;
}

.spinner-border-sm {
  width: 0.75rem;
  height: 0.75rem;
  border-width: 0.2em;
}

@keyframes spinner-border {
  to {
    transform: rotate(360deg);
  }
}

.text-muted {
  color: #6c757d;
}

.mt-3 {
  margin-top: 1rem;
}

.text-center {
  text-align: center;
}
</style>
