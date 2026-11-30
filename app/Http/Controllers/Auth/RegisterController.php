<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in([UserRole::Customer->value, UserRole::Seller->value])],
            'store_name' => ['required_if:role,seller', 'nullable', 'string', 'max:255'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
            ]);

            if ($user->isSeller()) {
                $user->seller()->create([
                    'store_name' => $data['store_name'],
                    'slug' => \Illuminate\Support\Str::slug($data['store_name']).'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4)),
                    'tagline' => 'Independent maker on Hearth & Hand',
                    'commission_bps' => config('marketplace.default_commission_bps'),
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return $user->isSeller()
            ? redirect()->route('seller.dashboard')->with('status', 'Welcome! Connect your Stripe account to start selling.')
            : redirect()->route('home');
    }
}
