<?php

namespace App\Payments\Data;

final readonly class PaymentIntentData
{
    public function __construct(
        public string $id,
        public string $status,
        public int $amount,
        public ?string $clientSecret = null,
        public ?string $latestChargeId = null,
    ) {}

    public function succeeded(): bool
    {
        return $this->status === 'succeeded';
    }
}
