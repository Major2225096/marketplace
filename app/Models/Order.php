<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'number', 'status', 'currency', 'total', 'amount_refunded',
        'transfer_group', 'stripe_payment_intent_id', 'stripe_charge_id', 'paid_at',
        'is_demo', 'shipping_name', 'shipping_line1', 'shipping_city', 'shipping_postcode',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total' => 'integer',
            'amount_refunded' => 'integer',
            'paid_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sellerOrders(): HasMany
    {
        return $this->hasMany(SellerOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function refundableAmount(): int
    {
        return $this->total - $this->amount_refunded;
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
