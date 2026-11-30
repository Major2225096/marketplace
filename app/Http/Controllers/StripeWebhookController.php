<?php

namespace App\Http\Controllers;

use App\Payments\Contracts\PaymentGateway;
use App\Services\Marketplace\WebhookProcessor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, WebhookProcessor $processor): Response
    {
        try {
            $event = $gateway->constructWebhookEvent($request->getContent(), $request->header('Stripe-Signature'));
        } catch (\UnexpectedValueException $e) {
            Log::warning('Rejected Stripe webhook', ['error' => $e->getMessage()]);

            return response('Invalid signature', 400);
        }

        // Exceptions bubble up as 500, so Stripe retries and the event stays unprocessed.
        $processor->process($event);

        return response('ok', 200);
    }
}
