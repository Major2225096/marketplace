<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Payments\Exceptions\PaymentGatewayException;
use App\Services\Marketplace\ConnectOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function __construct(private readonly ConnectOnboardingService $onboarding) {}

    public function start(Request $request): RedirectResponse
    {
        return $this->redirectToStripe($request);
    }

    /** Stripe sends the seller back here. The account may or may not be complete. */
    public function return(Request $request): RedirectResponse
    {
        $seller = $this->onboarding->sync($request->user()->seller);

        return redirect()->route('seller.dashboard')->with('status', $seller->transfers_enabled
            ? 'Stripe account connected. You can now receive payouts.'
            : 'Stripe still needs more information before you can receive payouts.');
    }

    /** The onboarding link expired: make a fresh one. */
    public function refresh(Request $request): RedirectResponse
    {
        return $this->redirectToStripe($request);
    }

    private function redirectToStripe(Request $request): RedirectResponse
    {
        try {
            return redirect()->away($this->onboarding->onboardingUrl($request->user()->seller));
        } catch (PaymentGatewayException $e) {
            return redirect()->route('seller.dashboard')->withErrors(['stripe' => $e->getMessage()]);
        }
    }
}
