<?php

namespace App\Services\Marketplace;

use App\Models\Order;
use App\Models\Refund;
use App\Models\Seller;
use App\Models\StripeWebhookEvent;
use App\Payments\Data\AccountStatus;
use App\Payments\Data\PaymentIntentData;

/**
 * Handles verified Stripe events. Each event id is processed at most once; a failure
 * leaves it unprocessed so Stripe's retry will run it again.
 */
class WebhookProcessor
{
    public function __construct(
        private readonly PaymentConfirmationService $payments,
        private readonly RefundService $refunds,
        private readonly ConnectOnboardingService $onboarding,
    ) {}

    /** @return bool false if the event was a duplicate */
    public function process(array $event): bool
    {
        $record = StripeWebhookEvent::firstOrCreate(
            ['stripe_event_id' => $event['id']],
            ['type' => $event['type']],
        );

        if ($record->processed_at !== null) {
            return false;
        }

        $object = $event['data']['object'] ?? [];

        match ($event['type']) {
            'payment_intent.succeeded' => $this->paymentSucceeded($object),
            'payment_intent.payment_failed' => $this->paymentFailed($object),
            'account.updated' => $this->accountUpdated($object),
            'refund.updated', 'refund.failed' => $this->refundUpdated($object),
            default => null,
        };

        $record->update(['processed_at' => now()]);

        return true;
    }

    private function paymentSucceeded(array $intent): void
    {
        $order = Order::where('stripe_payment_intent_id', $intent['id'])->first();

        if ($order) {
            $charge = $intent['latest_charge'] ?? null;

            $this->payments->markPaid($order, new PaymentIntentData(
                id: $intent['id'],
                status: $intent['status'],
                amount: (int) $intent['amount'],
                latestChargeId: is_array($charge) ? $charge['id'] : $charge,
            ));
        }
    }

    private function paymentFailed(array $intent): void
    {
        if ($order = Order::where('stripe_payment_intent_id', $intent['id'])->first()) {
            $this->payments->markFailed($order);
        }
    }

    private function accountUpdated(array $account): void
    {
        if ($seller = Seller::where('stripe_account_id', $account['id'])->first()) {
            $this->onboarding->apply($seller, AccountStatus::fromStripeArray($account));
        }
    }

    private function refundUpdated(array $stripeRefund): void
    {
        $refund = Refund::where('stripe_refund_id', $stripeRefund['id'])->first();

        if (! $refund) {
            return;
        }

        match ($stripeRefund['status']) {
            'succeeded' => $this->refunds->markSucceeded($refund),
            'failed', 'canceled' => $this->refunds->handleAsyncFailure(
                $refund,
                'Stripe reported refund '.$stripeRefund['status'].($stripeRefund['failure_reason'] ?? null ? ': '.$stripeRefund['failure_reason'] : ''),
            ),
            default => null,
        };
    }
}
