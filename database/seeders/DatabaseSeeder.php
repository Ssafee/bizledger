<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Container key that bizledger:seed-demo binds to allow seeding in production. */
    public const ALLOW_IN_PRODUCTION = 'bizledger.seed-demo-in-production';

    /** The demo accounts have published passwords, so plain db:seed never puts them in production. */
    public static function blocked(): bool
    {
        return app()->isProduction() && ! app()->bound(self::ALLOW_IN_PRODUCTION);
    }

    public function run(): void
    {
        if (self::blocked()) {
            $this->command?->warn('Demo data is not seeded in production. Run: php artisan bizledger:seed-demo (demo data) or php artisan bizledger:create-admin (empty)');

            return;
        }

        $this->call([SuperAdminSeeder::class, DemoCompanySeeder::class]);
    }
}
