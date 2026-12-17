<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class InvoicePolicy extends TenantPolicy
{
    /** Issued invoices are never edited or deleted, only cancelled. */
    public function update(User $user, Model $model): bool
    {
        return $this->owns($model) && $model->isDraft();
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->owns($model) && $model->isDraft();
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $this->owns($invoice) && ! $invoice->isDraft() && ! $invoice->isCancelled();
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $this->owns($invoice) && $invoice->acceptsPayment();
    }
}
