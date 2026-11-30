<?php

namespace App\Payments;

use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;

/** Seeded showcase orders use the simulated gateway; every other order uses Stripe. */
class GatewayResolver
{
    public function __construct(
        private readonly PaymentGateway $live,
        private readonly SimulatedPaymentGateway $simulated,
    ) {}

    public function for(Order $order): PaymentGateway
    {
        return $order->is_demo ? $this->simulated : $this->live;
    }
}
