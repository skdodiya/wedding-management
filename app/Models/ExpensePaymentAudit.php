<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpensePaymentAudit extends Model
{
    protected $fillable = [
        'expense_payment_id',
        'action',
        'old_values',
        'new_values',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ExpensePayment::class, 'expense_payment_id');
    }
}
