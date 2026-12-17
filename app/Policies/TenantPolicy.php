<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;

/** Second line of defence behind the global scope: the record must belong to the current company. */
abstract class TenantPolicy
{
    public function __construct(private Tenant $tenant) {}

    protected function owns(Model $model): bool
    {
        return $this->tenant->id() !== null && $model->company_id === $this->tenant->id();
    }

    public function view(User $user, Model $model): bool
    {
        return $this->owns($model);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->owns($model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->owns($model);
    }
}
