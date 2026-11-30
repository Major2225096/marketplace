<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Marketplace\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        $groups = $this->cart->groupedBySeller();

        return view('cart.index', [
            'groups' => $groups,
            'total' => $groups->flatten(1)->sum('line_total'),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active && $product->stock > 0, 404);

        $this->cart->add($product, max(1, (int) $request->input('quantity', 1)));

        return back()->with('status', "Added \"{$product->name}\" to your cart.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $qty = (int) $request->validate(['quantity' => ['required', 'integer', 'min:0']])['quantity'];

        $this->cart->update($product->id, min($qty, $product->stock));

        return back();
    }
}
