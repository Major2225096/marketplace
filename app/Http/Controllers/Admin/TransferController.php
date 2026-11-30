<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerOrder;
use App\Payments\Exceptions\PaymentGatewayException;
use App\Services\Marketplace\MarketplaceException;
use App\Services\Marketplace\PayoutService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;

class TransferController extends Controller
{
    /** "Release now": skips the hold window. Used for demos and support overrides. */
    public function store(SellerOrder $sellerOrder, PayoutService $payouts): RedirectResponse
    {
        try {
            $sellerOrder = $payouts->release($sellerOrder, force: true);
        } catch (MarketplaceException|PaymentGatewayException $e) {
            return back()->withErrors(['transfer' => $e->getMessage()]);
        }

        $message = 'Transfer '.$sellerOrder->transfer_status->label().': '.Money::format($sellerOrder->transferred_amount).' sent';

        if ($sellerOrder->debt_recovered > 0) {
            $message .= ', '.Money::format($sellerOrder->debt_recovered).' withheld for seller debt';
        }

        return back()->with('status', $message.'.');
    }
}
