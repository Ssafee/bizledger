<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Saves invoices from several real PHP processes at once, so it commits data. */
class ConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    protected function tearDown(): void
    {
        // The other tests expect an empty database.
        $this->truncateTablesForAllConnections();
        parent::tearDown();
    }

    public function test_parallel_saves_get_unique_gapless_numbers_and_one_product(): void
    {
        $company = $this->company();
        $customer = $this->customer($company);
        $processes = [];
        foreach (range(1, 6) as $i) {
            $p = new Process([PHP_BINARY, base_path('tests/concurrency_worker.php'), (string) $company->id, (string) $customer->id, '5'], base_path(), [
                'APP_ENV' => 'testing', 'APP_CONFIG_CACHE' => 'bootstrap/cache/config.testing.php', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => config('database.connections.mysql.database'), 'CACHE_STORE' => 'array',
            ], null, 90);
            $p->start();
            $processes[] = $p;
        }
        foreach ($processes as $p) {
            $p->wait();
            $this->assertSame(0, $p->getExitCode(), $p->getOutput().$p->getErrorOutput());
        }

        $this->in($company, function () {
            $expected = array_map(fn ($n) => sprintf('INV-%d-%04d', today()->year, $n), range(1, 30));
            $this->assertSame($expected, Invoice::orderBy('invoice_number')->pluck('invoice_number')->all());
            $this->assertSame(1, Product::count());
        });
    }
}
