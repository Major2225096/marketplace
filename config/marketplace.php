<?php

return [

    // Every amount in the app is stored as an integer in the smallest currency unit (cents).
    'currency' => env('MARKETPLACE_CURRENCY', 'usd'),

    // Platform commission in basis points (1000 = 10%). Sellers can override it individually.
    'default_commission_bps' => (int) env('MARKETPLACE_COMMISSION_BPS', 1000),

    // How long seller money stays on the platform after fulfilment. This is the refund window
    // in which a refund only needs a Stripe Refund (no Transfer Reversal).
    'payout_hold_days' => (int) env('MARKETPLACE_PAYOUT_HOLD_DAYS', 7),

    // Country used when creating Express connected accounts.
    'connect_country' => env('STRIPE_CONNECT_COUNTRY', 'US'),

];
