<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\CashReceipt;
use App\Models\Expense;
use App\Models\ExpenseCashAllocation;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CashLedgerService
{
    /**
     * @return list<int>
     */
    public function familyMemberIds(User $user): array
    {
        return $user->currentFamily
            ->members()
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function assertFamilyMember(User $actor, int $memberId, string $field): void
    {
        if (! in_array($memberId, $this->familyMemberIds($actor), true)) {
            throw ValidationException::withMessages([
                $field => __('cash.member_invalid'),
            ]);
        }
    }

    public function receiptSpent(CashReceipt $receipt, ?int $exceptExpenseId = null): string
    {
        $spent = ExpenseCashAllocation::query()
            ->where('cash_receipt_id', $receipt->id)
            ->whereHas('expense')
            ->when($exceptExpenseId, fn ($query) => $query->where('expense_id', '!=', $exceptExpenseId))
            ->sum('amount');

        return Money::of($spent);
    }

    public function receiptRemaining(CashReceipt $receipt, ?int $exceptExpenseId = null): string
    {
        return Money::sub((string) $receipt->amount, $this->receiptSpent($receipt, $exceptExpenseId));
    }

    /**
     * @return array{received: string, spent: string, remaining: string}
     */
    public function accountTotals(CashAccount $account): array
    {
        $received = '0.00';
        $spent = '0.00';

        foreach ($account->receipts as $receipt) {
            $received = Money::add($received, (string) $receipt->amount);
            $spent = Money::add($spent, $this->receiptSpent($receipt));
        }

        return [
            'received' => $received,
            'spent' => $spent,
            'remaining' => Money::sub($received, $spent),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function accountsForExpenseForm(int $weddingId, ?int $exceptExpenseId = null): Collection
    {
        return CashAccount::query()
            ->with(['holder:id,name', 'receipts' => fn ($query) => $query->orderBy('received_on')->orderBy('id')])
            ->where('wedding_id', $weddingId)
            ->orderBy('giver_name')
            ->get()
            ->map(function (CashAccount $account) use ($exceptExpenseId) {
                return [
                    'id' => $account->id,
                    'giver_name' => $account->giver_name,
                    'holder_name' => $account->holder?->name,
                    'receipts' => $account->receipts->map(fn (CashReceipt $receipt) => [
                        'id' => $receipt->id,
                        'amount' => Money::of($receipt->amount),
                        'received_on' => optional($receipt->received_on)?->toDateString(),
                        'remaining' => $this->receiptRemaining($receipt, $exceptExpenseId),
                    ])->values(),
                ];
            });
    }

    /**
     * @param  list<array{cash_receipt_id: int, amount: mixed}>  $allocations
     */
    public function syncExpenseAllocations(Expense $expense, bool $fromCash, ?int $cashAccountId, array $allocations, User $actor): void
    {
        $expense->cashAllocations()->delete();

        if (! $fromCash) {
            return;
        }

        if (! $cashAccountId) {
            throw ValidationException::withMessages([
                'cash_account_id' => __('cash.account_required'),
            ]);
        }

        $account = CashAccount::query()
            ->where('wedding_id', $expense->wedding_id)
            ->whereKey($cashAccountId)
            ->first();

        if (! $account) {
            throw ValidationException::withMessages([
                'cash_account_id' => __('cash.account_invalid'),
            ]);
        }

        $normalized = [];
        $allocated = '0.00';

        foreach ($allocations as $index => $allocation) {
            $amount = Money::of($allocation['amount'] ?? 0);
            if (Money::compare($amount, '0.00') <= 0) {
                continue;
            }

            $receiptId = (int) ($allocation['cash_receipt_id'] ?? 0);
            $receipt = CashReceipt::query()
                ->whereKey($receiptId)
                ->where('cash_account_id', $account->id)
                ->lockForUpdate()
                ->first();

            if (! $receipt) {
                throw ValidationException::withMessages([
                    "allocations.$index.cash_receipt_id" => __('cash.receipt_invalid'),
                ]);
            }

            $remaining = $this->receiptRemaining($receipt, $expense->id);
            if (Money::compare($amount, $remaining) > 0) {
                throw ValidationException::withMessages([
                    "allocations.$index.amount" => __('cash.receipt_overspend'),
                ]);
            }

            $normalized[$receipt->id] = Money::add($normalized[$receipt->id] ?? '0.00', $amount);
            $allocated = Money::add($allocated, $amount);
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'allocations' => __('cash.allocation_required'),
            ]);
        }

        if (Money::compare($allocated, (string) $expense->total_deal_amount) !== 0) {
            throw ValidationException::withMessages([
                'allocations' => __('cash.allocation_must_match'),
            ]);
        }

        foreach ($normalized as $receiptId => $amount) {
            $expense->cashAllocations()->create([
                'cash_receipt_id' => $receiptId,
                'amount' => $amount,
            ]);
        }
    }
}
