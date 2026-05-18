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

    // Frontend-facing status values
    const STATUS_PENDING  = 'Pending';
    const STATUS_PAID     = 'Paid';
    const STATUS_PARTIAL  = 'Partial';
    const STATUS_OVERDUE  = 'Overdue';

    const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_PARTIAL,
        self::STATUS_OVERDUE,
    ];

    protected $fillable = [
        'invoice_number',
        'client_id',
        'service_filing_id',
        'invoice_date',
        'issue_date',
        'due_date',
        'line_items',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'balance_due',
        'payment_status',
        'payment_method',
        'payment_date',
        'payment_received_date',
        'terms',
        'notes',
        'sent_to_client',
        'sent_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'line_items'            => 'array',
            'subtotal'              => 'decimal:2',
            'tax_rate'              => 'decimal:4',
            'tax_amount'            => 'decimal:2',
            'total_amount'          => 'decimal:2',
            'amount_paid'           => 'decimal:2',
            'balance_due'           => 'decimal:2',
            'invoice_date'          => 'date',
            'issue_date'            => 'date',
            'due_date'              => 'date',
            'payment_date'          => 'date',
            'sent_to_client'        => 'boolean',
            'payment_received_date' => 'datetime',
            'sent_date'             => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Invoice $invoice) {
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = static::generateInvoiceNumber();
            }
            // Sync invoice_date ↔ issue_date
            if (empty($invoice->invoice_date) && !empty($invoice->issue_date)) {
                $invoice->invoice_date = $invoice->issue_date;
            }
            if (empty($invoice->issue_date) && !empty($invoice->invoice_date)) {
                $invoice->issue_date = $invoice->invoice_date;
            }
            // Set created_by from authenticated user if not provided
            if (empty($invoice->created_by)) {
                $invoice->created_by = auth()->id();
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

    public function recalcStatus(): void
    {
        $this->balance_due = round(max(0, (float) $this->total_amount - (float) $this->amount_paid), 2);

        if ($this->balance_due <= 0) {
            $this->payment_status = self::STATUS_PAID;
        } elseif ((float) $this->amount_paid > 0) {
            $this->payment_status = self::STATUS_PARTIAL;
        } elseif ($this->due_date && now()->startOfDay()->gt($this->due_date)) {
            $this->payment_status = self::STATUS_OVERDUE;
        } else {
            $this->payment_status = self::STATUS_PENDING;
        }
    }

    public function computeTotalsFromLineItems(float $taxAmount = 0): void
    {
        $items = collect($this->line_items ?? [])->map(function (array $item) {
            // Accept 'rate' or 'unit_price'
            $unitPrice = (float) ($item['unit_price'] ?? $item['rate'] ?? 0);
            $quantity  = (float) ($item['quantity'] ?? 1);
            $item['unit_price'] = $unitPrice;
            $item['rate']       = $unitPrice;
            $item['amount']     = round($quantity * $unitPrice, 2);
            $item['total']      = $item['amount'];
            return $item;
        })->all();

        $this->line_items   = $items;
        $this->subtotal     = round(array_sum(array_column($items, 'amount')), 2);
        $this->tax_amount   = round($taxAmount, 2);
        $this->total_amount = round((float) $this->subtotal + (float) $this->tax_amount, 2);
        $this->balance_due  = round(max(0, (float) $this->total_amount - (float) ($this->amount_paid ?? 0)), 2);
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
            $query->where('invoice_date', '>=', $from);
        }
        if ($to) {
            $query->where('invoice_date', '<=', $to);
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

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
