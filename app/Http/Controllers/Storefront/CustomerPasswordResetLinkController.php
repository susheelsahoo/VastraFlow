<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ForgotCustomerPasswordRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Throwable;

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

        try {
            Password::broker('customers')->sendResetLink(['email' => $email]);
        } catch (Throwable $exception) {
            Log::warning('Customer password reset email could not be sent.', [
                'email' => $email,
                'exception_class' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('mail_error', 'We could not send the password reset email right now. Please try again in a few minutes or contact info@gurniwaz.in.');
        }

        AuditLog::record(
            event: 'customer_password_reset.requested',
            auditable: $customer,
            newValues: ['requested' => true],
            request: $request,
        );

        return back()->with(
            'status',
            'If an account is registered with this email, we have sent a password reset link. Please check your inbox and spam folder.'
        );
    }
}
