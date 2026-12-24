<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (DatabaseSeeder::blocked()) {
            return;
        }

        $admin = User::firstOrNew(['email' => 'admin@bizledger.test']);
        if (! $admin->exists) {
            $admin->fill(['name' => 'Super Admin', 'password' => 'Admin@12345']);
            $admin->is_super_admin = true;
            $admin->save();
        }
    }
}
