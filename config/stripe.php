<?php

return [
    /**
     * Stripe API Keys
     */
    'secret_key' => env('STRIPE_SECRET_KEY'),
    'public_key' => env('STRIPE_PUBLIC_KEY'),

    /**
     * Stripe Webhook Secret
     */
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),

    /**
     * Currency for payments (usually lowercase)
     */
    'currency' => env('STRIPE_CURRENCY', 'usd'),

    /**
     * Default payment behavior for subscriptions
     */
    'payment_behavior' => 'default_incomplete',

    /**
     * Grace period after a failed recurring invoice before access is revoked.
     */
    'grace_period_days' => env('STRIPE_GRACE_PERIOD_DAYS', 7),

    /**
     * Logging configuration
     */
    'log_webhooks' => env('STRIPE_LOG_WEBHOOKS', false),
];
