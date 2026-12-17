<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;

        return view('app.customers.index', [
            'customers' => Customer::search($term)
                ->withCount(['invoices as issued_count' => fn ($q) => $q->issued()])
                ->withSum(['invoices as outstanding' => fn ($q) => $q->issued()], 'balance_due')
                ->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    /** Suggestions for the invoice form. */
    public function search(Request $request)
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';

        return Customer::search($term)->orderBy('name')->limit(8)->get(['id', 'name', 'phone', 'city', 'ntn', 'strn']);
    }

    public function create()
    {
        return view('app.customers.form', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request)
    {
        $customer = Customer::create($request->validated());

        return $request->expectsJson()
            ? response()->json($customer->only(['id', 'name', 'phone', 'city', 'ntn', 'strn']), 201)
            : redirect()->route('app.customers.show', $customer)->with('success', 'Customer added.');
    }

    public function show(Customer $customer)
    {
        Gate::authorize('view', $customer);

        return view('app.customers.show', [
            'customer' => $customer,
            'totals' => $customer->invoices()->issued()
                ->selectRaw('COALESCE(SUM(grand_total),0) as invoiced, COALESCE(SUM(amount_paid),0) as paid, COALESCE(SUM(balance_due),0) as outstanding')
                ->toBase()->first(),
            'invoices' => $customer->invoices()->latest('invoice_date')->latest('id')->paginate(15),
        ]);
    }

    public function edit(Customer $customer)
    {
        Gate::authorize('update', $customer);

        return view('app.customers.form', ['customer' => $customer]);
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        Gate::authorize('update', $customer);
        $customer->update($request->validated());

        return redirect()->route('app.customers.show', $customer)->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer)
    {
        Gate::authorize('delete', $customer);
        if ($customer->invoices()->exists()) {
            return back()->with('error', 'This customer has invoices, so the record must be kept.');
        }
        $customer->delete();

        return redirect()->route('app.customers.index')->with('success', 'Customer deleted.');
    }
}
