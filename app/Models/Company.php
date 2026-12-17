<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory;

    public const TEMPLATES = [
        'classic' => ['name' => 'Classic', 'description' => 'Traditional invoice-book style with a clear ruled table.'],
        'modern' => ['name' => 'Modern', 'description' => 'Clean contemporary layout with a strong total summary.'],
        'minimal' => ['name' => 'Minimal', 'description' => 'Compact black-and-white, easy on printer ink.'],
        'professional' => ['name' => 'Professional', 'description' => 'Structured business header and customer details.'],
        'bold' => ['name' => 'Bold', 'description' => 'Brand-colour header and a prominent amount due.'],
    ];

    public const PROVINCES = ['Punjab', 'Sindh', 'Khyber Pakhtunkhwa', 'Balochistan', 'Islamabad Capital Territory', 'Gilgit-Baltistan', 'Azad Jammu & Kashmir'];

    public const PROVINCIAL_AUTHORITIES = ['PRA' => 'Punjab (PRA)', 'SRB' => 'Sindh (SRB)', 'KPRA' => 'Khyber Pakhtunkhwa (KPRA)', 'BRA' => 'Balochistan (BRA)', 'ICT' => 'Islamabad (ICT)'];

    // status is set explicitly by the Super Admin only.
    protected $fillable = [
        'name', 'address', 'phone', 'email', 'website', 'ntn', 'strn', 'city', 'province',
        'primary_color', 'accent_color', 'default_invoice_template', 'invoice_prefix',
        'invoice_number_includes_year', 'invoice_terms', 'invoice_footer', 'allow_walk_in',
        'federal_sales_tax_enabled', 'provincial_sales_tax_enabled',
        'provincial_tax_authority', 'provincial_tax_number',
    ];

    protected $attributes = [
        'status' => 'active', 'fbr_allowed' => false, 'currency' => 'PKR', 'primary_color' => '#696cff',
        'default_invoice_template' => 'classic', 'invoice_prefix' => 'INV',
        'invoice_number_includes_year' => true, 'allow_walk_in' => false,
        'federal_sales_tax_enabled' => false, 'provincial_sales_tax_enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'invoice_number_includes_year' => 'boolean',
            'allow_walk_in' => 'boolean',
            'fbr_allowed' => 'boolean',
            'federal_sales_tax_enabled' => 'boolean',
            'provincial_sales_tax_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Company $company) {
            if (! $company->slug) {
                $base = Str::slug($company->name) ?: 'company';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                    $slug = "$base-$i";
                }
                $company->slug = $slug;
            }
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function owner(): ?User
    {
        return $this->users->first(fn (User $user) => $user->pivot->role === 'owner');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Tax types the company has both enabled and supplied a registration number for. */
    public function authorisedTaxTypes(): array
    {
        return array_keys(array_filter([
            TaxRate::FEDERAL => $this->federal_sales_tax_enabled && filled($this->strn),
            TaxRate::PROVINCIAL => $this->provincial_sales_tax_enabled && filled($this->provincial_tax_number),
        ]));
    }

    public function canIssueSalesTaxInvoices(): bool
    {
        return $this->authorisedTaxTypes() !== [];
    }

    /** The logo as a data URI: works in the browser and the PDF, and exposes no path. */
    public function logoDataUri(): ?string
    {
        $disk = Storage::disk('local');

        return $this->logo_path && $disk->exists($this->logo_path)
            ? 'data:image/png;base64,'.base64_encode($disk->get($this->logo_path))
            : null;
    }
}
