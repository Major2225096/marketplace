<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RefundPhase;
use App\Enums\RefundStatus;
use App\Enums\ReversalStatus;
use App\Enums\TransferStatus;
use App\Services\Marketplace\MarketplaceException;
use App\Services\Marketplace\PayoutService;
use App\Services\Marketplace\RefundService;

class RefundBeforeTransferTest extends MarketplaceTestCase
{
    public function test_partial_refund_before_transfer_only_shrinks_the_future_transfer(): void
    {
        $order = $this->paidOrder();

        // Refund one mug (18.00) from Seller A while A's money is still on the platform.
        $refund = app(RefundService::class)
            ->refund($order, [$this->item($order, $this->mug) => 1])
            ->sole();

        $this->assertSame(RefundPhase::BeforeTransfer, $refund->phase);
        $this->assertSame(RefundStatus::Succeeded, $refund->status);
        $this->assertSame(1800, $refund->amount);
        $this->assertSame(1620, $refund->seller_portion);   // 90% of 18.00
        $this->assertSame(180, $refund->platform_portion);  // 10% commission given back
        $this->assertSame(ReversalStatus::NotRequired, $refund->reversal_status);

        // One Stripe refund against the original PaymentIntent, no reversal.
        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame($order->stripe_payment_intent_id, $this->stripe->refunds[0]['payment_intent']);
        $this->assertSame([], $this->stripe->reversals);

        $order->refresh();
        $this->assertSame(OrderStatus::PartiallyRefunded, $order->status);
        $this->assertSame(1800, $order->amount_refunded);

        // Seller B is untouched.
        $this->assertSame(0, $this->sellerOrder($order, $this->sellerB)->refunded_amount);

        // Later the transfer sends only what is left: 72.90 - 16.20 = 56.70.
        $a = app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerA), force: true);

        $this->assertSame(TransferStatus::Transferred, $a->transfer_status);
        $this->assertSame(5670, $a->transferred_amount);
        $this->assertSame(5670, $this->stripe->transfers[0]['amount']);
        $this->assertSame($this->sellerA->stripe_account_id, $this->stripe->transfers[0]['destinationAccountId']);
        $this->assertSame($order->stripe_charge_id, $this->stripe->transfers[0]['sourceTransaction']);
        $this->assertSame($order->transfer_group, $this->stripe->transfers[0]['transferGroup']);
    }

    public function test_refunding_everything_before_transfer_cancels_it(): void
    {
        $order = $this->paidOrder();

        app(RefundService::class)->refund($order, [
            $this->item($order, $this->mug) => 2,
            $this->item($order, $this->bowl) => 1,
        ]);

        $a = $this->sellerOrder($order, $this->sellerA);
        $this->assertSame(TransferStatus::Canceled, $a->transfer_status);
        $this->assertSame(0, $a->sellerNetRemaining());

        $this->expectException(MarketplaceException::class);
        app(PayoutService::class)->release($a, force: true);
    }

    public function test_refund_spanning_two_sellers_creates_one_stripe_refund_per_seller(): void
    {
        $order = $this->paidOrder();

        $refunds = app(RefundService::class)->refund($order, [
            $this->item($order, $this->mug) => 1,
            $this->item($order, $this->coffee) => 2,
        ]);

        $this->assertCount(2, $refunds);
        $this->assertEqualsCanonicalizing([1800, 3300], array_column($this->stripe->refunds, 'amount'));
        $this->assertSame(5100, $order->fresh()->amount_refunded);
    }

    public function test_cannot_refund_more_than_was_bought(): void
    {
        $order = $this->paidOrder();
        $mug = $this->item($order, $this->mug);

        app(RefundService::class)->refund($order, [$mug => 1]);

        try {
            app(RefundService::class)->refund($order->fresh(), [$mug => 2]);
            $this->fail('Expected over-refund to be rejected');
        } catch (MarketplaceException) {
            // expected
        }

        $this->assertCount(1, $this->stripe->refunds);
    }

    public function test_extra_amount_refund_is_capped_at_the_seller_subtotal(): void
    {
        $order = $this->paidOrder();
        $b = $this->sellerOrder($order, $this->sellerB);

        $this->expectException(MarketplaceException::class);
        app(RefundService::class)->refund($order, [], [$b->id => 4951]);
    }

    public function test_stripe_rejection_leaves_the_books_untouched(): void
    {
        $order = $this->paidOrder();
        $this->stripe->failNextRefund = true;

        try {
            app(RefundService::class)->refund($order, [$this->item($order, $this->mug) => 1]);
            $this->fail('Expected exception');
        } catch (MarketplaceException) {
        }

        $order->refresh();
        $this->assertSame(0, $order->amount_refunded);
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(0, $order->items()->sum('refunded_quantity'));
        $this->assertSame(RefundStatus::Failed, $order->refunds()->sole()->status);
    }

    public function test_rounding_never_leaks_a_cent_across_many_partial_refunds(): void
    {
        $odd = \App\Models\Product::factory()->for($this->sellerA)->create(['price' => 333]);
        $order = $this->paidOrder([$odd->id => 3]); // 9.99, fee 1.00, seller 8.99
        $item = $this->item($order, $odd);

        foreach (range(1, 3) as $_) {
            app(RefundService::class)->refund($order->fresh(), [$item => 1]);
        }

        $a = $this->sellerOrder($order, $this->sellerA);
        $this->assertSame($a->seller_amount, $a->seller_refunded_amount);
        $this->assertSame($a->platform_fee, $a->platform_fee_refunded);
        $this->assertSame(999, $a->refunded_amount);
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
    }
}
