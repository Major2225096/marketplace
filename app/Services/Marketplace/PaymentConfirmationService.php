<?php

namespace App\Services\Marketplace;

use App\Enums\LedgerType;
use App\Enums\OrderStatus;
use App\Enums\SellerOrderStatus;
use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\Product;
use App\Payments\Data\PaymentIntentData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Marks an order paid. It is called from both the webhook and the checkout return URL,
 * so it must be safe to call more than once.
 */
class PaymentConfirmationService
{
    /** @return bool true if this call changed the order */
    public function markPaid(Order $order, PaymentIntentData $intent): bool
    {
        if (! $intent->succeeded() || $intent->id !== $order->stripe_payment_intent_id) {
            return false;
        }

        return DB::transaction(function () use ($order, $intent) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status->isPaid()) {
                return false;
            }

            if ($intent->amount !== $order->total) {
                Log::critical('PaymentIntent amount mismatch', ['order' => $order->number, 'intent' => $intent->id]);

                return false;
            }

            $order->update([
                'status' => OrderStatus::Paid,
                'stripe_charge_id' => $intent->latestChargeId,
                'paid_at' => now(),
            ]);

            LedgerEntry::record(LedgerType::Charge, $order->total, 'Customer payment captured', order: $order, stripeObjectId: $intent->latestChargeId);

            foreach ($order->sellerOrders as $sellerOrder) {
                $sellerOrder->update(['status' => SellerOrderStatus::Paid]);
                LedgerEntry::record(
                    LedgerType::PlatformFee,
                    $sellerOrder->platform_fee,
                    "Commission {$this->percent($sellerOrder->commission_bps)} kept by platform; maker owed ".\App\Support\Money::format($sellerOrder->seller_amount, $order->currency),
                    $sellerOrder,
                );
            }

            foreach ($order->items as $item) {
                Product::whereKey($item->product_id)
                    ->where('stock', '>=', $item->quantity)
                    ->decrement('stock', $item->quantity);
            }

            return true;
        });
    }

    public function markFailed(Order $order): void
    {
        if ($order->status === OrderStatus::AwaitingPayment) {
            $order->update(['status' => OrderStatus::PaymentFailed]);
        }
    }

    private function percent(int $bps): string
    {
        return rtrim(rtrim(number_format($bps / 100, 2), '0'), '.').'%';
    }
}
