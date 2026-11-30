<?php

namespace App\Services\Marketplace;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/** Session cart: [product_id => quantity]. */
class CartService
{
    private const KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /** @return array<int,int> */
    public function lines(): array
    {
        return $this->session->get(self::KEY, []);
    }

    public function add(Product $product, int $quantity = 1): void
    {
        $lines = $this->lines();
        $lines[$product->id] = min(($lines[$product->id] ?? 0) + $quantity, $product->stock);
        $this->session->put(self::KEY, $lines);
    }

    public function update(int $productId, int $quantity): void
    {
        $lines = $this->lines();

        if ($quantity <= 0) {
            unset($lines[$productId]);
        } else {
            $lines[$productId] = $quantity;
        }

        $this->session->put(self::KEY, $lines);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum($this->lines());
    }

    /**
     * Cart rows grouped by seller, for display.
     *
     * @return Collection<int, Collection<int, array{product: Product, quantity: int, line_total: int}>>
     */
    public function groupedBySeller(): Collection
    {
        $lines = $this->lines();

        return Product::with('seller')
            ->whereIn('id', array_keys($lines))
            ->get()
            ->map(fn (Product $p) => [
                'product' => $p,
                'quantity' => $lines[$p->id],
                'line_total' => $p->price * $lines[$p->id],
            ])
            ->groupBy(fn (array $row) => $row['product']->seller_id);
    }
}
