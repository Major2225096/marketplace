<?php

namespace App\Http\Controllers\Seller;

use App\Enums\TransferStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user()->seller;
        $orders = $seller->sellerOrders()->with('order')->latest()->paginate(15);

        $all = $seller->sellerOrders()->get();

        return view('seller.dashboard', [
            'seller' => $seller,
            'orders' => $orders,
            'stats' => [
                'pending' => $all->where('transfer_status', TransferStatus::Pending)->sum(fn ($so) => $so->sellerNetRemaining()),
                'transferred' => $all->sum(fn ($so) => $so->transferred_amount - $so->reversed_amount),
                'debt' => $seller->outstanding_debt,
            ],
        ]);
    }
}
