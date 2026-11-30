<?php

namespace App\Enums;

/**
 * Lifecycle of the money owed to one seller for one order.
 *
 * pending            -> funds sit in the platform balance, nothing sent yet
 * transferred        -> a Stripe Transfer moved the seller's net to their account
 * partially_reversed -> part of that Transfer was pulled back after a refund
 * reversed           -> the whole Transfer was pulled back
 * canceled           -> everything was refunded before a transfer happened
 */
enum TransferStatus: string
{
    case Pending = 'pending';
    case Transferred = 'transferred';
    case PartiallyReversed = 'partially_reversed';
    case Reversed = 'reversed';
    case Canceled = 'canceled';

    public function hasTransferred(): bool
    {
        return in_array($this, [self::Transferred, self::PartiallyReversed, self::Reversed], true);
    }

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }
}
