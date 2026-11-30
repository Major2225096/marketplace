<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seller extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'store_name', 'stripe_account_id', 'transfers_enabled',
        'payouts_enabled', 'details_submitted', 'commission_bps', 'outstanding_debt',
    ];

    protected function casts(): array
    {
        return [
            'transfers_enabled' => 'boolean',
            'payouts_enabled' => 'boolean',
            'details_submitted' => 'boolean',
            'commission_bps' => 'integer',
            'outstanding_debt' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function sellerOrders(): HasMany
    {
        return $this->hasMany(SellerOrder::class);
    }

    /** A seller can only be paid once Stripe has activated the transfers capability. */
    public function canReceiveTransfers(): bool
    {
        return $this->stripe_account_id !== null && $this->transfers_enabled;
    }
}
