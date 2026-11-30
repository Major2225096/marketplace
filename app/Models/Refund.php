<?php

namespace App\Models;

use App\Enums\RefundPhase;
use App\Enums\RefundStatus;
use App\Enums\ReversalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Refund extends Model
{
    protected $fillable = [
        'order_id', 'seller_order_id', 'created_by', 'amount', 'seller_portion', 'platform_portion',
        'phase', 'status', 'stripe_refund_id', 'reversal_status', 'reversal_amount',
        'stripe_reversal_id', 'debt_amount', 'reason', 'failure_message',
    ];

    protected function casts(): array
    {
        return [
            'phase' => RefundPhase::class,
            'status' => RefundStatus::class,
            'reversal_status' => ReversalStatus::class,
            'amount' => 'integer',
            'seller_portion' => 'integer',
            'platform_portion' => 'integer',
            'reversal_amount' => 'integer',
            'debt_amount' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function sellerOrder(): BelongsTo
    {
        return $this->belongsTo(SellerOrder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RefundItem::class);
    }
}
