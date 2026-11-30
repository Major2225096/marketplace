<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\SellerOrderStatus;
use App\Enums\TransferStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SellerOrder;
use App\Models\User;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\SimulatedPaymentGateway;
use App\Services\Marketplace\CheckoutService;
use App\Services\Marketplace\MarketplaceException;
use App\Services\Marketplace\PaymentConfirmationService;
use App\Services\Marketplace\PayoutService;
use App\Services\Marketplace\RefundService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * "Hearth & Hand": eight UK makers, a full catalogue with photos and reviews, and ~90 days
 * of trading history. Every order, transfer, refund and reversal is produced by the real
 * services in chronological order (via the simulated gateway), so all the numbers, the
 * ledger and seller balances reconcile exactly like they would in production.
 */
class ShowcaseSeeder extends Seeder
{
    private const DAYS = 90;

    /** @var array<int, array{0: Carbon, 1: int, 2: \Closure}> */
    private array $events = [];

    private int $seq = 0;

    private int $afterRefunds = 0;

    /** @var array<int, Order> */
    private array $orders = [];

    private SimulatedPaymentGateway $sim;

    /** @var array<int, array{0:string,1:string,2:string,3:string}> user_id => [name, city, street, postcode] */
    private array $addresses = [];

    public function run(): void
    {
        mt_srand(20261130);
        $this->sim = new SimulatedPaymentGateway;
        $now = Carbon::now()->startOfHour();
        $password = Hash::make(config('marketplace.demo_password'));

        $catalog = json_decode(file_get_contents(database_path('data/catalog.json')), true);
        $realAccounts = array_values(array_filter(explode(',', (string) config('marketplace.demo_accounts'))));

        // --- Catalogue -----------------------------------------------------------------
        $categories = collect($catalog['categories'])->mapWithKeys(fn ($c) => [$c['slug'] => Category::create($c)]);
        $products = collect();

        foreach ($catalog['makers'] as $i => $m) {
            $owner = User::create([
                'name' => $m['owner'], 'email' => 'seller'.($i + 1).'@example.com',
                'password' => $password, 'role' => UserRole::Seller,
                'created_at' => $now->copy()->subDays(self::DAYS + 30 - $i * 3),
            ]);

            $seller = Seller::create([
                'user_id' => $owner->id, 'store_name' => $m['name'], 'slug' => $m['slug'],
                'tagline' => $m['tagline'], 'bio' => $m['bio'], 'location' => $m['location'],
                'founded_year' => $m['founded'], 'banner_path' => "images/makers/{$m['slug']}.jpg",
                'commission_bps' => $m['commission_bps'],
                'stripe_account_id' => $realAccounts[$i] ?? Seller::DEMO_ACCOUNT_PREFIX.substr(md5($m['slug']), 0, 14),
                'transfers_enabled' => true, 'payouts_enabled' => true, 'details_submitted' => true,
            ]);

            foreach ($m['products'] as $p) {
                $products->push(Product::create([
                    'seller_id' => $seller->id, 'category_id' => $categories[$p['category']]->id,
                    'name' => $p['name'], 'slug' => $p['slug'], 'description' => $p['description'],
                    'price' => $p['price'], 'stock' => 9999, 'is_active' => true,
                    'image_path' => "images/products/{$p['slug']}.jpg",
                ]));
            }
        }

        $finalStock = collect($catalog['makers'])->flatMap(fn ($m) => $m['products'])->pluck('stock', 'slug');
        $featured = ['speckled-stoneware-mug', 'ethiopia-guji', 'merino-wool-throw', 'cedar-soy-candle', 'walnut-serving-board', 'botanical-art-print', 'raw-wildflower-honey', 'sea-glass-pendant'];
        Product::whereIn('slug', $featured)->update(['is_featured' => true]);

        // --- Customers -------------------------------------------------------------------
        $customers = collect(self::CUSTOMERS)->map(function ($c, $i) use ($password, $now) {
            $user = User::create([
                'name' => $c[0], 'email' => $i === 0 ? 'customer@example.com' : str($c[0])->lower()->replace(' ', '.')->ascii().'@example.com',
                'password' => $password, 'role' => UserRole::Customer,
                'created_at' => $now->copy()->subDays(mt_rand(20, self::DAYS + 60)),
            ]);
            $this->addresses[$user->id] = $c;

            return $user;
        });

        $this->reviews($products, $customers, $now);

        // --- Trading history as a time-ordered event queue --------------------------------
        $popularity = $products->mapWithKeys(fn ($p) => [$p->id => in_array($p->slug, $featured, true) ? 3 : 1]);
        $orderNo = 0;

        for ($day = self::DAYS; $day >= 0; $day--) {
            $growth = 1 + (self::DAYS - $day) / self::DAYS * 1.6;           // business grows ~2.6x
            $weekend = in_array($now->copy()->subDays($day)->dayOfWeek, [0, 6], true) ? 1.3 : 1.0;
            $count = $this->poisson(0.9 * $growth * $weekend);

            for ($n = 0; $n < $count; $n++) {
                $at = $now->copy()->subDays($day)->setTime(mt_rand(7, 22), mt_rand(0, 59));
                if ($at->greaterThan($now)) {
                    continue;
                }
                $customer = $orderNo % 9 === 0 ? $customers[0] : $customers[mt_rand(1, $customers->count() - 1)];
                $this->scheduleOrder($orderNo++, $at, $customer, $this->basket($products, $popularity), $now);
            }
        }

        $this->runEvents($now);

        // Leave realistic stock levels and the clock back at "now".
        Carbon::setTestNow();
        foreach ($finalStock as $slug => $stock) {
            Product::where('slug', $slug)->update(['stock' => $stock]);
        }
    }

