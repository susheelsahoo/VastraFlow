<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Customers\AnonymizeCustomer;
use App\Actions\Customers\CreateCustomer;
use App\Actions\Customers\UpdateCustomer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCustomerRequest;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);

        $search = mb_substr($request->string('search')->trim()->toString(), 0, 100);
        $status = $request->string('status')->toString();
        $searchTerms = preg_split('/\s+/', $search, 5, PREG_SPLIT_NO_EMPTY) ?: [];

        $customers = Customer::query()
            ->withCount('addresses')
            ->when($searchTerms !== [], function ($query) use ($searchTerms): void {
                foreach ($searchTerms as $term) {
                    $query->where(function ($query) use ($term): void {
                        $query->whereLike('first_name', "%{$term}%")
                            ->orWhereLike('last_name', "%{$term}%")
                            ->orWhereLike('email', "%{$term}%")
                            ->orWhereLike('phone', "%{$term}%");
                    });
                }
            })
            ->when(
                in_array($status, ['active', 'inactive'], true),
                fn ($query) => $query->where('is_active', $status === 'active'),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', ['customers' => $customers]);
    }

    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('admin.customers.create');
    }

    public function store(StoreCustomerRequest $request, CreateCustomer $createCustomer): RedirectResponse
    {
        $customer = $createCustomer->handle($request->validated(), $request->user(), $request);

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        return view('admin.customers.show', [
            'customer' => $customer->load([
                'addresses',
                'orders' => fn ($query) => $query->withCount('items')->latest()->limit(10),
            ]),
        ]);
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('admin.customers.edit', ['customer' => $customer->load('addresses')]);
    }

    public function update(
        UpdateCustomerRequest $request,
        Customer $customer,
        UpdateCustomer $updateCustomer,
    ): RedirectResponse {
        $customer = $updateCustomer->handle($customer, $request->validated(), $request->user(), $request);

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'Customer updated successfully.');
    }

    public function anonymize(
        Request $request,
        Customer $customer,
        AnonymizeCustomer $anonymizeCustomer,
    ): RedirectResponse {
        Gate::authorize('anonymize', $customer);

        $anonymizeCustomer->handle($customer, $request->user(), $request);

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'Customer personal data anonymized while retaining transaction records.');
    }
}
