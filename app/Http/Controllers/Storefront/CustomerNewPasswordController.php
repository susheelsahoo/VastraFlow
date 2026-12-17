<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ResetCustomerPasswordRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerNewPasswordController extends Controller
{
    public function create(string $token): View
    {
        return view('storefront.account.reset-password', [
            'token' => $token,
            'email' => request()->string('email')->toString(),
        ]);
    }

    public function store(ResetCustomerPasswordRequest $request): RedirectResponse
    {
        $credentials = [
            ...$request->safe()->only(['email', 'password', 'password_confirmation', 'token']),
            'is_active' => true,
            'is_guest' => false,
        ];

        $status = Password::broker('customers')->reset(
            $credentials,
            function (Customer $customer, string $password) use ($request): void {
                DB::transaction(function () use ($customer, $password, $request): void {
                    $customer->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                    ])->save();

                    AuditLog::record('customer_password_reset.completed', auditable: $customer, request: $request);
                    event(new PasswordReset($customer));
                });
            },
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('customer.login')->with('status', __($status));
    }
}
