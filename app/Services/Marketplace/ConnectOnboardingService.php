<?php

namespace App\Services\Marketplace;

use App\Models\Seller;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\AccountStatus;

/** Stripe Connect Express onboarding for sellers. */
class ConnectOnboardingService
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    public function onboardingUrl(Seller $seller): string
    {
        if ($seller->stripe_account_id === null || $seller->hasDemoAccount()) {
            $seller->update([
                'stripe_account_id' => $this->gateway->createConnectedAccount(
                    email: $seller->user->email,
                    country: config('marketplace.connect_country'),
                    metadata: ['seller_id' => $seller->id],
                ),
                // A fresh real account starts unverified until Stripe says otherwise.
                'transfers_enabled' => false,
                'payouts_enabled' => false,
                'details_submitted' => false,
            ]);
        }

        return $this->gateway->createOnboardingLink(
            accountId: $seller->stripe_account_id,
            refreshUrl: route('seller.onboarding.refresh'),
            returnUrl: route('seller.onboarding.return'),
        );
    }

    public function sync(Seller $seller): Seller
    {
        if ($seller->stripe_account_id !== null) {
            $this->apply($seller, $this->gateway->retrieveAccountStatus($seller->stripe_account_id));
        }

        return $seller;
    }

    public function apply(Seller $seller, AccountStatus $status): void
    {
        $seller->update([
            'transfers_enabled' => $status->transfersEnabled,
            'payouts_enabled' => $status->payoutsEnabled,
            'details_submitted' => $status->detailsSubmitted,
        ]);
    }
}
