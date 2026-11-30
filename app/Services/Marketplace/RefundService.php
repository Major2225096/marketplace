<?php

namespace App\Services\Marketplace;

use App\Enums\LedgerType;
use App\Enums\OrderStatus;
use App\Enums\RefundPhase;
use App\Enums\RefundStatus;
use App\Enums\ReversalStatus;
use App\Enums\SellerOrderStatus;
use App\Enums\TransferStatus;
use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Models\Seller;
use App\Models\SellerOrder;
use App\Models\User;
use App\Payments\GatewayResolver;
use App\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Partial (or full) refunds of a multi-seller payment.
 *
 * A refund always targets one seller order, because each seller's money moves on its
 * own timeline. A request covering several sellers becomes one Stripe Refund per seller.
 *
 *  BEFORE the seller's transfer
 *    1. Refund the customer from the PaymentIntent (platform balance).
 *    2. Lower what the seller is owed. The later transfer only sends the remaining net.
 *       Nothing is clawed back, because nothing has left the platform yet.
 *
 *  AFTER the seller's transfer
 *    1. Refund the customer first: they are made whole whatever the seller's balance.
 *    2. Create a Transfer Reversal for the seller's share of the refund.
 *    3. If the reversal fails (e.g. the seller already paid out and their balance is
 *       short), record the shortfall as seller debt. It is netted from their next transfer.
 */
class RefundService
{
    public function __construct(
        private readonly GatewayResolver $gateways,
        private readonly CommissionCalculator $calculator,
    ) {}

    /**
     * @param  array<int,int>  $itemQuantities  order_item_id => quantity to refund
     * @param  array<int,int>  $extraAmounts  seller_order_id => extra cents not tied to an item (e.g. goodwill credit)
     * @return Collection<int, Refund>
     */
    public function refund(Order $order, array $itemQuantities, array $extraAmounts = [], ?User $actor = null, ?string $reason = null): Collection
    {
        if (! $order->status->isPaid()) {
            throw new MarketplaceException('Only paid orders can be refunded.');
        }

        $itemQuantities = array_filter(array_map('intval', $itemQuantities), fn ($q) => $q > 0);
        $extraAmounts = array_filter(array_map('intval', $extraAmounts), fn ($a) => $a > 0);

        $items = $order->items()->whereKey(array_keys($itemQuantities))->get()->keyBy('id');

        if ($items->count() !== count($itemQuantities)) {
            throw new MarketplaceException('One or more items do not belong to this order.');
        }

        $sellerOrderIds = $items->pluck('seller_order_id')->merge(array_keys($extraAmounts))->unique();
        $sellerOrders = $order->sellerOrders()->whereKey($sellerOrderIds)->get();

        if ($sellerOrders->count() !== $sellerOrderIds->count()) {
            throw new MarketplaceException('Unknown seller order for this order.');
        }
        if ($sellerOrders->isEmpty()) {
            throw new MarketplaceException('Choose at least one item or amount to refund.');
        }

        // Validate everything first, so a bad line can't leave a half-refunded request.
        $plans = $sellerOrders->map(function (SellerOrder $so) use ($items, $itemQuantities, $extraAmounts) {
            $lines = $items->where('seller_order_id', $so->id)
                ->mapWithKeys(fn (OrderItem $i) => [$i->id => $itemQuantities[$i->id]])
                ->all();

            $this->amountFor($so, $lines, $extraAmounts[$so->id] ?? 0);

            return [$so, $lines, $extraAmounts[$so->id] ?? 0];
        });

        return $plans->map(fn (array $plan) => $this->refundSellerOrder($plan[0], $plan[1], $plan[2], $actor, $reason));
    }

