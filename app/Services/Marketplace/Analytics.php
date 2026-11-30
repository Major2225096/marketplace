<?php

namespace App\Services\Marketplace;

use App\Enums\TransferStatus;
use App\Models\Order;
use App\Models\Refund;
use App\Models\SellerOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Read-only reporting for the admin and maker dashboards. All amounts in pence. */
class Analytics
{
    /** Paid seller orders, optionally for one seller, from $since. */
    private function sellerOrders(?int $sellerId, ?Carbon $since = null): Builder
    {
        return SellerOrder::query()
            ->whereHas('order', fn ($q) => $q->whereNotNull('paid_at')->when($since, fn ($q) => $q->where('paid_at', '>=', $since)))
            ->when($sellerId, fn ($q) => $q->where('seller_id', $sellerId));
    }

    /**
     * Headline numbers for a period, with the previous period for comparison.
     *
     * @return array<string, int|float|null>
     */
    public function summary(int $days = 30, ?int $sellerId = null): array
    {
        $now = now();
        $current = $this->periodTotals($now->copy()->subDays($days), $now, $sellerId);
        $previous = $this->periodTotals($now->copy()->subDays($days * 2), $now->copy()->subDays($days), $sellerId);

        $all = $this->sellerOrders($sellerId)->get();

        return $current + [
            'gmv_change' => $previous['gmv'] ? round(($current['gmv'] - $previous['gmv']) / $previous['gmv'] * 100, 1) : null,
            'orders_change' => $previous['orders'] ? round(($current['orders'] - $previous['orders']) / $previous['orders'] * 100, 1) : null,
            'awaiting_payout' => $all->where('transfer_status', TransferStatus::Pending)->sum(fn ($so) => $so->sellerNetRemaining()),
            'paid_out' => $all->sum(fn ($so) => $so->transferred_amount - $so->reversed_amount),
            'reversed' => $all->sum('reversed_amount'),
        ];
    }

    private function periodTotals(Carbon $from, Carbon $to, ?int $sellerId): array
    {
        $rows = $this->sellerOrders($sellerId)
            ->whereHas('order', fn ($q) => $q->whereBetween('paid_at', [$from, $to]))
            ->get();

        $gmv = $rows->sum('subtotal');
        $orders = $rows->pluck('order_id')->unique()->count();

        return [
            'gmv' => $gmv,
            'orders' => $orders,
            'aov' => $orders ? intdiv($gmv, $orders) : 0,
            'refunded' => $rows->sum('refunded_amount'),
            'platform_revenue' => $rows->sum(fn ($so) => $so->platform_fee - $so->platform_fee_refunded),
            'seller_net' => $rows->sum(fn ($so) => $so->seller_amount - $so->seller_refunded_amount),
        ];
    }

    /**
     * Daily series for charts.
     *
     * @return array{labels: list<string>, gmv: list<int>, revenue: list<int>, net: list<int>}
     */
    public function daily(int $days = 30, ?int $sellerId = null): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = $this->sellerOrders($sellerId, $from)->with('order:id,paid_at')->get()
            ->groupBy(fn ($so) => $so->order->paid_at->format('Y-m-d'));

        $out = ['labels' => [], 'gmv' => [], 'revenue' => [], 'net' => []];
        for ($d = $from->copy(); $d->lte(now()); $d->addDay()) {
            $day = $rows->get($d->format('Y-m-d'), collect());
            $out['labels'][] = $d->format('j M');
            $out['gmv'][] = $day->sum('subtotal');
            $out['revenue'][] = $day->sum(fn ($so) => $so->platform_fee - $so->platform_fee_refunded);
            $out['net'][] = $day->sum(fn ($so) => $so->seller_amount - $so->seller_refunded_amount);
        }

        return $out;
    }

    /** @return Collection<int, array{seller: \App\Models\Seller, gmv: int, orders: int, fee: int}> */
    public function topSellers(int $days = 30): Collection
    {
        return $this->sellerOrders(null, now()->subDays($days))->with('seller')->get()
            ->groupBy('seller_id')
            ->map(fn ($rows) => [
                'seller' => $rows->first()->seller,
                'gmv' => $rows->sum('subtotal'),
                'orders' => $rows->count(),
                'fee' => $rows->sum(fn ($so) => $so->platform_fee - $so->platform_fee_refunded),
            ])
            ->sortByDesc('gmv')->values();
    }

    /** @return array{before: array{count:int, amount:int}, after: array{count:int, amount:int}, failed_reversals: int, debt: int} */
    public function refundBreakdown(?int $sellerId = null): array
    {
        $refunds = Refund::query()->where('status', '!=', 'failed')
            ->when($sellerId, fn ($q) => $q->whereHas('sellerOrder', fn ($q) => $q->where('seller_id', $sellerId)))
            ->get();

        return [
            'before' => ['count' => $refunds->where('phase.value', 'before_transfer')->count(), 'amount' => $refunds->where('phase.value', 'before_transfer')->sum('amount')],
            'after' => ['count' => $refunds->where('phase.value', 'after_transfer')->count(), 'amount' => $refunds->where('phase.value', 'after_transfer')->sum('amount')],
            'failed_reversals' => $refunds->where('reversal_status.value', 'failed')->count(),
            'debt' => $refunds->sum('debt_amount'),
        ];
    }

    /** @return Collection<int, array{name: string, gmv: int}> */
    public function categoryMix(int $days = 90): Collection
    {
        return \App\Models\OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereNotNull('paid_at')->where('paid_at', '>=', now()->subDays($days)))
            ->with('product.category')->get()
            ->groupBy(fn ($i) => $i->product?->category?->name ?? 'Other')
            ->map(fn ($items, $name) => ['name' => $name, 'gmv' => $items->sum(fn ($i) => $i->unit_price * ($i->quantity - $i->refunded_quantity))])
            ->sortByDesc('gmv')->values();
    }

    public function recentOrders(int $limit = 6): Collection
    {
        return Order::with('user', 'sellerOrders.seller')->latest()->limit($limit)->get();
    }
}
