<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_plain_db_seed_stays_off_in_production_but_seed_demo_works(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
        $this->assertSame(0, User::count());

        $this->artisan('bizledger:seed-demo', ['--force' => true])->assertSuccessful();
        $this->assertTrue(User::where('email', 'admin@bizledger.test')->value('is_super_admin'));
        $company = Company::where('slug', 'abc-traders')->firstOrFail();
        $this->assertSame(14, Invoice::withoutGlobalScopes()->where('company_id', $company->id)->count());

        // A second run adds nothing.
        $this->artisan('bizledger:seed-demo', ['--force' => true])->assertSuccessful();
        $this->assertSame(2, User::count());
        $this->assertSame(14, Invoice::withoutGlobalScopes()->count());
    }
}
