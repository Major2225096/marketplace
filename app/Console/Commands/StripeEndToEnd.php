<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\RefundPhase;
use App\Enums\ReversalStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\Marketplace\CheckoutService;
use App\Services\Marketplace\PaymentConfirmationService;
use App\Services\Marketplace\PayoutService;
use App\Services\Marketplace\RefundService;
use App\Support\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\StripeClient;

/**
 * Runs the whole split-payment / partial-refund flow against the real Stripe TEST API:
 * checkout -> card payment -> refund before transfer -> transfer -> refund after
 * transfer (reversal). Local DB changes are rolled back unless --keep is passed.
 */
class StripeEndToEnd extends Command
{
    protected $signature = 'marketplace:stripe-e2e {--keep : Keep the created orders in the database}';

    protected $description = 'End-to-end check of Connect split payments and refunds against Stripe test mode';

    private int $failures = 0;

    public function handle(): int
    {
        return \App\Payments\StripeGateway::withoutNoticeErrors(fn () => $this->runChecks());
    }

    private function runChecks(): int
    {
        $secret = (string) config('services.stripe.secret');

        if (! str_starts_with($secret, 'sk_test_')) {
            $this->error('Refusing to run: STRIPE_SECRET must be a test-mode key (sk_test_...).');

            return self::FAILURE;
        }

        $stripe = new StripeClient($secret);
        $currency = config('marketplace.currency');
        $this->info("Stripe test mode · currency {$currency} · country ".config('marketplace.connect_country'));

        DB::beginTransaction();

        try {
            [$sellerA, $sellerB, $connect] = $this->sellers($stripe);
            $mug = Product::create(['seller_id' => $sellerA->id, 'name' => 'E2E mug', 'price' => 1800, 'stock' => 10]);
            $bowl = Product::create(['seller_id' => $sellerA->id, 'name' => 'E2E bowl', 'price' => 4500, 'stock' => 10]);
            $coffee = Product::create(['seller_id' => $sellerB->id, 'name' => 'E2E coffee', 'price' => 1650, 'stock' => 10]);
            $customer = User::create(['name' => 'E2E Customer', 'email' => 'e2e-'.Str::random(6).'@example.com', 'password' => Str::random(20), 'role' => UserRole::Customer]);

            // 1. One payment for a multi-seller cart.
            $this->line("\n<comment>1. Checkout: 2 mugs + 1 bowl (Seller A) + 3 coffees (Seller B)</comment>");
            [$order] = app(CheckoutService::class)->checkout($customer, [$mug->id => 2, $bowl->id => 1, $coffee->id => 3]);
            $pi = $stripe->paymentIntents->retrieve($order->stripe_payment_intent_id);
            $this->check('PaymentIntent amount = order total', $pi->amount === $order->total, Money::format($pi->amount));
            $this->check('transfer_group set on PaymentIntent', $pi->transfer_group === $order->transfer_group, $pi->transfer_group);

            $stripe->paymentIntents->confirm($pi->id, [
                'payment_method' => 'pm_card_bypassPending', // funds available immediately in test mode
                'return_url' => url('/'),
            ]);
            $intent = app(\App\Payments\Contracts\PaymentGateway::class)->retrievePaymentIntent($pi->id);
            app(PaymentConfirmationService::class)->markPaid($order, $intent);
            $order->refresh();
            $this->check('Card payment succeeded, order paid', $order->status === OrderStatus::Paid, $order->stripe_charge_id);

            foreach ($order->sellerOrders as $so) {
                $this->line(sprintf('   %s: subtotal %s, fee %s, seller %s', $so->seller->store_name, Money::format($so->subtotal), Money::format($so->platform_fee), Money::format($so->seller_amount)));
            }

            $soA = $order->sellerOrders->firstWhere('seller_id', $sellerA->id);
            $soB = $order->sellerOrders->firstWhere('seller_id', $sellerB->id);

            // 2. Partial refund BEFORE Seller A's transfer.
            $this->line("\n<comment>2. Partial refund before transfer: 1 mug from Seller A</comment>");
            $refund = app(RefundService::class)->refund($order, [$this->itemId($order, $mug) => 1])->sole();
            $stripeRefund = $stripe->refunds->retrieve($refund->stripe_refund_id);
            $this->check('Stripe refund created for 18.00', $stripeRefund->amount === 1800, "{$stripeRefund->id} {$stripeRefund->status}");
            $this->check('Phase = before transfer, no reversal', $refund->phase === RefundPhase::BeforeTransfer && $refund->reversal_status === ReversalStatus::NotRequired);
            $this->check('Seller A net reduced', $soA->fresh()->sellerNetRemaining() === $soA->seller_amount - $refund->seller_portion, Money::format($soA->fresh()->sellerNetRemaining()));

            if (! $connect) {
                $this->warn("\nSteps 3-4 skipped: this Stripe account has not signed up for Connect (https://dashboard.stripe.com/connect).");
            } else {
                // 3. Transfer Seller A's reduced net.
                $this->line("\n<comment>3. Release transfers to both sellers</comment>");
                $soA = app(PayoutService::class)->release($soA->fresh(), force: true);
                $tA = $stripe->transfers->retrieve($soA->stripe_transfer_id);
                $this->check('Seller A transfer = net after early refund', $tA->amount === $soA->sellerNetRemaining(), Money::format($tA->amount)." -> {$tA->destination}");
                $this->check('Transfer linked to the charge (source_transaction)', $tA->source_transaction === $order->stripe_charge_id);

                $soB = app(PayoutService::class)->release($soB->fresh(), force: true);
                $tB = $stripe->transfers->retrieve($soB->stripe_transfer_id);
                $this->check('Seller B transfer = full seller amount', $tB->amount === $soB->seller_amount, Money::format($tB->amount));

                // 4. Partial refund AFTER Seller B's transfer.
                $this->line("\n<comment>4. Partial refund after transfer: 1 coffee from Seller B</comment>");
                $refundB = app(RefundService::class)->refund($order->fresh(), [$this->itemId($order, $coffee) => 1])->sole();
                $this->check('Phase = after transfer', $refundB->phase === RefundPhase::AfterTransfer);
                $this->check('Customer refunded 16.50', $stripe->refunds->retrieve($refundB->stripe_refund_id)->amount === 1650);
                $this->check('Transfer reversal succeeded', $refundB->reversal_status === ReversalStatus::Succeeded, (string) $refundB->failure_message);

                $reversed = collect($stripe->transfers->allReversals($soB->stripe_transfer_id)->data)->sum('amount');
                $this->check("Seller B's share reversed on Stripe", $reversed === $refundB->seller_portion, Money::format($reversed));
            }

            $order->refresh();
            $this->line(sprintf("\nOrder %s: paid %s, refunded %s, status %s", $order->number, Money::format($order->total), Money::format($order->amount_refunded), $order->status->value));
        } catch (\Throwable $e) {
            $this->failures++;
            $this->error(get_class($e).': '.$e->getMessage());
        } finally {
            if ($this->option('keep') && $this->failures === 0) {
                DB::commit();
                $this->info('Data kept: open /admin to inspect the order.');
            } else {
                DB::rollBack();
            }
        }

        $this->newLine();
        $this->failures === 0 ? $this->info('ALL CHECKS PASSED') : $this->error("{$this->failures} CHECK(S) FAILED");

        return $this->failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{0: Seller, 1: Seller, 2: bool} */
    private function sellers(StripeClient $stripe): array
    {
        $sellers = [];
        $connect = true;

        foreach (['A' => 1000, 'B' => 1200] as $label => $bps) {
            $user = User::create(['name' => "E2E Seller {$label}", 'email' => 'e2e-seller-'.Str::lower(Str::random(6)).'@example.com', 'password' => Str::random(20), 'role' => UserRole::Seller]);
            $accountId = null;

            if ($connect) {
                try {
                    $accountId = $this->createTestAccount($stripe, $user->email);
                    $this->line("   Created connected account {$accountId} for Seller {$label}");
                } catch (\Stripe\Exception\InvalidRequestException $e) {
                    if (! str_contains($e->getMessage(), 'signed up for Connect')) {
                        throw $e;
                    }
                    $connect = false;
                }
            }

            $sellers[] = Seller::create([
                'user_id' => $user->id,
                'store_name' => "E2E Seller {$label}",
                'commission_bps' => $bps,
                // Without Connect we still exercise payments + refunds with a placeholder id.
                'stripe_account_id' => $accountId ?? 'acct_placeholder_'.Str::random(8),
                'transfers_enabled' => true,
                'payouts_enabled' => $accountId !== null,
                'details_submitted' => $accountId !== null,
            ]);
        }

        return [...$sellers, $connect];
    }

    /** A fully verified Custom account using Stripe's test-mode magic values. */
    private function createTestAccount(StripeClient $stripe, string $email): string
    {
        $country = config('marketplace.connect_country');
        $gb = $country === 'GB';

        $account = $stripe->accounts->create([
            'type' => 'custom',
            'country' => $country,
            'email' => $email,
            'capabilities' => ['transfers' => ['requested' => true], 'card_payments' => ['requested' => true]],
            'business_type' => 'individual',
            'business_profile' => ['mcc' => '5734', 'url' => 'https://accessible.stripe.com', 'product_description' => 'E2E test seller'],
            'individual' => array_filter([
                'first_name' => 'Test', 'last_name' => 'Seller', 'email' => $email,
                'phone' => $gb ? '+447700900000' : '+15555550100',
                'dob' => ['day' => 1, 'month' => 1, 'year' => 1990],
                'address' => $gb
                    ? ['line1' => 'address_full_match', 'city' => 'London', 'postal_code' => 'EC1A 1BB', 'country' => 'GB']
                    : ['line1' => 'address_full_match', 'city' => 'San Francisco', 'state' => 'CA', 'postal_code' => '94111', 'country' => 'US'],
                'ssn_last_4' => $gb ? null : '0000',
            ]),
            'external_account' => $gb
                ? ['object' => 'bank_account', 'country' => 'GB', 'currency' => 'gbp', 'routing_number' => '108800', 'account_number' => '00012345']
                : ['object' => 'bank_account', 'country' => 'US', 'currency' => 'usd', 'routing_number' => '110000000', 'account_number' => '000123456789'],
            'tos_acceptance' => ['date' => time(), 'ip' => '127.0.0.1'],
            'metadata' => ['created_by' => 'marketplace:stripe-e2e'],
        ]);

        // Capabilities activate asynchronously; poll briefly.
        foreach (range(1, 10) as $_) {
            if ($stripe->accounts->retrieve($account->id)->capabilities->transfers === 'active') {
                return $account->id;
            }
            sleep(2);
        }

        throw new \RuntimeException("Transfers capability did not activate for {$account->id}");
    }

    private function itemId(Order $order, Product $product): int
    {
        return $order->items()->where('product_id', $product->id)->value('id');
    }

    private function check(string $label, bool $ok, string $detail = ''): void
    {
        $ok || $this->failures++;
        $this->line(($ok ? '  <info>✔</info> ' : '  <error>✘</error> ').$label.($detail !== '' ? "  <fg=gray>{$detail}</>" : ''));
    }
}