    /**
     * @param  array<int,int>  $lines  order_item_id => quantity, all belonging to $sellerOrder
     */
    public function refundSellerOrder(SellerOrder $sellerOrder, array $lines, int $extraAmount = 0, ?User $actor = null, ?string $reason = null): Refund
    {
        return Cache::lock($sellerOrder->lockKey(), 120)->block(20, function () use ($sellerOrder, $lines, $extraAmount, $actor, $reason) {
            $sellerOrder->refresh()->load('order', 'seller');
            $order = $sellerOrder->order;

            // Re-validate under the lock: another refund may have just run.
            $amount = $this->amountFor($sellerOrder, $lines, $extraAmount);
            [$sellerPortion, $platformPortion] = $this->calculator->allocateRefund($sellerOrder, $amount);

            $phase = $sellerOrder->transfer_status->hasTransferred()
                ? RefundPhase::AfterTransfer
                : RefundPhase::BeforeTransfer;

            // 1. Write the intent locally first. Its id becomes the Stripe idempotency key,
            //    so a crash and retry can't refund twice.
            $refund = DB::transaction(function () use ($sellerOrder, $lines, $amount, $sellerPortion, $platformPortion, $phase, $actor, $reason) {
                $refund = Refund::create([
                    'order_id' => $sellerOrder->order_id,
                    'seller_order_id' => $sellerOrder->id,
                    'created_by' => $actor?->id,
                    'amount' => $amount,
                    'seller_portion' => $sellerPortion,
                    'platform_portion' => $platformPortion,
                    'phase' => $phase,
                    'status' => RefundStatus::Pending,
                    'reversal_status' => ReversalStatus::NotRequired,
                    'reason' => $reason,
                ]);

                $items = $sellerOrder->items()->whereKey(array_keys($lines))->get();
                foreach ($items as $item) {
                    $refund->items()->create([
                        'order_item_id' => $item->id,
                        'quantity' => $lines[$item->id],
                        'amount' => $item->unit_price * $lines[$item->id],
                    ]);
                }

                return $refund;
            });

            // 2. Refund the customer.
            try {
                $result = $this->gateways->for($order)->createRefund(
                    paymentIntentId: $order->stripe_payment_intent_id,
                    amount: $amount,
                    metadata: [
                        'order_number' => $order->number,
                        'seller_order_id' => $sellerOrder->id,
                        'refund_id' => $refund->id,
                        'phase' => $phase->value,
                    ],
                    idempotencyKey: "refund-{$order->number}-{$refund->id}",
                );
            } catch (PaymentGatewayException $e) {
                $refund->update(['status' => RefundStatus::Failed, 'failure_message' => $e->getMessage()]);

                throw new MarketplaceException('Stripe rejected the refund: '.$e->getMessage(), 0, $e);
            }

            if ($result->failed()) {
                $refund->update(['status' => RefundStatus::Failed, 'stripe_refund_id' => $result->id, 'failure_message' => "Stripe status: {$result->status}"]);

                throw new MarketplaceException("Stripe refund {$result->status}.");
            }

            // 3. Book it.
            DB::transaction(function () use ($refund, $result, $sellerOrder, $order, $lines, $amount, $sellerPortion, $platformPortion, $phase) {
                $refund->update([
                    'stripe_refund_id' => $result->id,
                    'status' => $result->status === 'succeeded' ? RefundStatus::Succeeded : RefundStatus::Processing,
                ]);

                foreach ($lines as $itemId => $qty) {
                    OrderItem::whereKey($itemId)->increment('refunded_quantity', $qty);
                }

                $sellerOrder->refunded_amount += $amount;
                $sellerOrder->seller_refunded_amount += $sellerPortion;
                $sellerOrder->platform_fee_refunded += $platformPortion;

                if ($sellerOrder->refundableAmount() === 0) {
                    $sellerOrder->status = SellerOrderStatus::Refunded;
                }

                // Before transfer: if the seller is now owed nothing, there is nothing to send.
                if ($phase === RefundPhase::BeforeTransfer && $sellerOrder->sellerNetRemaining() === 0) {
                    $sellerOrder->transfer_status = TransferStatus::Canceled;
                }

                $sellerOrder->save();

                $order->increment('amount_refunded', $amount);
                $this->syncOrderStatus($order->refresh());

                LedgerEntry::record(
                    LedgerType::Refund,
                    -$amount,
                    "Refund ".strtolower($phase->label()).": maker ".\App\Support\Money::format($sellerPortion, $order->currency)." / platform ".\App\Support\Money::format($platformPortion, $order->currency),
                    $sellerOrder,
                    stripeObjectId: $result->id,
                );
            });

            // 4. After transfer only: get the seller's share back.
            if ($phase === RefundPhase::AfterTransfer) {
                $this->clawBack($sellerOrder->refresh(), $refund->refresh());
            }

            return $refund->refresh();
        });
    }

