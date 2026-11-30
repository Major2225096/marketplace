<?php

namespace App\Payments\Data;

final readonly class AccountStatus
{
    public function __construct(
        public bool $transfersEnabled,
        public bool $payoutsEnabled,
        public bool $detailsSubmitted,
    ) {}

    /** Build from a Stripe Account object (or its array form from a webhook). */
    public static function fromStripeArray(array $account): self
    {
        return new self(
            transfersEnabled: ($account['capabilities']['transfers'] ?? null) === 'active',
            payoutsEnabled: (bool) ($account['payouts_enabled'] ?? false),
            detailsSubmitted: (bool) ($account['details_submitted'] ?? false),
        );
    }
}
