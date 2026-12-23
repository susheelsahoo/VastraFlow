<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Customers\AnonymizeCustomer;
use App\Actions\Customers\DeleteCustomerAddress;
use App\Actions\Customers\SaveCustomerAddress;
use App\Actions\Customers\UpdateCustomerProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\SaveCustomerAddressRequest;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerAccountController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $customer->load(['addresses' => fn ($query) => $query
            ->orderByDesc('is_default_shipping')
            ->orderByDesc('is_default_billing')
            ->latest('id')]);

        $orders = $customer->orders()
            ->with(['items' => fn ($query) => $query->select('id', 'order_id', 'product_name', 'variant', 'quantity', 'line_total')])
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('storefront.account.index', [
            'customer' => $customer,
            'orders' => $orders,
        ]);
    }

    public function updateProfile(
        UpdateCustomerProfileRequest $request,
        UpdateCustomerProfile $updateCustomerProfile,
    ): RedirectResponse {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $updateCustomerProfile->handle($customer, $request->validated(), $request);

        return redirect()->route('customer.account')
            ->with('account_tab', 'profile')
            ->with('status', 'Your profile details have been updated.');
    }

    public function storeAddress(
        SaveCustomerAddressRequest $request,
        SaveCustomerAddress $saveCustomerAddress,
    ): RedirectResponse {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $saveCustomerAddress->handle($customer, $request->validated(), $request);

        return redirect()->route('customer.account')
            ->with('account_tab', 'addresses')
            ->with('status', 'Address added to your account.');
    }

    public function updateAddress(
        SaveCustomerAddressRequest $request,
        CustomerAddress $address,
        SaveCustomerAddress $saveCustomerAddress,
    ): RedirectResponse {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $saveCustomerAddress->handle($customer, $request->validated(), $request, $address);

        return redirect()->route('customer.account')
            ->with('account_tab', 'addresses')
            ->with('status', 'Address updated.');
    }

    public function destroyAddress(
        Request $request,
        CustomerAddress $address,
        DeleteCustomerAddress $deleteCustomerAddress,
    ): RedirectResponse {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $deleteCustomerAddress->handle($customer, $address, $request);

        return redirect()->route('customer.account')
            ->with('account_tab', 'addresses')
            ->with('status', 'Address removed.');
    }

    public function showOrder(Request $request, Order $order): View
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        abort_unless($order->customer_id === $customer->getKey(), 404);

        $order->load(['items', 'store:id,name']);

        return view('storefront.account.order', [
            'customer' => $customer,
            'order' => $order,
        ]);
    }

    public function anonymize(Request $request, AnonymizeCustomer $anonymizeCustomer): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $request->validate([
            'current_password' => ['required', 'current_password:customer'],
        ]);

        $anonymizeCustomer->handle($customer, null, $request);

        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('storefront.home')
            ->with('status', 'Your account has been closed and personal contact details anonymized.');
    }
}
