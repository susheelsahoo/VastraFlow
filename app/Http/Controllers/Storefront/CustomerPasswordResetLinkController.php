<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ForgotCustomerPasswordRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class CustomerPasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('storefront.account.forgot-password');
    }

    public function store(ForgotCustomerPasswordRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $customer = Customer::query()->where('email', $email)->first();

        Password::broker('customers')->sendResetLink(['email' => $email]);

        AuditLog::record(
            event: 'customer_password_reset.requested',
            auditable: $customer,
            newValues: ['requested' => true],
            request: $request,
        );

        return back()->with('status', 'If an active customer account matches that email, a reset link has been sent.');
    }
}
