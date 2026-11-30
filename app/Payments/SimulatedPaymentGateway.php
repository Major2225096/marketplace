<?php

namespace App\Payments;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\AccountStatus;
use App\Payments\Data\PaymentIntentData;
use App\Payments\Data\RefundData;
use App\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Support\Str;

/**
 * Stands in for Stripe on the seeded showcase history (orders.is_demo = true), so the
 * demo data goes through exactly the same split / transfer / refund / reversal code as
 * real orders without touching the Stripe API. Ids are clearly marked "_sim_".
 */
class SimulatedPaymentGateway implements PaymentGateway
{
    /** Seeder knob: make the next reversal fail, to demonstrate seller debt. */
    public static bool $failNextReversal = false;

    public function createPaymentIntent(int $amount, string $currency, string $transferGroup, array $metadata, string $idempotencyKey): PaymentIntentData
    {
        return new PaymentIntentData($this->id('pi'), 'requires_payment_method', $amount, null, null);
    }

    public function retrievePaymentIntent(string $paymentIntentId): PaymentIntentData
    {
        throw new PaymentGatewayException('Simulated payment intents cannot be retrieved.');
    }

    /** Seeder helper: the customer "paid". */
    public function succeededIntent(string $paymentIntentId, int $amount): PaymentIntentData
    {
        return new PaymentIntentData($paymentIntentId, 'succeeded', $amount, null, $this->id('ch'));
    }

    public function createRefund(string $paymentIntentId, int $amount, array $metadata, string $idempotencyKey): RefundData
    {
        return new RefundData($this->id('re'), 'succeeded');
    }

    public function createTransfer(int $amount, string $currency, string $destinationAccountId, ?string $sourceTransaction, string $transferGroup, array $metadata, string $idempotencyKey): string
    {
        return $this->id('tr');
    }

    public function reverseTransfer(string $transferId, int $amount, array $metadata, string $idempotencyKey): string
    {
        if (self::$failNextReversal) {
            self::$failNextReversal = false;
            throw new PaymentGatewayException('Insufficient funds in the connected account (simulated).', 'insufficient_funds');
        }

        return $this->id('trr');
    }

    public function createConnectedAccount(string $email, string $country, array $metadata): string
    {
        return \App\Models\Seller::DEMO_ACCOUNT_PREFIX.Str::lower(Str::random(14));
    }

    public function createOnboardingLink(string $accountId, string $refreshUrl, string $returnUrl): string
    {
        throw new PaymentGatewayException('Simulated accounts have no onboarding.');
    }

    public function retrieveAccountStatus(string $accountId): AccountStatus
    {
        return new AccountStatus(true, true, true);
    }

    public function constructWebhookEvent(string $payload, ?string $signature): array
    {
        throw new \UnexpectedValueException('Simulated gateway does not receive webhooks.');
    }

    private function id(string $prefix): string
    {
        return $prefix.'_sim_'.Str::random(20);
    }
}
