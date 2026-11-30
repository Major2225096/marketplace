<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id', 'category_id', 'name', 'slug', 'description', 'price', 'stock', 'is_active',
        'image_path', 'rating', 'reviews_count', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'rating' => 'float',
            'reviews_count' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where('is_active', true)->where('stock', '>', 0);
    }

    public function imageUrl(): string
    {
        return $this->image_path ? asset($this->image_path) : asset('images/placeholder.svg');
    }

    /** Route by slug when there is one, id otherwise (products created in the seller UI). */
    public function getRouteKey(): mixed
    {
        return $this->slug ?? $this->getKey();
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->where('slug', $value)->orWhere('id', ctype_digit((string) $value) ? $value : 0)->first();
    }
}
