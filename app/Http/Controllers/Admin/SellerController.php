<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\View\View;

class SellerController extends Controller
{
    public function index(): View
    {
        return view('admin.sellers.index', [
            'sellers' => Seller::with('user')->withCount('products')->orderBy('store_name')->get(),
        ]);
    }
}
