<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Models\ExpensePaymentAudit;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpensePaymentService
{
    public function __construct(private ActivityLogger $activityLogger) {}

    public function addPayment(Expense $expense, array $data, User $user): ExpensePayment
    {
        return DB::transaction(function () use ($expense, $data, $user) {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            $amount = Money::of($data['amount']);
            $remaining = $expense->remainingAmount();

            if (Money::compare($amount, '0.00') <= 0) {
                throw ValidationException::withMessages(['amount' => __('payments.amount_positive')]);
            }

            if (Money::compare($amount, $remaining) > 0) {
                throw ValidationException::withMessages(['amount' => __('payments.overpayment')]);
            }

            $payment = $expense->payments()->create([
                'amount' => $amount,
                'payment_date' => $data['payment_date'],
                'payment_mode' => $data['payment_mode'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_advance' => (bool) ($data['is_advance'] ?? false),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            ExpensePaymentAudit::query()->create([
                'expense_payment_id' => $payment->id,
                'action' => 'created',
                'new_values' => $payment->only(['amount', 'payment_date', 'payment_mode', 'transaction_reference', 'notes', 'is_advance']),
                'user_id' => $user->id,
            ]);

            $this->refreshStatus($expense);
            $this->activityLogger->log($user, 'payment.created', $payment, ['expense_id' => $expense->id, 'amount' => $amount]);

            return $payment;
        });
    }

    public function updatePayment(ExpensePayment $payment, array $data, User $user): ExpensePayment
    {
        return DB::transaction(function () use ($payment, $data, $user) {
            $payment = ExpensePayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->reversed_at) {
                throw ValidationException::withMessages(['payment' => __('payments.already_reversed')]);
            }

            $expense = Expense::query()->lockForUpdate()->findOrFail($payment->expense_id);
            $old = $payment->only(['amount', 'payment_date', 'payment_mode', 'transaction_reference', 'notes', 'is_advance']);
            $newAmount = Money::of($data['amount']);
            $paidWithoutThis = Money::sub($expense->totalPaid(), (string) $payment->amount);
            $remaining = Money::sub((string) $expense->total_deal_amount, $paidWithoutThis);

            if (Money::compare($newAmount, $remaining) > 0) {
                throw ValidationException::withMessages(['amount' => __('payments.overpayment')]);
            }

            $payment->update([
                'amount' => $newAmount,
                'payment_date' => $data['payment_date'],
                'payment_mode' => $data['payment_mode'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_advance' => (bool) ($data['is_advance'] ?? false),
                'updated_by' => $user->id,
            ]);

            ExpensePaymentAudit::query()->create([
                'expense_payment_id' => $payment->id,
                'action' => 'updated',
                'old_values' => $old,
                'new_values' => $payment->fresh()->only(['amount', 'payment_date', 'payment_mode', 'transaction_reference', 'notes', 'is_advance']),
                'user_id' => $user->id,
            ]);

            $this->refreshStatus($expense);
            $this->activityLogger->log($user, 'payment.updated', $payment);

            return $payment->fresh();
        });
    }

    public function reversePayment(ExpensePayment $payment, User $user, ?string $reason = null): ExpensePayment
    {
        return DB::transaction(function () use ($payment, $user, $reason) {
            $payment = ExpensePayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->reversed_at) {
                throw ValidationException::withMessages(['payment' => __('payments.already_reversed')]);
            }

            $old = $payment->only(['amount', 'reversed_at']);
            $payment->update([
                'reversed_at' => now(),
                'reversed_by' => $user->id,
                'reversal_reason' => $reason,
                'updated_by' => $user->id,
            ]);

            ExpensePaymentAudit::query()->create([
                'expense_payment_id' => $payment->id,
                'action' => 'reversed',
                'old_values' => $old,
                'new_values' => $payment->fresh()->only(['reversed_at', 'reversal_reason']),
                'user_id' => $user->id,
            ]);

            $this->refreshStatus($payment->expense);
            $this->activityLogger->log($user, 'payment.reversed', $payment);

            return $payment->fresh();
        });
    }

    public function refreshStatus(Expense $expense): void
    {
        $expense->refresh();
        $paid = $expense->totalPaid();
        $total = Money::of($expense->total_deal_amount);
        $remaining = Money::sub($total, $paid);
        $duePassed = $expense->due_date && $expense->due_date->isPast() && ! $expense->due_date->isToday();

        if (Money::compare($remaining, '0.00') <= 0) {
            $status = PaymentStatus::Paid;
        } elseif ($duePassed) {
            $status = PaymentStatus::Overdue;
        } elseif (Money::compare($paid, '0.00') > 0) {
            $status = PaymentStatus::PartiallyPaid;
        } else {
            $status = PaymentStatus::Unpaid;
        }

        $expense->forceFill(['payment_status' => $status->value])->save();
    }
}
