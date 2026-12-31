<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wedding_id',
        'expense_type',
        'expense_category_id',
        'vendor_id',
        'name',
        'total_deal_amount',
        'paid_by_user_id',
        'created_by',
        'updated_by',
        'expense_date',
        'due_date',
        'description',
        'payment_status',
    ];

    protected function casts(): array
    {
        return [
            'total_deal_amount' => 'decimal:2',
            'expense_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ExpensePayment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ExpenseAttachment::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function cashAllocations(): HasMany
    {
        return $this->hasMany(ExpenseCashAllocation::class);
    }

    public function activePayments(): HasMany
    {
        return $this->payments()->whereNull('reversed_at');
    }

    public function totalPaid(): string
    {
        return Money::of($this->activePayments()->sum('amount'));
    }

    public function remainingAmount(): string
    {
        return Money::sub((string) $this->total_deal_amount, $this->totalPaid());
    }
}
