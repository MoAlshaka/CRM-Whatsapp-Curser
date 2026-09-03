<?php

return [
    'payment_provider' => env('BILLING_PAYMENT_PROVIDER', 'simulated'),
    'auto_complete' => env('BILLING_AUTO_COMPLETE', true),
    'tax_rate' => (float) env('BILLING_TAX_RATE', 0),
];
