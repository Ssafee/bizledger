<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'bizledger:create-admin';

    protected $description = 'Create a Super Admin account, asking for the details';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Name'),
            'email' => strtolower((string) $this->ask('Email')),
            'password' => $this->secret('Password (at least 12 characters, with letters and numbers)'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)->letters()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User($data);
        $admin->is_super_admin = true;
        $admin->save();
        $this->info("Super Admin {$admin->email} created.");

        return self::SUCCESS;
    }
}
