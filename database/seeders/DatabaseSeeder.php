<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // The demo accounts have published passwords, so they never go to production.
        if (app()->isProduction()) {
            $this->command?->warn('Demo data is not seeded in production. Run: php artisan bizledger:create-admin');

            return;
        }

        $this->call([SuperAdminSeeder::class, DemoCompanySeeder::class]);
    }
}