    /** @return array<int,int> product_id => qty */
    private function basket($products, $popularity): array
    {
        $makers = $products->groupBy('seller_id');
        $makerIds = $makers->keys()->shuffle(mt_rand())->take($this->weighted([1 => 55, 2 => 33, 3 => 12]));
        $lines = [];

        foreach ($makerIds as $sellerId) {
            $pool = $makers[$sellerId]->flatMap(fn ($p) => array_fill(0, $popularity[$p->id], $p));
            foreach ($pool->shuffle(mt_rand())->unique('id')->take($this->weighted([1 => 75, 2 => 25])) as $p) {
                $lines[$p->id] = $this->weighted([1 => 80, 2 => 17, 3 => 3]);
            }
        }

        return $lines;
    }

    private function scheduleOrder(int $k, Carbon $at, User $customer, array $lines, Carbon $now): void
    {
        $roll = mt_rand(1, 1000);
        $scenario = match (true) {
            $roll <= 25 => 'abandoned',
            $roll <= 40 => 'failed',
            $roll <= 130 => 'refund_before',
            $roll <= 190 => 'refund_after',
            $roll <= 210 => 'cancel_seller',
            $roll <= 225 => 'goodwill',
            default => 'normal',
        };

        $this->at($at, function () use ($k, $customer, $lines, $scenario) {
            app()->instance(PaymentGateway::class, $this->sim);
            [$order] = app(CheckoutService::class)->checkout($customer, $lines);
            $order->update([
                'is_demo' => true,
                'shipping_name' => $customer->name,
                'shipping_line1' => $this->addresses[$customer->id][2],
                'shipping_city' => $this->addresses[$customer->id][1],
                'shipping_postcode' => $this->addresses[$customer->id][3],
            ]);
            $this->orders[$k] = $order;

            if ($scenario === 'failed') {
                $order->update(['status' => OrderStatus::PaymentFailed]);
            }
        });

        if (in_array($scenario, ['abandoned', 'failed'], true)) {
            return;
        }

        $paidAt = $at->copy()->addMinutes(mt_rand(1, 6));
        $this->at($paidAt, fn () => app(PaymentConfirmationService::class)->markPaid(
            $this->orders[$k],
            $this->sim->succeededIntent($this->orders[$k]->stripe_payment_intent_id, $this->orders[$k]->total),
        ));

        // Each maker ships on their own schedule; payout follows the 7-day hold.
        $hold = (int) config('marketplace.payout_hold_days');
        $sellerTimes = [];
        foreach ($this->sellerIdsFor($lines) as $sellerId) {
            $fulfil = $paidAt->copy()->addHours(mt_rand(18, 80));
            $release = $fulfil->copy()->addDays($hold)->addHours(mt_rand(1, 6));
            $sellerTimes[$sellerId] = [$fulfil, $release];

            if ($fulfil->lessThan($now)) {
                $this->at($fulfil, fn () => $this->fulfil($this->sellerOrder($k, $sellerId)));
            }
            if ($release->lessThan($now)) {
                $this->at($release, fn () => $this->release($this->sellerOrder($k, $sellerId)));
            }
        }

        $sellerId = array_rand($sellerTimes);
        [$fulfil, $release] = $sellerTimes[$sellerId];

        match ($scenario) {
            'refund_before' => $this->at($paidAt->copy()->addHours(mt_rand(30, 24 * 6)), fn () => $this->refundOneItem($k, $sellerId, self::pick(self::REASONS_DAMAGE))),
            'cancel_seller' => $this->at($paidAt->copy()->addHours(mt_rand(2, 12)), fn () => $this->refundSellerOrder($k, $sellerId, 'Maker could not fulfil: item out of stock')),
            'goodwill' => $this->at($paidAt->copy()->addDays(mt_rand(2, 6)), fn () => $this->goodwill($k, $sellerId)),
            'refund_after' => $release->copy()->addDays(5)->lessThan($now)
                ? $this->at($release->copy()->addDays(mt_rand(1, 12))->min($now->copy()->subHour()), fn () => $this->refundOneItem($k, $sellerId, self::pick(self::REASONS_LATE), failReversal: null))
                : null,
            default => null,
        };
    }

