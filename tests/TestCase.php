<?php

namespace Tests;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /** No test may ever reach FBR or any other outside service. */
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    /** Stop before any migration runs if the tests are pointed at a real database. */
    public function createApplication()
    {
        $app = parent::createApplication();
        if (! str_ends_with($app['config']->get('database.connections.mysql.database'), '_test')) {
            throw new \RuntimeException('Tests must use a database whose name ends in _test.');
        }

        return $app;
    }

    protected function company(array $attributes = []): Company
    {
        return Company::factory()->withOwner()->create($attributes);
    }

    protected function owner(Company $company): User
    {
        return $company->users()->first();
    }

    protected function admin(): User
    {
        $admin = User::factory()->make();
        $admin->is_super_admin = true;
        $admin->save();

        return $admin;
    }

    /** Run code as a company, outside any request. */
    protected function in(Company $company, callable $callback): mixed
    {
        return app(Tenant::class)->run($company, $callback);
    }

    protected function customer(Company $company, array $attributes = []): Customer
    {
        return $this->in($company, fn () => Customer::factory()->create($attributes));
    }

    protected function payload(Customer $customer, array $items = [], array $overrides = []): array
    {
        return $overrides + [
            'action' => 'issue', 'customer_id' => $customer->id, 'invoice_date' => today()->toDateString(),
            'invoice_type' => 'commercial', 'template_key' => 'classic',
            'items' => $items ?: [['name' => 'Widget', 'quantity' => '2', 'unit_price' => '100.00']],
        ];
    }

    /** Create an invoice through the real HTTP endpoint. */
    protected function invoice(Company $company, array $items = [], array $overrides = [], ?Customer $customer = null): Invoice
    {
        $customer ??= $this->customer($company);
        $this->actingAs($this->owner($company))->post('/app/invoices', $this->payload($customer, $items, $overrides))->assertSessionHasNoErrors()->assertRedirect();

        return $this->in($company, fn () => Invoice::latest('id')->first()->load('items'));
    }
}
