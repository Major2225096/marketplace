<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReversalStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Marketplace\MarketplaceException;
use App\Services\Marketplace\RefundService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function store(Request $request, Order $order, RefundService $refunds): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['array'],
            'items.*' => ['nullable', 'integer', 'min:0'],
            'extra' => ['array'],
            'extra.*' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $extra = collect($data['extra'] ?? [])->map(fn ($v) => Money::toCents($v))->all();

        try {
            $created = $refunds->refund($order, $data['items'] ?? [], $extra, $request->user(), $data['reason'] ?? null);
        } catch (MarketplaceException $e) {
            return back()->withErrors(['refund' => $e->getMessage()])->withInput();
        }

        $summary = $created->map(function ($refund) {
            $line = Money::format($refund->amount).' refunded ('.$refund->phase->label().')';

            if ($refund->reversal_status === ReversalStatus::Succeeded) {
                $line .= ', '.Money::format($refund->reversal_amount).' reversed from seller';
            }
            if ($refund->debt_amount > 0) {
                $line .= ', '.Money::format($refund->debt_amount).' recorded as seller debt';
            }

            return $line;
        })->implode('; ');

        return back()->with('status', $summary.'.');
    }
}
