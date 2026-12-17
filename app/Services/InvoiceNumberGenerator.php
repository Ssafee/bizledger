<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Allocates the next serial for a company. Must run inside a transaction. */
class InvoiceNumberGenerator
{
    public function next(Company $company, int $year): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Invoice numbers must be allocated inside a transaction.');
        }

        $sequenceYear = $company->invoice_number_includes_year ? $year : 0;
        $key = ['company_id' => $company->id, 'year' => $sequenceYear];

        DB::table('company_invoice_sequences')->insertOrIgnore($key + [
            'prefix' => $company->invoice_prefix, 'next_number' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $next = DB::table('company_invoice_sequences')->where($key)->lockForUpdate()->first()->next_number;

        // A prefix change can make a number collide with an older one, so skip any taken.
        do {
            $number = implode('-', array_filter([
                $company->invoice_prefix,
                $sequenceYear ?: null,
                str_pad((string) $next, 4, '0', STR_PAD_LEFT),
            ]));
            $next++;
        } while (Invoice::withoutGlobalScope('company')
            ->where('company_id', $company->id)->where('invoice_number', $number)->exists());

        DB::table('company_invoice_sequences')->where($key)->update([
            'prefix' => $company->invoice_prefix, 'next_number' => $next, 'updated_at' => now(),
        ]);

        return $number;
    }
}
