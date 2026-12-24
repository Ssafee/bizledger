<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

/**
 * Seeds the Super Admin and the ABC Traders demo company (customers, products, invoices, payments),
 * the same data as a local `php artisan db:seed`. Plain db:seed refuses in production; this command
 * is the deliberate way to do it there. Existing records are left alone, so running it twice is safe.
 */
class SeedDemo extends Command
{
    protected $signature = 'bizledger:seed-demo {--force : Do not ask for confirmation}';

    protected $description = 'Seed the Super Admin and the ABC Traders demo company, also in production';

    public function handle(): int
    {
        $this->warn('The demo accounts have public passwords:');
        $this->line('  admin@bizledger.test / Admin@12345');
        $this->line('  owner@abctraders.test / Owner@12345');

        if (! $this->option('force') && ! $this->confirm('Seed them anyway? Change both passwords right after the first login.')) {
            return self::FAILURE;
        }

        app()->instance(DatabaseSeeder::ALLOW_IN_PRODUCTION, true);
        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->info('Done. Sign in and change both passwords: /admin/profile and /app/account.');

        return self::SUCCESS;
    }
}
