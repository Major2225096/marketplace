<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->input('status'));
        $q = trim((string) $request->input('q'));

        $orders = Order::with('user', 'sellerOrders.seller')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->orWhereHas('sellerOrders.seller', fn ($s) => $s->where('store_name', 'like', "%{$q}%"))))
            ->when($request->input('source') === 'live', fn ($query) => $query->where('is_demo', false))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'q' => $q,
            'counts' => Order::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(
                'user',
                'sellerOrders.seller',
                'sellerOrders.items.product',
                'refunds.items.orderItem',
                'refunds.creator',
                'ledgerEntries',
            ),
        ]);
    }
}
