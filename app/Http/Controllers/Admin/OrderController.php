<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        return view('admin.orders.index', [
            'orders' => Order::with('user', 'sellerOrders.seller')->latest()->paginate(20),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(
                'user',
                'sellerOrders.seller',
                'sellerOrders.items',
                'refunds.items.orderItem',
                'refunds.creator',
                'ledgerEntries',
            ),
        ]);
    }
}
