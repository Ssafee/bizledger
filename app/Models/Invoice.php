<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToCompany;

    public const DRAFT = 'draft';

    public const UNPAID = 'unpaid';

    public const PARTIALLY_PAID = 'partially_paid';

    public const PAID = 'paid';

    public const CANCELLED = 'cancelled';

    /** status => [label, Bootstrap colour] */
    public const STATUSES = [
        self::DRAFT => ['Draft', 'secondary'],
        self::UNPAID => ['Unpaid', 'danger'],
        self::PARTIALLY_PAID => ['Partially paid', 'warning'],
        self::PAID => ['Paid', 'success'],
        self::CANCELLED => ['Cancelled', 'dark'],
    ];

    public const FBR_SENDING = 'sending';

    public const FBR_SENT = 'sent';

    public const FBR_FAILED = 'failed';

    public const FBR_UNKNOWN = 'unknown';

    public const TYPES = ['commercial' => 'Commercial Invoice', 'sales_tax' => 'Sales Tax Invoice'];

    public const PAYMENT_METHODS = ['Cash', 'Bank transfer', 'Cheque', 'Easypaisa', 'JazzCash', 'Card', 'Other'];

    // Totals, status and number are assigned by services, never mass-assigned.
    protected $fillable = ['customer_id', 'invoice_date', 'due_date', 'invoice_type', 'notes', 'terms', 'payment_method', 'template_key'];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date:Y-m-d', 'due_date' => 'date:Y-m-d',
            'fbr_attempted_at' => 'datetime', 'fbr_submitted_at' => 'datetime',
            'issued_at' => 'datetime', 'cancelled_at' => 'datetime',
            'company_snapshot' => 'array', 'customer_snapshot' => 'array',
            'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2', 'amount_paid' => 'decimal:2', 'balance_due' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('payment_date')->orderBy('id');
    }

    /** Issued and still standing: what "invoiced" means everywhere in the app. */
    public function scopeIssued(Builder $query): void
    {
        $query->whereNotIn('invoices.status', [self::DRAFT, self::CANCELLED]);
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::CANCELLED;
    }

    public function acceptsPayment(): bool
    {
        return in_array($this->status, [self::UNPAID, self::PARTIALLY_PAID], true);
    }

    public function isOverdue(): bool
    {
        return $this->acceptsPayment() && $this->due_date?->isBefore(today());
    }

    /** We cannot tell whether FBR has this invoice: the answer was lost or never came. */
    public function fbrIsUnclear(): bool
    {
        return $this->fbr_status === self::FBR_UNKNOWN
            || ($this->fbr_status === self::FBR_SENDING && $this->fbr_attempted_at?->isBefore(now()->subMinutes(2)));
    }

    public function label(): string
    {
        return $this->invoice_number ?? 'Draft #'.$this->id;
    }

    /** Frozen name once issued; live name while a draft. */
    public function customerName(): string
    {
        return $this->customer_snapshot['name'] ?? $this->customer?->name ?? 'Walk-in customer';
    }
}
