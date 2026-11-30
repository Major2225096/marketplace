<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\SellerOrderStatus;
use App\Enums\TransferStatus;
use App\Models\Seller;
use App\Services\Marketplace\CheckoutService;
use App\Services\Marketplace\PayoutService;
use App\Services\Marketplace\RefundService;

class WebhookAndHttpTest extends MarketplaceTestCase
{
    private function webhook(array $event, string $signature = 'valid')
    {
        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($event));
    }

    public function test_payment_intent_succeeded_webhook_marks_order_paid_once(): void
    {
        [$order] = app(CheckoutService::class)->checkout($this->customer, [$this->mug->id => 1]);
        $this->stripe->succeed($order->stripe_payment_intent_id);
        $pi = $this->stripe->paymentIntents[$order->stripe_payment_intent_id];

        $event = ['id' => 'evt_1', 'type' => 'payment_intent.succeeded', 'data' => ['object' => $pi]];

        $this->webhook($event)->assertOk();
        $this->webhook($event)->assertOk(); // duplicate delivery

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame($pi['latest_charge'], $order->stripe_charge_id);
        $this->assertSame(49, $this->mug->fresh()->stock);
    }

    public function test_webhook_with_bad_signature_is_rejected(): void
    {
        $this->webhook(['id' => 'evt_x', 'type' => 'payment_intent.succeeded', 'data' => ['object' => []]], 'forged')
            ->assertStatus(400);
    }

    public function test_account_updated_webhook_enables_transfers(): void
    {
        $seller = Seller::factory()->create(['stripe_account_id' => 'acct_new']);

        $this->webhook(['id' => 'evt_2', 'type' => 'account.updated', 'data' => ['object' => [
            'id' => 'acct_new', 'capabilities' => ['transfers' => 'active'], 'payouts_enabled' => true, 'details_submitted' => true,
        ]]])->assertOk();

        $this->assertTrue($seller->fresh()->canReceiveTransfers());
    }

    public function test_async_refund_failure_after_transfer_restores_the_seller(): void
    {
        $this->stripe->refundStatus = 'pending';
        $order = $this->paidOrder();
        app(PayoutService::class)->release($this->sellerOrder($order, $this->sellerA), force: true);

        $refund = app(RefundService::class)->refund($order->fresh(), [$this->item($order, $this->mug) => 1])->sole();
        $this->assertSame(RefundStatus::Processing, $refund->status);
        $this->assertSame(1620, $this->stripe->reversals[0]['amount']);

        // Days later Stripe says the refund failed: the customer kept the money,
        // so the seller gets back what we reversed.
        $this->webhook(['id' => 'evt_3', 'type' => 'refund.failed', 'data' => ['object' => [
            'id' => $refund->stripe_refund_id, 'status' => 'failed', 'failure_reason' => 'expired_or_canceled_card',
        ]]])->assertOk();

        $refund->refresh();
        $this->assertSame(RefundStatus::Failed, $refund->status);

        $a = $this->sellerOrder($order, $this->sellerA);
        $this->assertSame(0, $a->refunded_amount);
        $this->assertSame(0, $a->reversed_amount);
        $this->assertSame(TransferStatus::Transferred, $a->transfer_status);
        $this->assertSame(1620, last($this->stripe->transfers)['amount']);
        $this->assertSame(0, $order->fresh()->amount_refunded);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_admin_can_refund_through_the_ui_and_others_cannot(): void
    {
        $order = $this->paidOrder();
        $payload = ['items' => [$this->item($order, $this->mug) => 1], 'extra' => [$this->sellerOrder($order, $this->sellerB)->id => '2.50']];

        $this->actingAs($this->customer)->post(route('admin.refunds.store', $order), $payload)->assertForbidden();

        $this->actingAs($this->admin())
            ->post(route('admin.refunds.store', $order), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1800 + 250, $order->fresh()->amount_refunded);
        $this->actingAs($this->admin())->get(route('admin.orders.show', $order))->assertOk()->assertSee('Before transfer');
    }

    public function test_scheduled_payouts_wait_for_fulfilment_and_the_hold_window(): void
    {
        $order = $this->paidOrder();
        $a = $this->sellerOrder($order, $this->sellerA);

        $this->assertCount(0, app(PayoutService::class)->releaseDue()); // not fulfilled

        $this->actingAs($this->sellerA->user)->post(route('seller.orders.fulfil', $a))->assertRedirect();
        $this->assertSame(SellerOrderStatus::Fulfilled, $a->fresh()->status);
        $this->assertCount(0, app(PayoutService::class)->releaseDue()); // inside hold window

        $this->travel(config('marketplace.payout_hold_days') + 1)->days();
        $this->artisan('marketplace:release-payouts')->assertSuccessful();

        $this->assertSame(TransferStatus::Transferred, $a->fresh()->transfer_status);
        $this->assertSame(TransferStatus::Pending, $this->sellerOrder($order, $this->sellerB)->transfer_status);
    }

    public function test_pages_render(): void
    {
        $order = $this->paidOrder();

        $this->get('/')->assertOk();
        $this->get('/shop')->assertOk()->assertSee('Mug');
        $this->get(route('shop.show', $this->mug))->assertOk()->assertSee('Mug');
        $this->get(route('makers.show', $this->sellerA))->assertOk();
        $this->get('/makers')->assertOk();
        $this->get('/how-it-works')->assertOk();
        $this->get('/credits')->assertOk();
        $this->actingAs($this->customer)->get(route('orders.show', $order))->assertOk();
        $this->actingAs($this->sellerA->user)->get(route('seller.dashboard'))->assertOk();
        $this->actingAs($this->sellerA->user)->get(route('seller.orders.show', $this->sellerOrder($order, $this->sellerA)))->assertOk();
        $this->actingAs($this->sellerB->user)->get(route('seller.orders.show', $this->sellerOrder($order, $this->sellerA)))->assertNotFound();
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($this->sellerA->user)->get(route('seller.orders.index'))->assertOk();
        $this->actingAs($this->sellerA->user)->get(route('seller.products.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.sellers.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ledger.index'))->assertOk();
    }
}
