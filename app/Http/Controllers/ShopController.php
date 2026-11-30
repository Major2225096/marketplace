<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->filled('category') ? Category::where('slug', $request->string('category'))->first() : null;
        $q = trim((string) $request->input('q'));

        $products = Product::with('seller')->available()
            ->when($category, fn ($query) => $query->where('category_id', $category->id))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")
                ->orWhereHas('seller', fn ($s) => $s->where('store_name', 'like', "%{$q}%"))))
            ->when($request->input('sort'), fn ($query, $sort) => match ($sort) {
                'price_asc' => $query->orderBy('price'),
                'price_desc' => $query->orderByDesc('price'),
                'rating' => $query->orderByDesc('rating')->orderByDesc('reviews_count'),
                default => $query->latest('id'),
            }, fn ($query) => $query->orderByDesc('is_featured')->orderByDesc('reviews_count'))
            ->paginate(12)->withQueryString();

        return view('shop.index', [
            'products' => $products,
            'categories' => Category::withCount(['products' => fn ($q) => $q->where('is_active', true)])->orderBy('name')->get(),
            'category' => $category,
            'q' => $q,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load('seller', 'category', 'reviews');

        return view('shop.show', [
            'product' => $product,
            'related' => Product::with('seller')->available()->whereKeyNot($product->id)
                ->where(fn ($q) => $q->where('seller_id', $product->seller_id)->orWhere('category_id', $product->category_id))
                ->orderByDesc('rating')->limit(4)->get(),
            'distribution' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($r) => [$r => $product->reviews->where('rating', $r)->count()]),
        ]);
    }
}
