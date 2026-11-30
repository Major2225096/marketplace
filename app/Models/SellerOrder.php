<?php

namespace App\Models;

use App\Enums\SellerOrderStatus;
use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One seller's slice of a customer order. Every Stripe transfer, refund split and
 * reversal is tracked at this level.
 */
class SellerOrder extends Model
{
    protected $fillable = [
        'order_id', 'seller_id', 'status', 'commission_bps', 'subtotal', 'platform_fee',
        'seller_amount', 'refunded_amount', 'seller_refunded_amount', 'platform_fee_refunded',
        'transfer_status', 'stripe_transfer_id', 'transferred_amount', 'reversed_amount',
        'debt_recovered', 'fulfilled_at', 'transfer_eligible_at', 'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SellerOrderStatus::class,
            'transfer_status' => TransferStatus::class,
            'commission_bps' => 'integer',
            'subtotal' => 'integer',
            'platform_fee' => 'integer',
            'seller_amount' => 'integer',
            'refunded_amount' => 'integer',
            'seller_refunded_amount' => 'integer',
            'platform_fee_refunded' => 'integer',
            'transferred_amount' => 'integer',
            'reversed_amount' => 'integer',
            'debt_recovered' => 'integer',
            'fulfilled_at' => 'datetime',
            'transfer_eligible_at' => 'datetime',
            'transferred_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /** Customer money attributable to this seller that can still be refunded. */
    public function refundableAmount(): int
    {
        return $this->subtotal - $this->refunded_amount;
    }

    /** What the seller is owed right now, before any debt netting. */
    public function sellerNetRemaining(): int
    {
        return $this->seller_amount - $this->seller_refunded_amount;
    }

    /** Amount of the existing Transfer that can still be reversed. */
    public function reversibleAmount(): int
    {
        return $this->transferred_amount - $this->reversed_amount;
    }

    public function lockKey(): string
    {
        return 'seller-order:'.$this->getKey();
    }
}
