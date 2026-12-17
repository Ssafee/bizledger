<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->company(), 'city' => 'Lahore', 'phone' => '042-0000000'];
    }

    /** Attach an owner login. */
    public function withOwner(?User $owner = null): static
    {
        return $this->afterCreating(fn (Company $company) => $company->users()->attach($owner ?? User::factory()->create(), ['role' => 'owner']));
    }
}
