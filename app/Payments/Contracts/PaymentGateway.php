<?php

namespace App\Payments\Contracts;

use App\Payments\Data\AccountStatus;
use App\Payments\Data\PaymentIntentData;
use App\Payments\Data\RefundData;
use App\Payments\Exceptions\PaymentGatewayException;

/**
 * Thin seam around the Stripe calls the marketplace needs. The real implementation is
 * StripeGateway; the test suite swaps in an in-memory fake.
 *
 * Every mutating call takes an idempotency key so a retried request (timeout, crash,
 * double click) can never move money twice.
 *
 * @throws PaymentGatewayException from every method on API failure
 */
interface PaymentGateway
{
    public function createPaymentIntent(int $amount, string $currency, string $transferGroup, array $metadata, string $idempotencyKey): PaymentIntentData;

    public function retrievePaymentIntent(string $paymentIntentId): PaymentIntentData;

    public function createRefund(string $paymentIntentId, int $amount, array $metadata, string $idempotencyKey): RefundData;

    /** @return string Transfer id */
    public function createTransfer(int $amount, string $currency, string $destinationAccountId, ?string $sourceTransaction, string $transferGroup, array $metadata, string $idempotencyKey): string;

    /** @return string Transfer Reversal id */
    public function reverseTransfer(string $transferId, int $amount, array $metadata, string $idempotencyKey): string;

    /** @return string Connected account id */
    public function createConnectedAccount(string $email, string $country, array $metadata): string;

    /** @return string Hosted onboarding URL */
    public function createOnboardingLink(string $accountId, string $refreshUrl, string $returnUrl): string;

    public function retrieveAccountStatus(string $accountId): AccountStatus;

    /**
     * Verify the signature and return the event as an array.
     *
     * @throws \UnexpectedValueException when the payload or signature is invalid
     */
    public function constructWebhookEvent(string $payload, ?string $signature): array;
}
