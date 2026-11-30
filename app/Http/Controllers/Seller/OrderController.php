<?php

namespace App\Http\Controllers\Seller;

use App\Enums\SellerOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\SellerOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = SellerOrderStatus::tryFrom((string) $request->input('status'));

        return view('seller.orders.index', [
            'orders' => $request->user()->seller->sellerOrders()->with('order.user', 'items')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Request $request, SellerOrder $sellerOrder): View
    {
        $this->authorizeOwner($request, $sellerOrder);

        return view('seller.orders.show', [
            'sellerOrder' => $sellerOrder->load('order.user', 'items.product', 'refunds.items.orderItem'),
        ]);
    }

    /** Marking an order shipped starts the payout hold window. */
    public function fulfil(Request $request, SellerOrder $sellerOrder): RedirectResponse
    {
        $this->authorizeOwner($request, $sellerOrder);

        if ($sellerOrder->status !== SellerOrderStatus::Paid) {
            return back()->withErrors(['order' => 'Only paid orders can be marked fulfilled.']);
        }

        $sellerOrder->update([
            'status' => SellerOrderStatus::Fulfilled,
            'fulfilled_at' => now(),
            'transfer_eligible_at' => now()->addDays(config('marketplace.payout_hold_days')),
        ]);

        return back()->with('status', 'Marked as fulfilled. Payout is released after the hold window.');
    }

    private function authorizeOwner(Request $request, SellerOrder $sellerOrder): void
    {
        abort_unless($sellerOrder->seller_id === $request->user()->seller->id, 404);
    }
}
