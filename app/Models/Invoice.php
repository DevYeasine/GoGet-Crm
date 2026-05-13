<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\OrderByLatest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasUuid, OrderByLatest, SoftDeletes;

    const STATUS_UNPAID         = 'unpaid';
    const STATUS_PARTIALLY_PAID = 'partially_paid';
    const STATUS_PAID           = 'paid';
    const STATUS_OVERDUE        = 'overdue';

    const STATUSES = [
        self::STATUS_UNPAID,
        self::STATUS_PARTIALLY_PAID,
        self::STATUS_PAID,
        self::STATUS_OVERDUE,
    ];

    const METHOD_BANK_TRANSFER = 'bank_transfer';
    const METHOD_CREDIT_CARD   = 'credit_card';
    const METHOD_CASH          = 'cash';
    const METHOD_CHEQUE        = 'cheque';

    const METHODS = [
        self::METHOD_BANK_TRANSFER,
        self::METHOD_CREDIT_CARD,
        self::METHOD_CASH,
        self::METHOD_CHEQUE,
    ];

    protected $fillable = [
        'invoice_number',
        'client_id',
        'issue_date',
        'due_date',
        'line_items',
        'subtotal',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'balance_due',
        'payment_status',
        'payment_method',
        'payment_received_date',
        'notes',
        'sent_to_client',
        'sent_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'line_items'             => 'array',
            'subtotal'               => 'decimal:2',
            'tax_amount'             => 'decimal:2',
            'total_amount'           => 'decimal:2',
            'amount_paid'            => 'decimal:2',
            'balance_due'            => 'decimal:2',
            'issue_date'             => 'date',
            'due_date'               => 'date',
            'sent_to_client'         => 'boolean',
            'payment_received_date'  => 'datetime',
            'sent_date'              => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Invoice $invoice) {
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = static::generateInvoiceNumber();
            }
        });
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('received_date');
    }

    // -------------------------------------------------------------------------
    // Business logic
    // -------------------------------------------------------------------------

    /**
     * Recalculate balance_due and payment_status based on current totals.
     * Call this after any change to amount_paid, total_amount, or due_date.
     * Does NOT save — caller must call save() or update() afterwards.
     */
    public function recalcStatus(): void
    {
        $this->balance_due = round(max(0, $this->total_amount - $this->amount_paid), 2);

        if ($this->balance_due <= 0) {
            $this->payment_status = self::STATUS_PAID;
        } elseif ($this->amount_paid > 0) {
            $this->payment_status = self::STATUS_PARTIALLY_PAID;
        } elseif (now()->startOfDay()->gt($this->due_date)) {
            $this->payment_status = self::STATUS_OVERDUE;
        } else {
            $this->payment_status = self::STATUS_UNPAID;
        }
    }

    /**
     * Calculate subtotal, total_amount, and balance_due from line items.
     * Normalises each item's `total` field to quantity × unit_price.
     */
    public function computeTotalsFromLineItems(float $taxAmount = 0): void
    {
        $items = collect($this->line_items ?? [])->map(function (array $item) {
            $item['total'] = round((float) $item['quantity'] * (float) $item['unit_price'], 2);
            return $item;
        })->all();

        $this->line_items   = $items;
        $this->subtotal     = round(array_sum(array_column($items, 'total')), 2);
        $this->tax_amount   = round($taxAmount, 2);
        $this->total_amount = round($this->subtotal + $this->tax_amount, 2);
        $this->balance_due  = round(max(0, $this->total_amount - ($this->amount_paid ?? 0)), 2);
    }

    // -------------------------------------------------------------------------
    // Query scopes
    // -------------------------------------------------------------------------

    public function scopeFilterByClient(Builder $query, ?string $clientId): Builder
    {
        return $clientId ? $query->where('client_id', $clientId) : $query;
    }

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('payment_status', $status) : $query;
    }

    public function scopeFilterByDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from) {
            $query->where('issue_date', '>=', $from);
        }
        if ($to) {
            $query->where('issue_date', '<=', $to);
        }
        return $query;
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private static function generateInvoiceNumber(): string
    {
        $year   = now()->year;
        $prefix = "INV-{$year}-";

        $last = static::withTrashed()
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT);
    }
}
