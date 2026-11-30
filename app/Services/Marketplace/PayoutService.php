<?php

namespace App\Services\Marketplace;

use App\Enums\LedgerType;
use App\Enums\SellerOrderStatus;
use App\Enums\TransferStatus;
use App\Models\LedgerEntry;
use App\Models\Seller;
use App\Models\SellerOrder;
use App\Payments\GatewayResolver;
use App\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sends each seller their net share with a Stripe Transfer.
 *
 * The transfer is not made at payment time. Funds are held on the platform until the
 * seller fulfils the order and the hold window passes. Refunds inside that window only
 * need a Refund; refunds after it also need a Transfer Reversal (see RefundService).
 */
class PayoutService
{
    public function __construct(private readonly GatewayResolver $gateways) {}

    /**
     * @param  bool  $force  admin override: skip the fulfilment / hold-window check
     */
    public function release(SellerOrder $sellerOrder, bool $force = false): SellerOrder
    {
        // Same lock the RefundService takes, so a refund and a transfer for the same
        // seller order can never interleave.
        return Cache::lock($sellerOrder->lockKey(), 120)->block(20, function () use ($sellerOrder, $force) {
            $sellerOrder->refresh()->load('order', 'seller');

            $this->assertReleasable($sellerOrder, $force);

            $net = $sellerOrder->sellerNetRemaining();

            if ($net <= 0) {
                $sellerOrder->update(['transfer_status' => TransferStatus::Canceled]);

                return $sellerOrder;
            }

            // A seller-level lock guards outstanding_debt, which can be netted by any
            // of the seller's orders.
            return Cache::lock('seller:'.$sellerOrder->seller_id, 120)->block(20, function () use ($sellerOrder, $net) {
                $seller = $sellerOrder->seller->refresh();
                $recover = min($seller->outstanding_debt, $net);
                $amount = $net - $recover;
                $transferId = null;

                if ($amount > 0) {
                    $transferId = $this->gateways->for($sellerOrder->order)->createTransfer(
                        amount: $amount,
                        currency: $sellerOrder->order->currency,
                        destinationAccountId: $seller->stripe_account_id,
                        sourceTransaction: $sellerOrder->order->stripe_charge_id,
                        transferGroup: $sellerOrder->order->transfer_group,
                        metadata: [
                            'order_number' => $sellerOrder->order->number,
                            'seller_order_id' => $sellerOrder->id,
                            'debt_recovered' => $recover,
                        ],
                        // Amount is part of the key: if a refund changes the amount between
                        // a failed attempt and a retry, Stripe must not replay the old request.
                        idempotencyKey: "transfer-{$sellerOrder->order->number}-{$sellerOrder->id}-{$amount}",
                    );
                }

                DB::transaction(function () use ($sellerOrder, $seller, $amount, $recover, $transferId) {
                    if ($recover > 0) {
                        Seller::whereKey($seller->id)->decrement('outstanding_debt', $recover);
                        LedgerEntry::record(LedgerType::DebtRecovered, $recover, 'Withheld from transfer to settle earlier seller debt', $sellerOrder);
                    }

                    $sellerOrder->update([
                        'transfer_status' => TransferStatus::Transferred,
                        'stripe_transfer_id' => $transferId,
                        'transferred_amount' => $amount,
                        'debt_recovered' => $recover,
                        'transferred_at' => now(),
                    ]);

                    if ($amount > 0) {
                        LedgerEntry::record(LedgerType::Transfer, -$amount, "Transfer to {$seller->store_name}", $sellerOrder, stripeObjectId: $transferId);
                    }
                });

                return $sellerOrder->refresh();
            });
        });
    }

    /**
     * Called by the scheduler: pay out everything whose hold window has passed.
     *
     * @return Collection<int, SellerOrder>
     */
    public function releaseDue(): Collection
    {
        return SellerOrder::query()
            ->where('status', SellerOrderStatus::Fulfilled)
            ->where('transfer_status', TransferStatus::Pending)
            ->where('transfer_eligible_at', '<=', now())
            ->get()
            ->filter(function (SellerOrder $sellerOrder) {
                try {
                    $this->release($sellerOrder);

                    return true;
                } catch (MarketplaceException|PaymentGatewayException $e) {
                    Log::warning('Payout skipped', ['seller_order' => $sellerOrder->id, 'error' => $e->getMessage()]);

                    return false;
                }
            })
            ->values();
    }

    private function assertReleasable(SellerOrder $sellerOrder, bool $force): void
    {
        if ($sellerOrder->transfer_status !== TransferStatus::Pending) {
            throw new MarketplaceException("Transfer already {$sellerOrder->transfer_status->label()}.");
        }
        if (! $sellerOrder->order->status->isPaid()) {
            throw new MarketplaceException('The order has not been paid.');
        }
        if (! $sellerOrder->seller->canReceiveTransfers()) {
            throw new MarketplaceException('Seller has not finished Stripe onboarding.');
        }
        if (! $sellerOrder->order->is_demo && $sellerOrder->seller->hasDemoAccount()) {
            throw new MarketplaceException("{$sellerOrder->seller->store_name} is a showcase maker with a simulated Stripe account. Log in as the maker and connect a real Stripe account to receive this payout.");
        }
        if ($force) {
            return;
        }
        if ($sellerOrder->status !== SellerOrderStatus::Fulfilled) {
            throw new MarketplaceException('Seller has not fulfilled this order yet.');
        }
        if ($sellerOrder->transfer_eligible_at?->isFuture()) {
            throw new MarketplaceException('Still inside the payout hold window.');
        }
    }
}
