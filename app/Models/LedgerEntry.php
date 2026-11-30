<?php

namespace App\Models;

use App\Enums\LedgerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerEntry extends Model
{
    protected $fillable = [
        'order_id', 'seller_order_id', 'seller_id', 'type', 'amount', 'stripe_object_id', 'description',
    ];

    protected function casts(): array
    {
        return ['type' => LedgerType::class, 'amount' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public static function record(
        LedgerType $type,
        int $amount,
        string $description,
        ?SellerOrder $sellerOrder = null,
        ?Order $order = null,
        ?string $stripeObjectId = null,
    ): self {
        return self::create([
            'type' => $type,
            'amount' => $amount,
            'description' => $description,
            'order_id' => $order?->id ?? $sellerOrder?->order_id,
            'seller_order_id' => $sellerOrder?->id,
            'seller_id' => $sellerOrder?->seller_id,
            'stripe_object_id' => $stripeObjectId,
        ]);
    }
}
