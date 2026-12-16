<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Customers\RegisterCustomer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\RegisterCustomerRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerRegistrationController extends Controller
{
    public function create(): View
    {
        return view('storefront.account.register');
    }

    public function store(RegisterCustomerRequest $request, RegisterCustomer $registerCustomer): RedirectResponse
    {
        $customer = $registerCustomer->handle($request->validated(), $request);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('customer.account')
            ->with('status', 'Welcome to Gurniwaz Boutique. Your customer account is ready.');
    }
}
