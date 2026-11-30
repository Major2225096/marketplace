<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use App\Services\Marketplace\Analytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Analytics $analytics): View
    {
        $days = in_array((int) $request->input('days'), [7, 30, 90], true) ? (int) $request->input('days') : 30;

        return view('admin.dashboard', [
            'days' => $days,
            'summary' => $analytics->summary($days),
            'daily' => $analytics->daily($days),
            'topSellers' => $analytics->topSellers($days)->take(5),
            'refunds' => $analytics->refundBreakdown(),
            'categoryMix' => $analytics->categoryMix(),
            'recent' => $analytics->recentOrders(6),
            'sellerDebt' => Seller::where('outstanding_debt', '>', 0)->get(),
        ]);
    }
}
