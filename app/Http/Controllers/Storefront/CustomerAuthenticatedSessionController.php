<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CustomerLoginRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerAuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('storefront.account.login');
    }

    public function store(CustomerLoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        AuditLog::record(
            event: 'customer_authentication.succeeded',
            auditable: $customer,
            newValues: ['remember' => $request->boolean('remember')],
            request: $request,
        );

        return redirect()->intended(route('customer.account'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');

        if ($customer instanceof Customer) {
            AuditLog::record(
                event: 'customer_authentication.logged_out',
                auditable: $customer,
                request: $request,
            );
        }

        Auth::guard('customer')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login')
            ->with('status', 'You have been signed out.');
    }
}