    /**
     * Webhook path: Stripe settled a refund we booked as "processing".
     */
    public function markSucceeded(Refund $refund): void
    {
        if ($refund->status === RefundStatus::Processing) {
            $refund->update(['status' => RefundStatus::Succeeded]);
        }
    }

    /**
     * Webhook path: a refund that Stripe accepted later failed (e.g. the card was closed).
     * Undo the booking and give the seller back anything we reversed from them.
     */
    public function handleAsyncFailure(Refund $refund, string $reason): void
    {
        $sellerOrder = $refund->sellerOrder;

        Cache::lock($sellerOrder->lockKey(), 120)->block(20, function () use ($refund, $sellerOrder, $reason) {
            $refund->refresh();
            $sellerOrder->refresh()->load('order', 'seller');

            if ($refund->status === RefundStatus::Failed) {
                return;
            }

            if ($refund->status === RefundStatus::Pending) {
                // Never booked: nothing to undo.
                $refund->update(['status' => RefundStatus::Failed, 'failure_message' => $reason]);

                return;
            }

            $restoreTransferId = null;
            $note = $reason;

            if ($refund->reversal_status === ReversalStatus::Succeeded && $refund->reversal_amount > 0) {
                try {
                    $restoreTransferId = $this->gateways->for($sellerOrder->order)->createTransfer(
                        amount: $refund->reversal_amount,
                        currency: $sellerOrder->order->currency,
                        destinationAccountId: $sellerOrder->seller->stripe_account_id,
                        sourceTransaction: $sellerOrder->order->stripe_charge_id,
                        transferGroup: $sellerOrder->order->transfer_group,
                        metadata: ['restores_refund_id' => $refund->id],
                        idempotencyKey: "restore-refund-{$sellerOrder->order->number}-{$refund->id}",
                    );
                } catch (PaymentGatewayException $e) {
                    $note .= ' | Could not restore reversed funds to seller, manual action needed: '.$e->getMessage();
                    Log::error('Failed to restore reversal after refund failure', ['refund' => $refund->id, 'error' => $e->getMessage()]);
                }
            }

            DB::transaction(function () use ($refund, $sellerOrder, $restoreTransferId, $note) {
                foreach ($refund->items as $refundItem) {
                    OrderItem::whereKey($refundItem->order_item_id)->decrement('refunded_quantity', $refundItem->quantity);
                }

                $sellerOrder->refunded_amount -= $refund->amount;
                $sellerOrder->seller_refunded_amount -= $refund->seller_portion;
                $sellerOrder->platform_fee_refunded -= $refund->platform_portion;
                $sellerOrder->status = $sellerOrder->fulfilled_at ? SellerOrderStatus::Fulfilled : SellerOrderStatus::Paid;

                if ($sellerOrder->transfer_status === TransferStatus::Canceled && $sellerOrder->sellerNetRemaining() > 0) {
                    $sellerOrder->transfer_status = TransferStatus::Pending;
                }

                if ($restoreTransferId !== null) {
                    $sellerOrder->reversed_amount -= $refund->reversal_amount;
                    $sellerOrder->transfer_status = $sellerOrder->reversed_amount > 0
                        ? TransferStatus::PartiallyReversed
                        : TransferStatus::Transferred;
                    LedgerEntry::record(LedgerType::TransferRestored, -$refund->reversal_amount, 'Reversed funds sent back to seller', $sellerOrder, stripeObjectId: $restoreTransferId);
                }

                $sellerOrder->save();

                if ($refund->debt_amount > 0) {
                    $seller = $sellerOrder->seller->refresh();
                    Seller::whereKey($seller->id)->decrement('outstanding_debt', min($refund->debt_amount, $seller->outstanding_debt));
                }

                $order = $sellerOrder->order;
                $order->decrement('amount_refunded', $refund->amount);
                $this->syncOrderStatus($order->refresh());

                $refund->update(['status' => RefundStatus::Failed, 'failure_message' => $note]);

                LedgerEntry::record(LedgerType::RefundFailed, $refund->amount, 'Refund failed at Stripe; money stays with platform', $sellerOrder, stripeObjectId: $refund->stripe_refund_id);
            });
        });
    }

