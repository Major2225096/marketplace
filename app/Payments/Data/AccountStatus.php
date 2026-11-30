<?php

namespace App\Payments\Data;

final readonly class AccountStatus
{
    public function __construct(
        public bool $transfersEnabled,
        public bool $payoutsEnabled,
        public bool $detailsSubmitted,
    ) {}

    /** Build from an Accounts v2 object retrieved with include=configuration.recipient,requirements. */
    public static function fromV2Array(array $account): self
    {
        $transfers = ($account['configuration']['recipient']['capabilities']['stripe_balance']['stripe_transfers']['status'] ?? null) === 'active';

        $userActionNeeded = collect($account['requirements']['entries'] ?? [])
            ->contains(fn (array $entry) => ($entry['awaiting_action_from'] ?? null) === 'user');

        return new self(
            transfersEnabled: $transfers,
            payoutsEnabled: $transfers && ! $userActionNeeded,
            detailsSubmitted: ! $userActionNeeded,
        );
    }

    /** Build from a v1 Stripe Account object (or its array form from a webhook). */
    public static function fromStripeArray(array $account): self
    {
        return new self(
            transfersEnabled: ($account['capabilities']['transfers'] ?? null) === 'active',
            payoutsEnabled: (bool) ($account['payouts_enabled'] ?? false),
            detailsSubmitted: (bool) ($account['details_submitted'] ?? false),
        );
    }
}