    private function fulfil(?SellerOrder $so): void
    {
        if ($so?->refresh()->status !== SellerOrderStatus::Paid) {
            return;
        }
        $so->update([
            'status' => SellerOrderStatus::Fulfilled,
            'fulfilled_at' => now(),
            'transfer_eligible_at' => now()->addDays((int) config('marketplace.payout_hold_days')),
        ]);
    }

    private function release(?SellerOrder $so): void
    {
        if ($so?->refresh()->transfer_status !== TransferStatus::Pending || $so->status !== SellerOrderStatus::Fulfilled) {
            return;
        }
        app(PayoutService::class)->release($so);
    }

    private function refundOneItem(int $k, int $sellerId, string $reason, ?bool $failReversal = false): void
    {
        // null = after-transfer refund: the 2nd and 5th ones hit a seller with no balance,
        // showing the reversal-failure -> seller debt -> netted from next payout path.
        if ($failReversal === null) {
            $failReversal = in_array(++$this->afterRefunds, [2, 5], true);
        }

        $so = $this->sellerOrder($k, $sellerId);
        $item = $so?->items()->get()->first(fn ($i) => $i->refundableQuantity() > 0);
        if (! $item) {
            return;
        }
        SimulatedPaymentGateway::$failNextReversal = $failReversal;
        $this->tryRefund(fn () => app(RefundService::class)->refundSellerOrder($so, [$item->id => 1], 0, $this->admin(), $reason));
        SimulatedPaymentGateway::$failNextReversal = false;
    }

    private function refundSellerOrder(int $k, int $sellerId, string $reason): void
    {
        $so = $this->sellerOrder($k, $sellerId);
        if (! $so) {
            return;
        }
        $lines = $so->items()->get()->mapWithKeys(fn ($i) => [$i->id => $i->refundableQuantity()])->filter()->all();
        $this->tryRefund(fn () => app(RefundService::class)->refundSellerOrder($so, $lines, 0, $this->admin(), $reason));
    }

    private function goodwill(int $k, int $sellerId): void
    {
        $so = $this->sellerOrder($k, $sellerId);
        if (! $so) {
            return;
        }
        $amount = min([300, 500, 750][mt_rand(0, 2)], $so->refundableAmount());
        $this->tryRefund(fn () => app(RefundService::class)->refundSellerOrder($so, [], $amount, $this->admin(), 'Goodwill credit: delivery arrived late'));
    }