    private function clawBack(SellerOrder $sellerOrder, Refund $refund): void
    {
        $reversal = min($refund->seller_portion, $sellerOrder->reversibleAmount());
        $debt = $refund->seller_portion - $reversal;
        $updates = [];

        if ($reversal > 0) {
            try {
                $reversalId = $this->gateways->for($sellerOrder->order)->reverseTransfer(
                    transferId: $sellerOrder->stripe_transfer_id,
                    amount: $reversal,
                    metadata: ['refund_id' => $refund->id, 'order_number' => $sellerOrder->order->number],
                    idempotencyKey: "reversal-{$sellerOrder->order->number}-{$refund->id}",
                );

                $sellerOrder->reversed_amount += $reversal;
                $sellerOrder->transfer_status = $sellerOrder->reversed_amount >= $sellerOrder->transferred_amount
                    ? TransferStatus::Reversed
                    : TransferStatus::PartiallyReversed;
                $sellerOrder->save();

                $updates += [
                    'reversal_status' => ReversalStatus::Succeeded,
                    'reversal_amount' => $reversal,
                    'stripe_reversal_id' => $reversalId,
                ];

                LedgerEntry::record(LedgerType::TransferReversal, $reversal, 'Seller share clawed back from connected account', $sellerOrder, stripeObjectId: $reversalId);
            } catch (PaymentGatewayException $e) {
                // The customer already has their money. Don't fail the refund: move the
                // shortfall to seller debt and recover it from the next transfer.
                Log::warning('Transfer reversal failed, recording seller debt', ['refund' => $refund->id, 'error' => $e->getMessage()]);

                $debt += $reversal;
                $updates += [
                    'reversal_status' => ReversalStatus::Failed,
                    'failure_message' => 'Transfer reversal failed: '.$e->getMessage(),
                ];
            }
        }

        if ($debt > 0) {
            Seller::whereKey($sellerOrder->seller_id)->increment('outstanding_debt', $debt);
            $updates['debt_amount'] = $debt;
            LedgerEntry::record(LedgerType::SellerDebt, $debt, 'Seller share could not be reversed; owed to platform', $sellerOrder);
        }

        if ($updates !== []) {
            $refund->update($updates);
        }
    }

    /**
     * @param  array<int,int>  $lines
     */
    private function amountFor(SellerOrder $sellerOrder, array $lines, int $extraAmount): int
    {
        $amount = $extraAmount;
        $items = $sellerOrder->items()->whereKey(array_keys($lines))->get()->keyBy('id');

        foreach ($lines as $itemId => $qty) {
            $item = $items->get($itemId);

            if (! $item) {
                throw new MarketplaceException('Item does not belong to this seller order.');
            }
            if ($qty > $item->refundableQuantity()) {
                throw new MarketplaceException("Only {$item->refundableQuantity()} of \"{$item->product_name}\" can still be refunded.");
            }

            $amount += $item->unit_price * $qty;
        }

        if ($amount <= 0) {
            throw new MarketplaceException('Refund amount must be greater than zero.');
        }
        if ($amount > $sellerOrder->refundableAmount()) {
            throw new MarketplaceException('Refund exceeds the amount still refundable for this seller.');
        }

        return $amount;
    }

    private function syncOrderStatus(Order $order): void
    {
        $status = match (true) {
            $order->amount_refunded <= 0 => OrderStatus::Paid,
            $order->amount_refunded >= $order->total => OrderStatus::Refunded,
            default => OrderStatus::PartiallyRefunded,
        };

        if ($order->status !== $status) {
            $order->update(['status' => $status]);
        }
    }
}
