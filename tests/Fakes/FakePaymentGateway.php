<?php

namespace Tests\Fakes;

use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\AccountStatus;
use App\Payments\Data\PaymentIntentData;
use App\Payments\Data\RefundData;
use App\Payments\Exceptions\PaymentGatewayException;

/**
 * In-memory Stripe stand-in. Records every call and honours idempotency keys the way
 * Stripe does: the same key returns the original result.
 */
class FakePaymentGateway implements PaymentGateway
{
    /** @var array<string, array> */
    public array $paymentIntents = [];

    /** @var list<array> */
    public array $refunds = [];

    /** @var list<array> */
    public array $transfers = [];

    /** @var list<array> */
    public array $reversals = [];

    /** @var array<string, mixed> */
    private array $idempotent = [];

    public bool $failNextRefund = false;

    public bool $failReversals = false;

    public string $refundStatus = 'succeeded';

    private int $seq = 0;

    public function createPaymentIntent(int $amount, string $currency, string $transferGroup, array $metadata, string $idempotencyKey): PaymentIntentData
    {
        return $this->once($idempotencyKey, function () use ($amount, $currency, $transferGroup, $metadata) {
            $id = 'pi_'.$this->next();
            $this->paymentIntents[$id] = [
                'id' => $id, 'amount' => $amount, 'currency' => $currency, 'transfer_group' => $transferGroup,
                'metadata' => $metadata, 'status' => 'requires_payment_method', 'latest_charge' => null,
            ];

            return $this->intent($id);
        });
    }

    public function retrievePaymentIntent(string $paymentIntentId): PaymentIntentData
    {
        return $this->intent($paymentIntentId);
    }

    /** Simulate the customer completing payment in the browser. */
    public function succeed(string $paymentIntentId): PaymentIntentData
    {
        $this->paymentIntents[$paymentIntentId]['status'] = 'succeeded';
        $this->paymentIntents[$paymentIntentId]['latest_charge'] = 'ch_'.$this->next();

        return $this->intent($paymentIntentId);
    }

    public function createRefund(string $paymentIntentId, int $amount, array $metadata, string $idempotencyKey): RefundData
    {
        return $this->once($idempotencyKey, function () use ($paymentIntentId, $amount, $metadata) {
            if ($this->failNextRefund) {
                $this->failNextRefund = false;
                throw new PaymentGatewayException('Card issuer declined the refund.', 'charge_refund_failed');
            }

            $refunded = array_sum(array_column(array_filter($this->refunds, fn ($r) => $r['payment_intent'] === $paymentIntentId), 'amount'));
            if ($refunded + $amount > $this->paymentIntents[$paymentIntentId]['amount']) {
                throw new PaymentGatewayException('Refund exceeds charge.', 'amount_too_large');
            }

            $id = 're_'.$this->next();
            $this->refunds[] = ['id' => $id, 'payment_intent' => $paymentIntentId, 'amount' => $amount, 'metadata' => $metadata];

            return new RefundData($id, $this->refundStatus);
        });
    }

    public function createTransfer(int $amount, string $currency, string $destinationAccountId, ?string $sourceTransaction, string $transferGroup, array $metadata, string $idempotencyKey): string
    {
        return $this->once($idempotencyKey, function () use ($amount, $currency, $destinationAccountId, $sourceTransaction, $transferGroup, $metadata) {
            $id = 'tr_'.$this->next();
            $this->transfers[] = compact('id', 'amount', 'currency', 'destinationAccountId', 'sourceTransaction', 'transferGroup', 'metadata');

            return $id;
        });
    }

    public function reverseTransfer(string $transferId, int $amount, array $metadata, string $idempotencyKey): string
    {
        return $this->once($idempotencyKey, function () use ($transferId, $amount, $metadata) {
            if ($this->failReversals) {
                throw new PaymentGatewayException('Insufficient funds in the connected account.', 'insufficient_funds');
            }

            $transfer = collect($this->transfers)->firstWhere('id', $transferId);
            $reversed = array_sum(array_column(array_filter($this->reversals, fn ($r) => $r['transfer'] === $transferId), 'amount'));

            if (! $transfer || $reversed + $amount > $transfer['amount']) {
                throw new PaymentGatewayException('Reversal exceeds transfer.', 'amount_too_large');
            }

            $id = 'trr_'.$this->next();
            $this->reversals[] = ['id' => $id, 'transfer' => $transferId, 'amount' => $amount, 'metadata' => $metadata];

            return $id;
        });
    }

    public function createConnectedAccount(string $email, string $country, array $metadata): string
    {
        return 'acct_'.$this->next();
    }

    public function createOnboardingLink(string $accountId, string $refreshUrl, string $returnUrl): string
    {
        return "https://connect.stripe.test/setup/{$accountId}";
    }

    public function retrieveAccountStatus(string $accountId): AccountStatus
    {
        return new AccountStatus(true, true, true);
    }

    public function constructWebhookEvent(string $payload, ?string $signature): array
    {
        if ($signature !== 'valid') {
            throw new \UnexpectedValueException('Bad signature');
        }

        return json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
    }

    private function intent(string $id): PaymentIntentData
    {
        $pi = $this->paymentIntents[$id];

        return new PaymentIntentData($id, $pi['status'], $pi['amount'], $id.'_secret', $pi['latest_charge']);
    }

    private function once(string $key, \Closure $callback): mixed
    {
        return $this->idempotent[$key] ??= $callback();
    }

    private function next(): string
    {
        return str_pad((string) ++$this->seq, 6, '0', STR_PAD_LEFT);
    }
}
