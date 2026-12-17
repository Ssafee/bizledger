<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToCompany, HasFactory;

    public const UNITS = ['pcs', 'box', 'dozen', 'kg', 'g', 'litre', 'metre', 'hour', 'service'];

    public const FBR_FIELDS = ['hs_code', 'fbr_uom', 'fbr_sale_type', 'fbr_sro_schedule', 'fbr_sro_item'];

    protected $fillable = ['name', 'sku', 'description', 'unit', 'default_selling_price', 'is_active', 'hs_code', 'fbr_uom', 'fbr_sale_type', 'fbr_sro_schedule', 'fbr_sro_item'];

    protected $attributes = ['unit' => 'pcs', 'default_selling_price' => '0.00', 'is_active' => true];

    protected function casts(): array
    {
        return ['default_selling_price' => 'decimal:2', 'last_selling_price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->normalized_name = self::normalize($product->name);
        });
    }

    /** Case- and spacing-insensitive key used to prevent duplicates within a company. */
    public static function normalize(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /** Adds last_selling_price: the newest unit price on an issued, non-cancelled invoice. */
    public function scopeWithLastSellingPrice(Builder $query): void
    {
        $query->addSelect(['last_selling_price' => InvoiceItem::query()
            ->select('invoice_items.unit_price')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereColumn('invoice_items.product_id', 'products.id')
            ->whereNotIn('invoices.status', [Invoice::DRAFT, Invoice::CANCELLED])
            ->orderByDesc('invoices.invoice_date')
            ->orderByDesc('invoices.created_at')
            ->orderByDesc('invoices.id')
            ->orderByDesc('invoice_items.id')
            ->limit(1)]);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (filled($term)) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(fn ($q) => $q->where('products.name', 'like', $like)->orWhere('products.sku', 'like', $like));
        }
    }
}
