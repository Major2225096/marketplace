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
        'slug', 'tagline', 'bio', 'location', 'founded_year', 'banner_path',
    ];

    public const DEMO_ACCOUNT_PREFIX = 'acct_demo_';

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

    /** Seeded showcase makers start with a simulated account until they onboard for real. */
    public function hasDemoAccount(): bool
    {
        return str_starts_with((string) $this->stripe_account_id, self::DEMO_ACCOUNT_PREFIX);
    }

    public function bannerUrl(): string
    {
        return $this->banner_path ? asset($this->banner_path) : asset('images/hero.jpg');
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->store_name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
    }

    public function getRouteKey(): mixed
    {
        return $this->slug ?? $this->getKey();
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->where('slug', $value)->orWhere('id', ctype_digit((string) $value) ? $value : 0)->first();
    }

    /** A seller can only be paid once Stripe has activated the transfers capability. */
    public function canReceiveTransfers(): bool
    {
        return $this->stripe_account_id !== null && $this->transfers_enabled;
    }
}
