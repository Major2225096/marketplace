<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Exceptions\PaymentGatewayException;
use App\Services\Marketplace\CartService;
use App\Services\Marketplace\CheckoutService;
use App\Services\Marketplace\MarketplaceException;
use App\Services\Marketplace\PaymentConfirmationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    public function store(Request $request, CheckoutService $checkout, CartService $cart): RedirectResponse
    {
        try {
            [$order] = $checkout->checkout($request->user(), $cart->lines());
        } catch (MarketplaceException|PaymentGatewayException $e) {
            return redirect()->route('cart.index')->withErrors(['checkout' => $e->getMessage()]);
        }

        $cart->clear();

        return redirect()->route('checkout.show', $order);
    }

    /** Payment page with the Stripe Payment Element. */
    public function show(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->status !== OrderStatus::AwaitingPayment && $order->status !== OrderStatus::PaymentFailed) {
            return redirect()->route('orders.show', $order);
        }

        $intent = $this->gateway->retrievePaymentIntent($order->stripe_payment_intent_id);

        return view('checkout.show', [
            'order' => $order->load('sellerOrders.seller', 'items.product'),
            'clientSecret' => $intent->clientSecret,
            'publishableKey' => config('services.stripe.key'),
        ]);
    }

    /**
     * Stripe redirects here after confirmPayment. The webhook is the source of truth,
     * but we also confirm here so the customer sees "paid" without waiting for it.
     */
    public function complete(Request $request, Order $order, PaymentConfirmationService $payments): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $intent = $this->gateway->retrievePaymentIntent($order->stripe_payment_intent_id);

        if ($intent->succeeded()) {
            $payments->markPaid($order, $intent);

            return redirect()->route('orders.show', $order)->with('status', 'Payment received. Thank you!');
        }

        if ($intent->status === 'processing') {
            return redirect()->route('orders.show', $order)->with('status', 'Payment is processing. We will update the order shortly.');
        }

        return redirect()->route('checkout.show', $order)->withErrors(['payment' => 'Payment was not completed. Please try again.']);
    }
}
