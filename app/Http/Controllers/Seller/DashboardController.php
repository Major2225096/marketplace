<?php

namespace App\Http\Controllers\Seller;

use App\Enums\TransferStatus;
use App\Http\Controllers\Controller;
use App\Services\Marketplace\Analytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, Analytics $analytics): View
    {
        $seller = $request->user()->seller;

        return view('seller.dashboard', [
            'seller' => $seller,
            'summary' => $analytics->summary(30, $seller->id),
            'daily' => $analytics->daily(30, $seller->id),
            'refunds' => $analytics->refundBreakdown($seller->id),
            'toFulfil' => $seller->sellerOrders()->with('order.user', 'items')->where('status', 'paid')->oldest()->limit(5)->get(),
            'payouts' => $seller->sellerOrders()->with('order')
                ->whereIn('transfer_status', [TransferStatus::Transferred, TransferStatus::PartiallyReversed, TransferStatus::Reversed])
                ->latest('transferred_at')->limit(6)->get(),
            'upcoming' => $seller->sellerOrders()->with('order')->where('transfer_status', TransferStatus::Pending)
                ->whereNotNull('transfer_eligible_at')->orderBy('transfer_eligible_at')->limit(4)->get(),
            'topProducts' => $seller->products()->orderByDesc('reviews_count')->limit(4)->get(),
        ]);
    }
}
