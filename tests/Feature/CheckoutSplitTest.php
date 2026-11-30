<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\SellerOrderStatus;
use App\Enums\TransferStatus;
use App\Services\Marketplace\CheckoutService;
use App\Services\Marketplace\MarketplaceException;
use App\Services\Marketplace\PaymentConfirmationService;
use App\Models\Seller;
use App\Models\Product;

class CheckoutSplitTest extends MarketplaceTestCase
{
    public function test_one_payment_intent_is_split_into_one_seller_order_per_seller(): void
    {
        $order = $this->paidOrder();

        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(13050, $order->total);
        $this->assertCount(1, $this->stripe->paymentIntents);

        $intent = $this->stripe->paymentIntents[$order->stripe_payment_intent_id];
        $this->assertSame(13050, $intent['amount']);
        $this->assertSame($order->transfer_group, $intent['transfer_group']);

        $a = $this->sellerOrder($order, $this->sellerA);
        $this->assertSame([8100, 810, 7290], [$a->subtotal, $a->platform_fee, $a->seller_amount]);

        $b = $this->sellerOrder($order, $this->sellerB);
        $this->assertSame([4950, 594, 4356], [$b->subtotal, $b->platform_fee, $b->seller_amount]);

        foreach ([$a, $b] as $so) {
            $this->assertSame(SellerOrderStatus::Paid, $so->status);
            $this->assertSame(TransferStatus::Pending, $so->transfer_status);
        }

        // No money is moved to sellers at payment time.
        $this->assertSame([], $this->stripe->transfers);
        $this->assertSame(48, $this->mug->fresh()->stock);
    }

    public function test_marking_paid_twice_is_harmless(): void
    {
        $order = $this->paidOrder();
        $intent = $this->stripe->retrievePaymentIntent($order->stripe_payment_intent_id);

        $this->assertFalse(app(PaymentConfirmationService::class)->markPaid($order, $intent));
        $this->assertSame(48, $this->mug->fresh()->stock);
        $this->assertSame(1, $order->ledgerEntries()->where('type', 'charge')->count());
    }

    public function test_checkout_refuses_sellers_without_a_connected_account(): void
    {
        $pending = Product::factory()->for(Seller::factory())->create();

        $this->expectException(MarketplaceException::class);
        app(CheckoutService::class)->checkout($this->customer, [$pending->id => 1]);
    }
}
