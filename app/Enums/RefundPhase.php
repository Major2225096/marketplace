<?php

namespace App\Enums;

enum RefundPhase: string
{
    /** Seller has not been paid yet: refund the charge and shrink the future transfer. */
    case BeforeTransfer = 'before_transfer';

    /** Seller was already paid: refund the charge and claw back via a Transfer Reversal. */
    case AfterTransfer = 'after_transfer';

    public function label(): string
    {
        return $this === self::BeforeTransfer ? 'Before transfer' : 'After transfer';
    }
}
