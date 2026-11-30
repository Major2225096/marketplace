<?php

namespace App\Payments\Data;

final readonly class RefundData
{
    public function __construct(
        public string $id,
        public string $status, // succeeded | pending | requires_action | failed | canceled
    ) {}

    public function failed(): bool
    {
        return in_array($this->status, ['failed', 'canceled'], true);
    }
}
