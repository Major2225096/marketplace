<?php

namespace Tests\Feature;

use App\Enums\RefundPhase;
use App\Enums\ReversalStatus;
use App\Enums\TransferStatus;
use App\Services\Marketplace\PayoutService;
use App\Services\Marketplace\RefundService;

class RefundAfterTransferTest extends MarketplaceTestCase
{
    public function test_partial_refund_after_transfer_reverses_the_sellers_share(): void
    {
        $order = $this->paidOrder();
        app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerA), force: true);
        $this->assertSame(7290, $this->stripe->transfers[0]['amount']);

        $refund = app(RefundService::class)
            ->refund($order->fresh(), [$this->item($order, $this->mug) => 1])
            ->sole();

        $this->assertSame(RefundPhase::AfterTransfer, $refund->phase);

        // Customer gets 18.00 back from the platform balance...
        $this->assertSame(1800, $this->stripe->refunds[0]['amount']);

        // ...and the seller's 16.20 share is pulled back from the connected account.
        $this->assertCount(1, $this->stripe->reversals);
        $this->assertSame(1620, $this->stripe->reversals[0]['amount']);
        $this->assertSame($this->stripe->transfers[0]['id'], $this->stripe->reversals[0]['transfer']);
        $this->assertSame(ReversalStatus::Succeeded, $refund->reversal_status);
        $this->assertSame(1620, $refund->reversal_amount);
        $this->assertSame(0, $refund->debt_amount);

        $a = $this->sellerOrder($order, $this->sellerA);
        $this->assertSame(TransferStatus::PartiallyReversed, $a->transfer_status);
        $this->assertSame(1620, $a->reversed_amount);
        $this->assertSame(0, $this->sellerA->fresh()->outstanding_debt);
    }

    public function test_full_refund_after_transfer_reverses_it_entirely(): void
    {
        $order = $this->paidOrder();
        app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerB), force: true);

        app(RefundService::class)->refund($order->fresh(), [$this->item($order, $this->coffee) => 3]);

        $b = $this->sellerOrder($order, $this->sellerB);
        $this->assertSame(TransferStatus::Reversed, $b->transfer_status);
        $this->assertSame(4356, $b->reversed_amount);
        $this->assertSame($b->transferred_amount, $b->reversed_amount);
    }

    public function test_failed_reversal_becomes_seller_debt_and_is_netted_from_the_next_transfer(): void
    {
        $order = $this->paidOrder();
        app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerA), force: true);

        // Seller A already paid the money out to their bank; the reversal fails.
        $this->stripe->failReversals = true;

        $refund = app(RefundService::class)
            ->refund($order->fresh(), [$this->item($order, $this->mug) => 1])
            ->sole();

        // The customer still gets their refund.
        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame(ReversalStatus::Failed, $refund->reversal_status);
        $this->assertSame(1620, $refund->debt_amount);
        $this->assertSame(1620, $this->sellerA->fresh()->outstanding_debt);

        // Next order for Seller A: the debt is withheld from that transfer.
        $this->stripe->failReversals = false;
        $next = $this->paidOrder([$this->bowl->id => 1]); // 45.00 -> seller 40.50
        $so = app(PayoutService::class)->release($this->sellerOrder($next, $this->sellerA), force: true);

        $this->assertSame(4050 - 1620, $so->transferred_amount);
        $this->assertSame(1620, $so->debt_recovered);
        $this->assertSame(2430, last($this->stripe->transfers)['amount']);
        $this->assertSame(0, $this->sellerA->fresh()->outstanding_debt);
    }

    public function test_debt_larger_than_the_next_payout_carries_over(): void
    {
        $this->sellerA->update(['outstanding_debt' => 10000]);

        $order = $this->paidOrder([$this->mug->id => 1]); // seller net 16.20
        $so = app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerA), force: true);

        $this->assertSame(TransferStatus::Transferred, $so->transfer_status);
        $this->assertSame(0, $so->transferred_amount);
        $this->assertNull($so->stripe_transfer_id);
        $this->assertSame([], $this->stripe->transfers);
        $this->assertSame(10000 - 1620, $this->sellerA->fresh()->outstanding_debt);

        // Refund after a fully-withheld transfer: nothing to reverse, debt grows back.
        $refund = app(RefundService::class)->refund($order->fresh(), [$this->item($order, $this->mug) => 1])->sole();
        $this->assertSame([], $this->stripe->reversals);
        $this->assertSame(1620, $refund->debt_amount);
        $this->assertSame(10000, $this->sellerA->fresh()->outstanding_debt);
    }

    public function test_transfer_cannot_be_released_twice(): void
    {
        $order = $this->paidOrder();
        $so = $this->sellerOrder($order, $this->sellerA);
        app(PayoutService::class)->release($so, force: true);

        $this->expectException(\App\Services\Marketplace\MarketplaceException::class);
        app(PayoutService::class)->release($so, force: true);
    }
}