    private function tryRefund(\Closure $refund): void
    {
        try {
            $refund();
        } catch (MarketplaceException) {
            // e.g. nothing left to refund: skip, as an admin would.
        }
    }

    private function sellerOrder(int $k, int $sellerId): ?SellerOrder
    {
        return isset($this->orders[$k]) ? $this->orders[$k]->sellerOrders()->where('seller_id', $sellerId)->first() : null;
    }

    /** @return list<int> */
    private function sellerIdsFor(array $lines): array
    {
        return Product::whereKey(array_keys($lines))->pluck('seller_id')->unique()->values()->all();
    }

    private function admin(): User
    {
        static $admin;

        return $admin ??= User::where('role', UserRole::Admin)->first();
    }

    private function at(Carbon $when, \Closure $event): void
    {
        $this->events[] = [$when->copy(), $this->seq++, $event];
    }

    private function runEvents(Carbon $now): void
    {
        usort($this->events, fn ($a, $b) => [$a[0]->getTimestamp(), $a[1]] <=> [$b[0]->getTimestamp(), $b[1]]);

        foreach ($this->events as [$when, , $event]) {
            Carbon::setTestNow($when->min($now));
            $event();
        }
    }

    private function reviews($products, $customers, Carbon $now): void
    {
        foreach ($products as $product) {
            $n = mt_rand(3, 11);
            $sum = 0;
            $pools = ['good' => self::shuffled(self::REVIEWS['good']), 'mixed' => self::shuffled(self::REVIEWS['mixed'])];
            for ($i = 0; $i < $n; $i++) {
                $rating = $this->weighted([5 => 68, 4 => 24, 3 => 6, 2 => 2]);
                $kind = $rating >= 4 ? 'good' : 'mixed';
                if ($pools[$kind] === []) {
                    $pools[$kind] = self::shuffled(self::REVIEWS[$kind]);
                }
                [$title, $body] = array_pop($pools[$kind]);
                $author = $customers[mt_rand(0, $customers->count() - 1)];
                $at = $now->copy()->subDays(mt_rand(1, 150))->setTime(mt_rand(8, 22), mt_rand(0, 59));
                Review::create([
                    'product_id' => $product->id, 'user_id' => $author->id,
                    'author_name' => str($author->name)->before(' ').' '.str($author->name)->afterLast(' ')->substr(0, 1).'.',
                    'rating' => $rating, 'title' => $title, 'body' => str_replace('{product}', strtolower($product->name), $body),
                    'created_at' => $at, 'updated_at' => $at,
                ]);
                $sum += $rating;
            }
            $product->update(['rating' => round($sum / $n, 1), 'reviews_count' => $n]);
        }
    }

    private function poisson(float $lambda): int
    {
        $l = exp(-$lambda);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= mt_rand() / mt_getrandmax();
        } while ($p > $l);

