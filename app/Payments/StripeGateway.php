<?php

namespace App\Payments;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\AccountStatus;
use App\Payments\Data\PaymentIntentData;
use App\Payments\Data\RefundData;
use App\Payments\Exceptions\PaymentGatewayException;
use Closure;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeGateway implements PaymentGateway
{
    public function __construct(
        private readonly StripeClient $stripe,
        private readonly ?string $webhookSecret,
    ) {}

    public function createPaymentIntent(int $amount, string $currency, string $transferGroup, array $metadata, string $idempotencyKey): PaymentIntentData
    {
        // Separate charges and transfers: the charge lands on the platform account and
        // carries a transfer_group that ties it to the per-seller transfers made later.
        $intent = $this->call(fn () => $this->stripe->paymentIntents->create([
            'amount' => $amount,
            'currency' => $currency,
            'transfer_group' => $transferGroup,
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => $metadata,
        ], ['idempotency_key' => $idempotencyKey]));

        return $this->mapIntent($intent);
    }

    public function retrievePaymentIntent(string $paymentIntentId): PaymentIntentData
    {
        return $this->mapIntent($this->call(fn () => $this->stripe->paymentIntents->retrieve($paymentIntentId)));
    }

    public function createRefund(string $paymentIntentId, int $amount, array $metadata, string $idempotencyKey): RefundData
    {
        // Note: no reverse_transfer flag here. That option only exists for destination
        // charges. With separate charges and transfers the refund always comes out of the
        // platform balance and the seller's share is clawed back with an explicit reversal.
        $refund = $this->call(fn () => $this->stripe->refunds->create([
            'payment_intent' => $paymentIntentId,
            'amount' => $amount,
            'metadata' => $metadata,
        ], ['idempotency_key' => $idempotencyKey]));

        return new RefundData($refund->id, $refund->status);
    }

    public function createTransfer(int $amount, string $currency, string $destinationAccountId, ?string $sourceTransaction, string $transferGroup, array $metadata, string $idempotencyKey): string
    {
        $params = [
            'amount' => $amount,
            'currency' => $currency,
            'destination' => $destinationAccountId,
            'transfer_group' => $transferGroup,
            'metadata' => $metadata,
        ];

        // source_transaction ties the transfer to the customer charge, so it works even
        // while those funds are still pending in the platform balance.
        if ($sourceTransaction !== null) {
            $params['source_transaction'] = $sourceTransaction;
        }

        $transfer = $this->call(fn () => $this->stripe->transfers->create($params, ['idempotency_key' => $idempotencyKey]));

        return $transfer->id;
    }

    public function reverseTransfer(string $transferId, int $amount, array $metadata, string $idempotencyKey): string
    {
        $reversal = $this->call(fn () => $this->stripe->transfers->createReversal($transferId, [
            'amount' => $amount,
            'metadata' => $metadata,
        ], ['idempotency_key' => $idempotencyKey]));

        return $reversal->id;
    }

    public function createConnectedAccount(string $email, string $country, array $metadata): string
    {
        $account = $this->call(fn () => $this->stripe->accounts->create([
            'type' => 'express',
            'country' => $country,
            'email' => $email,
            'capabilities' => ['transfers' => ['requested' => true]],
            'metadata' => $metadata,
        ]));

        return $account->id;
    }

    public function createOnboardingLink(string $accountId, string $refreshUrl, string $returnUrl): string
    {
        $link = $this->call(fn () => $this->stripe->accountLinks->create([
            'account' => $accountId,
            'refresh_url' => $refreshUrl,
            'return_url' => $returnUrl,
            'type' => 'account_onboarding',
        ]));

        return $link->url;
    }

    public function retrieveAccountStatus(string $accountId): AccountStatus
    {
        $account = $this->call(fn () => $this->stripe->accounts->retrieve($accountId));

        return AccountStatus::fromStripeArray($account->toArray());
    }

    public function constructWebhookEvent(string $payload, ?string $signature): array
    {
        if (blank($this->webhookSecret)) {
            throw new \UnexpectedValueException('STRIPE_WEBHOOK_SECRET is not configured.');
        }

        try {
            return Webhook::constructEvent($payload, (string) $signature, $this->webhookSecret)->toArray();
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            throw new \UnexpectedValueException($e->getMessage(), 0, $e);
        }
    }

    private function mapIntent(PaymentIntent $intent): PaymentIntentData
    {
        $charge = $intent->latest_charge;

        return new PaymentIntentData(
            id: $intent->id,
            status: $intent->status,
            amount: $intent->amount,
            clientSecret: $intent->client_secret,
            latestChargeId: is_string($charge) ? $charge : $charge?->id,
        );
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function call(Closure $callback): mixed
    {
        try {
            return self::withoutNoticeErrors($callback);
        } catch (ApiErrorException $e) {
            throw new PaymentGatewayException($e->getMessage(), $e->getStripeCode(), $e);
        }
    }

    /**
     * stripe-php raises advisory "Stripe-Notice" headers as E_USER_WARNING *after* the
     * request has succeeded. Laravel turns warnings into exceptions, which would make a
     * successful call (e.g. a created account or transfer) look failed. Log them instead.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function withoutNoticeErrors(Closure $callback): mixed
    {
        set_error_handler(function (int $errno, string $message) {
            \Illuminate\Support\Facades\Log::notice('Stripe notice: '.$message);

            return true;
        }, E_USER_WARNING);

        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }
}
