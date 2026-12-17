<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'product_id', 'position', 'product_name_snapshot', 'description_snapshot', 'unit_snapshot',
        'quantity', 'unit_price', 'discount_type', 'discount_value', 'discount_amount',
        'tax_rate_id', 'tax_type', 'tax_name', 'tax_rate', 'tax_amount', 'line_subtotal', 'line_total',
        'further_tax_rate', 'further_tax_amount', 'hs_code', 'fbr_uom', 'fbr_sale_type', 'fbr_sro_schedule', 'fbr_sro_item',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2', 'tax_rate' => 'decimal:3', 'tax_amount' => 'decimal:2', 'further_tax_rate' => 'decimal:3', 'further_tax_amount' => 'decimal:2',
            'line_subtotal' => 'decimal:2', 'line_total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
