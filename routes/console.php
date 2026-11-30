<?php

use Illuminate\Support\Facades\Schedule;

// Pay sellers whose orders are fulfilled and past the refund hold window.
Schedule::command('marketplace:release-payouts')->hourly()->withoutOverlapping();
