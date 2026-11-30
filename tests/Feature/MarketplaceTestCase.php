<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SellerOrder;
use App\Models\User;
use App\Payments\Contracts\PaymentGateway;
use App\Services\Marketplace\CheckoutService;
use App\Services\Marketplace\PaymentConfirmationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakePaymentGateway;
use Tests\TestCase;

/**
 * Shared fixture: two sellers with different commissions and one customer.
 *
 *   Seller A (10%): mug 18.00, bowl 45.00
 *   Seller B (12%): coffee 16.50
 */
abstract class MarketplaceTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakePaymentGateway $stripe;

    protected User $customer;

    protected Seller $sellerA;

    protected Seller $sellerB;

    protected Product $mug;

    protected Product $bowl;

    protected Product $coffee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->stripe = new FakePaymentGateway;
        $this->app->instance(PaymentGateway::class, $this->stripe);

        $this->customer = User::factory()->create();
        $this->sellerA = Seller::factory()->connected()->create(['store_name' => 'Seller A', 'commission_bps' => 1000]);
        $this->sellerB = Seller::factory()->connected()->create(['store_name' => 'Seller B', 'commission_bps' => 1200]);

        $this->mug = Product::factory()->for($this->sellerA)->create(['name' => 'Mug', 'price' => 1800]);
        $this->bowl = Product::factory()->for($this->sellerA)->create(['name' => 'Bowl', 'price' => 4500]);
        $this->coffee = Product::factory()->for($this->sellerB)->create(['name' => 'Coffee', 'price' => 1650]);
    }

    /**
     * Checkout and complete payment.
     *
     * Default cart: 2 mugs + 1 bowl (A: 81.00) and 3 coffees (B: 49.50) = 130.50.
     *
     * @param  array<int,int>|null  $lines
     */
    protected function paidOrder(?array $lines = null): Order
    {
        $lines ??= [$this->mug->id => 2, $this->bowl->id => 1, $this->coffee->id => 3];

        [$order] = app(CheckoutService::class)->checkout($this->customer, $lines);
        app(PaymentConfirmationService::class)->markPaid($order, $this->stripe->succeed($order->stripe_payment_intent_id));

        return $order->fresh();
    }

    protected function sellerOrder(Order $order, Seller $seller): SellerOrder
    {
        return $order->sellerOrders()->where('seller_id', $seller->id)->firstOrFail();
    }

    protected function item(Order $order, Product $product): int
    {
        return $order->items()->where('product_id', $product->id)->value('id');
    }

    protected function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }
}
