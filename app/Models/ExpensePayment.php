<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpensePayment extends Model
{
    protected $fillable = [
        'expense_id',
        'amount',
        'payment_date',
        'payment_mode',
        'transaction_reference',
        'notes',
        'is_advance',
        'created_by',
        'updated_by',
        'reversed_at',
        'reversed_by',
        'reversal_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'is_advance' => 'boolean',
            'reversed_at' => 'datetime',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(ExpensePaymentAudit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
