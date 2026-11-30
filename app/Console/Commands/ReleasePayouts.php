<?php

namespace App\Console\Commands;

use App\Services\Marketplace\PayoutService;
use Illuminate\Console\Command;

class ReleasePayouts extends Command
{
    protected $signature = 'marketplace:release-payouts';

    protected $description = 'Transfer seller funds for fulfilled orders whose hold window has passed';

    public function handle(PayoutService $payouts): int
    {
        $released = $payouts->releaseDue();

        $this->info("Released {$released->count()} transfer(s).");

        return self::SUCCESS;
    }
}
