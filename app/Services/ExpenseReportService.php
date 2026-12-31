<?php

namespace App\Services;

use App\Models\Expense;
use App\Support\Money;
use Illuminate\Support\Collection;

class ExpenseReportService
{
    public function build(int $weddingId, array $filters = []): array
    {
        $query = Expense::query()
            ->with(['members:id,name', 'cashAllocations.receipt.account:id,giver_name'])
            ->withSum(['activePayments as total_paid'], 'amount')
            ->where('wedding_id', $weddingId)
            ->when($filters['expense_type'] ?? null, fn ($q, $type) => $q->where('expense_type', $type))
            ->when($filters['member_id'] ?? null, function ($q, $id) {
                $q->whereHas('members', fn ($members) => $members->where('users.id', $id));
            })
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('expense_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('expense_date', '<=', $to));

        $expenses = $query->orderBy('expense_date')->get();

        $rows = $expenses->map(function (Expense $expense) {
            $members = $expense->members->pluck('name')->filter()->implode(', ');
            $cashFrom = $expense->cashAllocations
                ->map(fn ($allocation) => $allocation->receipt?->account?->giver_name)
                ->filter()
                ->unique()
                ->implode(', ');
            $paid = Money::of($expense->total_paid ?? 0);

            return [
                'id' => $expense->id,
                'name' => $expense->name,
                'expense_type' => $expense->expense_type,
                'members' => $members !== '' ? $members : null,
                'cash_from' => $cashFrom !== '' ? $cashFrom : null,
                'expense_date' => optional($expense->expense_date)?->toDateString(),
                'amount' => Money::of($expense->total_deal_amount),
                'paid' => $paid,
                'remaining' => Money::sub((string) $expense->total_deal_amount, $paid),
                'description' => $expense->description,
            ];
        });

        return [
            'rows' => $rows,
            'totals' => [
                'amount' => $this->sum($rows, 'amount'),
                'paid' => $this->sum($rows, 'paid'),
                'remaining' => $this->sum($rows, 'remaining'),
            ],
            'by_member' => $this->groupByMembers($expenses),
            'by_date' => $this->group($rows, 'expense_date'),
            'by_type' => $this->group($rows, 'expense_type'),
            'by_cash' => $this->group($rows, 'cash_from'),
        ];
    }

    private function sum(Collection $rows, string $key): string
    {
        return $rows->reduce(fn ($carry, $row) => Money::add($carry, $row[$key]), '0.00');
    }

    private function group(Collection $rows, string $key): array
    {
        return $rows->groupBy(fn ($row) => $row[$key] ?: '—')->map(function (Collection $group, $label) {
            return [
                'label' => $label,
                'amount' => $this->sum($group, 'amount'),
            ];
        })->values()->all();
    }

    private function groupByMembers(Collection $expenses): array
    {
        $groups = [];

        foreach ($expenses as $expense) {
            $labels = $expense->members->pluck('name')->all();
            if ($labels === []) {
                $labels = ['—'];
            }

            foreach ($labels as $label) {
                $groups[$label] = Money::add($groups[$label] ?? '0.00', (string) $expense->total_deal_amount);
            }
        }

        return collect($groups)->map(fn ($amount, $label) => [
            'label' => $label,
            'amount' => $amount,
        ])->values()->all();
    }
}