        return $k - 1;
    }

    /** @param array<int,int> $weights value => weight */
    private function weighted(array $weights): int
    {
        $r = mt_rand(1, array_sum($weights));
        foreach ($weights as $value => $w) {
            if (($r -= $w) <= 0) {
                return $value;
            }
        }

        return array_key_first($weights);
    }

    private static function shuffled(array $items): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    private static function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    private const REASONS_DAMAGE = [
        'Arrived chipped in transit', 'Customer changed mind within 14 days', 'Wrong colour sent',
        'Parcel damaged by courier', 'Duplicate item ordered by mistake',
    ];

    private const REASONS_LATE = [
        'Returned after delivery: not as expected', 'Faulty item reported after 3 weeks',
        'Return within 30-day policy', 'Item damaged on arrival, reported late',
    ];

    /** name, city, street, postcode */
    private const CUSTOMERS = [
        ['Casey Morgan', 'Manchester', '14 Chorlton Road', 'M15 4JE'],
        ['Amelia Hughes', 'Cardiff', '7 Pontcanna Street', 'CF11 9HQ'],
        ['Oliver Bennett', 'London', '22 Columbia Road', 'E2 7RG'],
        ['Isla Campbell', 'Glasgow', '3 Hyndland Road', 'G12 9UP'],
        ['Harry Patel', 'Leicester', '58 Queens Road', 'LE2 1TU'],
        ['Sophie Turner', 'Bath', '11 Walcot Street', 'BA1 5BG'],
        ['George Evans', 'Swansea', '9 Mumbles Road', 'SA3 4EA'],
        ['Freya Robertson', 'Edinburgh', '41 Broughton Street', 'EH1 3JU'],
        ['Noah Williams', 'Leeds', '6 Otley Road', 'LS6 3AA'],
        ['Ava Thompson', 'Brighton', '18 Kemp Town Place', 'BN2 1AB'],
        ['Jack Robinson', 'Sheffield', '27 Sharrow Vale Road', 'S11 8ZF'],
        ['Mia Clarke', 'Oxford', '5 Cowley Road', 'OX4 1HP'],
        ['Leo Walker', 'Bristol', '33 Gloucester Road', 'BS7 8AE'],
        ['Grace Wright', 'York', '12 Bishopthorpe Road', 'YO23 1JJ'],
        ['Arthur Green', 'Norwich', '8 Magdalen Street', 'NR3 1HU'],
        ['Lily Hall', 'Nottingham', '19 Mansfield Road', 'NG1 3FB'],
        ['Theo Lewis', 'Cambridge', '64 Mill Road', 'CB1 2AS'],
        ['Evie Young', 'Liverpool', '2 Lark Lane', 'L17 8US'],
        ['Oscar King', 'Exeter', '15 Magdalen Road', 'EX2 4TA'],
        ['Rosie Scott', 'Belfast', '21 Lisburn Road', 'BT9 7AA'],
        ['Henry Baker', 'Canterbury', '4 Northgate', 'CT1 1BE'],
        ['Poppy Adams', 'Newcastle', '30 Jesmond Road', 'NE2 1NL'],
        ['Alfie Mitchell', 'Birmingham', '77 Moseley Road', 'B12 0HJ'],
        ['Ella Carter', 'Harrogate', '10 Cold Bath Road', 'HG2 0NA'],
        ['Archie Phillips', 'Durham', '6 Claypath', 'DH1 1RH'],
        ['Daisy Collins', 'Totnes', '13 High Street', 'TQ9 5RZ'],
        ['Finley Murray', 'Aberdeen', '45 Rosemount Place', 'AB25 2XB'],
        ['Matilda Shaw', 'Chester', '3 Watergate Street', 'CH1 2LA'],
        ['Hugo Fraser', 'Inverness', '20 Church Street', 'IV1 1EA'],
        ['Phoebe Reid', 'Falmouth', '9 Arwenack Street', 'TR11 3JA'],
    ];

    private const REVIEWS = [
        'good' => [
            ['Beautifully made', 'You can tell the {product} was made by hand: lovely little details and it feels built to last.'],
            ['Even better in person', 'The photos don\'t do it justice. Arrived quickly and wrapped with real care.'],
            ['Bought one as a gift, then one for me', 'My sister loved hers so much I ordered the {product} for myself the next week.'],
            ['Worth every penny', 'Not the cheapest, but the quality is obvious and it\'s nice knowing the maker gets paid fairly.'],
            ['Lovely maker', 'Had a question about care instructions and got a friendly reply within the hour.'],
            ['Use it every day', 'Six weeks in and the {product} has become part of my daily routine. No complaints at all.'],
            ['Gorgeous packaging', 'Arrived in recycled packaging with a handwritten note. Such a nice touch.'],
            ['Exactly as described', 'Colour, size and finish exactly as shown. Will be ordering again.'],
        ],
        'mixed' => [
            ['Nice, but slow delivery', 'Lovely {product}, but it took over a week to arrive. Worth the wait though.'],
            ['Slightly different to the photo', 'Being handmade, mine looked a little different from the picture. Still happy with it.'],
            ['Good, a bit small', 'Well made but smaller than I expected. Check the dimensions before ordering.'],
        ],
    ];
}
