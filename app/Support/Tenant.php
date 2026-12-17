<?php

namespace App\Support;

use App\Models\Company;
use LogicException;

/**
 * Holds the company the current request (or seeder/test) is working in.
 * Tenant-owned models read it through their global scope; with no company set
 * they match nothing, so forgetting to set it can never leak data.
 */
class Tenant
{
    private ?Company $company = null;

    public function set(?Company $company): void
    {
        $this->company = $company;
    }

    public function id(): ?int
    {
        return $this->company?->id;
    }

    public function company(): Company
    {
        return $this->company ?? throw new LogicException('No company context has been set.');
    }

    /** Run a callback inside a company's context, restoring the previous one after. */
    public function run(Company $company, callable $callback): mixed
    {
        $previous = $this->company;
        $this->company = $company;
        try {
            return $callback();
        } finally {
            $this->company = $previous;
        }
    }
}
