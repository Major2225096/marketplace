<?php

namespace App\Services\Marketplace;

use App\Enums\OrderStatus;
use App\Enums\SellerOrderStatus;
use App\Enums\TransferStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\PaymentIntentData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a multi-seller cart into one Order (one customer payment) plus one
 * SellerOrder per seller, then opens a single PaymentIntent for the total.
 */
class CheckoutService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly CommissionCalculator $calculator,
    ) {}

    /**
     * @param  array<int,int>  $lines  product_id => quantity
     * @return array{0: Order, 1: PaymentIntentData}
     */
    public function checkout(User $customer, array $lines): array
    {
        $lines = array_filter($lines, fn (int $qty) => $qty > 0);

        if ($lines === []) {
            throw new MarketplaceException('Your cart is empty.');
        }

        $products = Product::with('seller')->whereIn('id', array_keys($lines))->get()->keyBy('id');

        foreach ($lines as $productId => $qty) {
            $product = $products->get($productId);

            if (! $product || ! $product->is_active) {
                throw new MarketplaceException('A product in your cart is no longer available.');
            }
            if ($product->stock < $qty) {
                throw new MarketplaceException("Only {$product->stock} left of \"{$product->name}\".");
            }
            if (! $product->seller->canReceiveTransfers()) {
                throw new MarketplaceException("{$product->seller->store_name} can't accept orders yet (Stripe onboarding incomplete).");
            }
        }

        $currency = config('marketplace.currency');

        $order = DB::transaction(function () use ($customer, $lines, $products, $currency) {
            $number = 'ORD-'.strtoupper(Str::random(10));

            $order = Order::create([
                'user_id' => $customer->id,
                'number' => $number,
                'status' => OrderStatus::AwaitingPayment,
                'currency' => $currency,
                'total' => 0,
                'transfer_group' => 'ORDER-'.$number,
            ]);

            $total = 0;

            foreach ($products->groupBy('seller_id') as $sellerProducts) {
                $seller = $sellerProducts->first()->seller;
                $subtotal = $sellerProducts->sum(fn (Product $p) => $p->price * $lines[$p->id]);
                [$platformFee, $sellerAmount] = $this->calculator->split($subtotal, $seller->commission_bps);

                $sellerOrder = $order->sellerOrders()->create([
                    'seller_id' => $seller->id,
                    'status' => SellerOrderStatus::AwaitingPayment,
                    'commission_bps' => $seller->commission_bps,
                    'subtotal' => $subtotal,
                    'platform_fee' => $platformFee,
                    'seller_amount' => $sellerAmount,
                    'transfer_status' => TransferStatus::Pending,
                ]);

                foreach ($sellerProducts as $product) {
                    $sellerOrder->items()->create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $lines[$product->id],
                        'line_total' => $product->price * $lines[$product->id],
                    ]);
                }

                $total += $subtotal;
            }

            $order->update(['total' => $total]);

            return $order;
        });

        $intent = $this->gateway->createPaymentIntent(
            amount: $order->total,
            currency: $currency,
            transferGroup: $order->transfer_group,
            metadata: ['order_number' => $order->number, 'order_id' => $order->id],
            idempotencyKey: "order-{$order->number}-payment-intent",
        );

        $order->update(['stripe_payment_intent_id' => $intent->id]);

        return [$order->fresh(), $intent];
    }
}
