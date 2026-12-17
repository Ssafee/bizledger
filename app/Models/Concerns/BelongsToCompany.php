<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Scopes a model to the current company, and stamps company_id on create. */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            $id = app(Tenant::class)->id();
            // Fail closed: no company context means no rows.
            $id === null
                ? $query->whereRaw('1 = 0')
                : $query->where($query->getModel()->qualifyColumn('company_id'), $id);
        });

        static::creating(function ($model) {
            if ($id = app(Tenant::class)->id()) {
                $model->company_id = $id;
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
