<?php

namespace App\Services\Marketplace;

use App\Models\SellerOrder;

/**
 * All the integer money math in one place. Amounts are in cents and splits always add up
 * exactly: rounding leftovers are never lost or created.
 */
class CommissionCalculator
{
    /**
     * Split a seller subtotal into [platformFee, sellerAmount].
     *
     * @return array{0:int,1:int}
     */
    public function split(int $subtotal, int $commissionBps): array
    {
        $platformFee = intdiv($subtotal * $commissionBps + 5_000, 10_000); // round half up

        return [$platformFee, $subtotal - $platformFee];
    }

    /**
     * Decide how much of a refund comes out of the seller's share and how much out of
     * the platform's commission. The commission is returned proportionally, so the seller
     * and the platform each give back their share of the refunded money.
     *
     * When the refund empties the seller order, the exact remaining amounts are used so
     * rounding from earlier partial refunds can't leave a stray cent behind.
     *
     * @return array{0:int,1:int} [sellerPortion, platformPortion]
     */
    public function allocateRefund(SellerOrder $sellerOrder, int $amount): array
    {
        $sellerRemaining = $sellerOrder->sellerNetRemaining();
        $platformRemaining = $sellerOrder->platform_fee - $sellerOrder->platform_fee_refunded;

        if ($amount >= $sellerOrder->refundableAmount()) {
            return [$sellerRemaining, $platformRemaining];
        }

        $sellerPortion = intdiv(
            $amount * $sellerOrder->seller_amount + intdiv($sellerOrder->subtotal, 2),
            max(1, $sellerOrder->subtotal),
        );
        $sellerPortion = min($sellerPortion, $sellerRemaining);
        $platformPortion = $amount - $sellerPortion;

        // Keep both sides within what is left of them.
        if ($platformPortion > $platformRemaining) {
            $sellerPortion += $platformPortion - $platformRemaining;
            $platformPortion = $platformRemaining;
        }

        return [$sellerPortion, $platformPortion];
    }
}
