<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Services\Marketplace\MarketplaceException;
use App\Services\Marketplace\PayoutService;
use App\Services\Marketplace\RefundService;

class ShowcaseRoutingTest extends MarketplaceTestCase
{
    public function test_seeded_demo_orders_never_reach_stripe(): void
    {
        $order = $this->paidOrder();
        $order->update(['is_demo' => true]);

        app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerA), force: true);
        $refund = app(RefundService::class)->refund($order->fresh(), [$this->item($order, $this->mug) => 1])->sole();

        // Same business logic ran...
        $this->assertSame(1620, $refund->reversal_amount);
        $this->assertStringStartsWith('re_sim_', $refund->stripe_refund_id);
        // ...but nothing touched the (fake) Stripe API.
        $this->assertSame([], $this->stripe->transfers);
        $this->assertSame([], $this->stripe->refunds);
        $this->assertSame([], $this->stripe->reversals);
    }

    public function test_live_order_cannot_pay_out_to_a_simulated_maker_account(): void
    {
        $this->sellerA->update(['stripe_account_id' => Seller::DEMO_ACCOUNT_PREFIX.'abc']);
        $order = $this->paidOrder();

        $this->expectException(MarketplaceException::class);
        $this->expectExceptionMessage('simulated Stripe account');
        app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerA), force: true);
    }
}
