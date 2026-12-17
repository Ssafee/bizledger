<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    use BelongsToCompany;

    public const FEDERAL = 'federal_sales_tax';

    public const PROVINCIAL = 'provincial_sales_tax';

    /** Charged on top of federal sales tax, usually on sales to unregistered buyers. */
    public const FURTHER = 'further_tax';

    public const TYPES = [
        self::FEDERAL => 'Federal sales tax (goods)',
        self::PROVINCIAL => 'Provincial sales tax (services)',
        self::FURTHER => 'Further tax (unregistered buyers)',
    ];

    protected $fillable = ['name', 'tax_type', 'jurisdiction', 'rate', 'effective_from', 'effective_to'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:3', 'effective_from' => 'date:Y-m-d', 'effective_to' => 'date:Y-m-d'];
    }

    public function isEffectiveOn(string $date): bool
    {
        return $this->effective_from->toDateString() <= $date
            && ($this->effective_to === null || $this->effective_to->toDateString() >= $date);
    }
}
