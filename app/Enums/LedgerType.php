<?php

namespace App\Enums;

enum LedgerType: string
{
    case Charge = 'charge';
    case PlatformFee = 'platform_fee';
    case Transfer = 'transfer';
    case DebtRecovered = 'debt_recovered';
    case Refund = 'refund';
    case TransferReversal = 'transfer_reversal';
    case SellerDebt = 'seller_debt';
    case RefundFailed = 'refund_failed';
    case TransferRestored = 'transfer_restored';

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }
}
