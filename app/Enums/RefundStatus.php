<?php

namespace App\Enums;

enum RefundStatus: string
{
    case Pending = 'pending';       // row created locally, Stripe not called yet / call in flight
    case Processing = 'processing'; // Stripe accepted it but has not settled (status=pending)
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
