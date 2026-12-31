<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseType;
use App\Enums\PaymentMode;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\ExpenseCategory;
use App\Models\Vendor;
use App\Services\ActivityLogger;
use App\Services\CashLedgerService;
use App\Services\ExpensePaymentService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function general(Request $request, CashLedgerService $ledger): Response
    {
        return $this->index($request, $ledger, ExpenseType::General->value, 'Expenses/General');
    }

    public function member(Request $request, CashLedgerService $ledger): Response
    {
        return $this->index($request, $ledger, ExpenseType::Member->value, 'Expenses/Member');
    }

    public function store(Request $request, ActivityLogger $logger, ExpensePaymentService $payments, CashLedgerService $ledger): RedirectResponse
    {
        $this->authorize('create', Expense::class);
        $wedding = $this->wedding();
        $data = $this->validated($request);
        $memberIds = $this->validatedMemberIds($request, $ledger, $data['expense_type']);

        $expense = DB::transaction(function () use ($request, $wedding, $data, $memberIds, $payments, $ledger) {
            $expense = Expense::query()->create([
                'wedding_id' => $wedding->id,
                'expense_type' => $data['expense_type'],
                'name' => $data['name'],
                'total_deal_amount' => $data['amount'],
                'expense_date' => $data['expense_date'],
                'description' => $data['description'] ?? null,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
                'vendor_id' => $this->resolveVendor($wedding->id, $request->string('vendor_name')->toString()),
                'expense_category_id' => $this->resolveCategory($wedding->id, $data['expense_type'], $request->string('category_name')->toString()),
            ]);

            $expense->members()->sync($memberIds);
            $payments->refreshStatus($expense);
            $ledger->syncExpenseAllocations(
                $expense,
                $request->boolean('from_cash'),
                $request->integer('cash_account_id') ?: null,
                $request->input('allocations', []),
                $request->user(),
            );
            $this->saveAttachments($request, $expense);

            if (isset($data['paid_now']) && Money::compare($data['paid_now'], '0.00') > 0) {
                $payments->addPayment($expense, [
                    'amount' => $data['paid_now'],
                    'payment_date' => $data['expense_date'],
                    'payment_mode' => $data['payment_mode'],
                    'is_advance' => (bool) ($data['is_advance'] ?? false),
                ], $request->user());
            }

            return $expense;
        });

        $logger->log($request->user(), 'expense.created', $expense);

        return back()->with('success', __('expenses.created'));
    }

    public function show(Expense $expense, CashLedgerService $ledger): Response
    {
        $this->authorize('view', $expense);
        $expense->load([
            'category',
            'vendor',
            'creator:id,name',
            'members:id,name',
            'attachments',
            'cashAllocations.receipt.account:id,giver_name',
            'payments.creator:id,name',
            'payments.audits',
        ]);

        $expense->setAttribute('total_paid', $expense->totalPaid());
        $expense->setAttribute('remaining_amount', $expense->remainingAmount());

        return Inertia::render('Expenses/Show', [
            'expense' => $expense,
            'members' => auth()->user()->currentFamily->members()->orderBy('name')->get(['users.id', 'users.name']),
            'cashAccounts' => $ledger->accountsForExpenseForm($expense->wedding_id, $expense->id),
            'modes' => array_column(PaymentMode::cases(), 'value'),
        ]);
    }

    public function update(Request $request, Expense $expense, ActivityLogger $logger, ExpensePaymentService $payments, CashLedgerService $ledger): RedirectResponse
    {
        $this->authorize('update', $expense);
        $data = $this->validated($request, $expense);
        $memberIds = $this->validatedMemberIds($request, $ledger, $expense->expense_type);

        if (Money::compare($data['amount'], $expense->totalPaid()) < 0) {
            throw ValidationException::withMessages([
                'amount' => __('expenses.amount_below_paid'),
            ]);
        }

        DB::transaction(function () use ($request, $expense, $data, $memberIds, $payments, $ledger) {
            $expense->update([
                'name' => $data['name'],
                'total_deal_amount' => $data['amount'],
                'expense_date' => $data['expense_date'],
                'description' => $data['description'] ?? null,
                'updated_by' => $request->user()->id,
                'vendor_id' => $this->resolveVendor($expense->wedding_id, $request->string('vendor_name')->toString()),
                'expense_category_id' => $this->resolveCategory($expense->wedding_id, $expense->expense_type, $request->string('category_name')->toString()),
            ]);
            $expense->members()->sync($memberIds);
            $payments->refreshStatus($expense);
            $ledger->syncExpenseAllocations(
                $expense,
                $request->boolean('from_cash'),
                $request->integer('cash_account_id') ?: null,
                $request->input('allocations', []),
                $request->user(),
            );
            $this->saveAttachments($request, $expense);
        });

        $logger->log($request->user(), 'expense.updated', $expense);

        return back()->with('success', __('expenses.updated'));
    }

    public function destroy(Request $request, Expense $expense, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('delete', $expense);
        $expense->cashAllocations()->delete();
        $expense->delete();
        $logger->log($request->user(), 'expense.deleted', $expense);

        return redirect()->route($expense->expense_type === 'member' ? 'expenses.member' : 'expenses.general')
            ->with('success', __('expenses.deleted'));
    }

    public function storeAttachments(Request $request, Expense $expense): RedirectResponse
    {
        $this->authorize('update', $expense);
        $request->validate([
            'attachments' => ['required', 'array', 'min:1'],
            'attachments.*' => ['file', 'max:8192', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $this->saveAttachments($request, $expense);

        return back()->with('success', __('expenses.attachments_added'));
    }

    public function downloadAttachment(ExpenseAttachment $attachment)
    {
        $this->authorize('view', $attachment->expense);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    public function viewAttachment(ExpenseAttachment $attachment)
    {
        $this->authorize('view', $attachment->expense);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
        ]);
    }

    private function index(Request $request, CashLedgerService $ledger, string $type, string $page): Response
    {
        $this->authorize('viewAny', Expense::class);
        $wedding = $this->wedding();

        $expenses = Expense::query()
            ->with(['members:id,name', 'cashAllocations.receipt.account:id,giver_name'])
            ->withSum(['activePayments as total_paid'], 'amount')
            ->where('wedding_id', $wedding->id)
            ->where('expense_type', $type)
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($request->integer('member_id'), function ($query, $memberId) {
                $query->whereHas('members', fn ($members) => $members->where('users.id', $memberId));
            })
            ->latest('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $expenses->getCollection()->transform(function (Expense $expense) {
            $paid = Money::of($expense->total_paid ?? 0);
            $expense->setAttribute('total_paid', $paid);
            $expense->setAttribute('remaining_amount', Money::sub((string) $expense->total_deal_amount, $paid));

            return $expense;
        });

        $total = Expense::query()
            ->where('wedding_id', $wedding->id)
            ->where('expense_type', $type)
            ->sum('total_deal_amount');

        $paid = '0.00';
        Expense::query()
            ->where('wedding_id', $wedding->id)
            ->where('expense_type', $type)
            ->withSum(['activePayments as total_paid'], 'amount')
            ->get(['id'])
            ->each(function (Expense $expense) use (&$paid) {
                $paid = Money::add($paid, Money::of($expense->total_paid ?? 0));
            });

        return Inertia::render($page, [
            'expenses' => $expenses,
            'filters' => $request->only(['search', 'member_id']),
            'members' => $request->user()->currentFamily->members()->orderBy('name')->get(['users.id', 'users.name']),
            'cashAccounts' => $ledger->accountsForExpenseForm($wedding->id),
            'total' => Money::of($total),
            'paid' => Money::of($paid),
            'remaining' => Money::sub(Money::of($total), Money::of($paid)),
        ]);
    }

    /**
     * @return array{name: string, expense_type: string, amount: string, expense_date: string, description: ?string}
     */
    private function validated(Request $request, ?Expense $expense = null): array
    {
        if (! $request->filled('amount') && $request->filled('total_deal_amount')) {
            $request->merge(['amount' => $request->input('total_deal_amount')]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'expense_type' => [$expense ? 'sometimes' : 'required', Rule::in(['general', 'member'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer'],
            'from_cash' => ['sometimes', 'boolean'],
            'cash_account_id' => ['nullable', 'integer'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.cash_receipt_id' => ['required_with:allocations', 'integer'],
            'allocations.*.amount' => ['nullable', 'numeric', 'min:0'],
            'attachments.*' => ['nullable', 'file', 'max:8192', 'mimes:jpg,jpeg,png,webp,pdf'],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', Rule::in(['cash', 'upi', 'bank_transfer', 'cheque', 'other'])],
            'is_advance' => ['sometimes', 'boolean'],
        ]);

        $data['amount'] = Money::of($data['amount']);
        $data['expense_type'] = $data['expense_type'] ?? $expense?->expense_type;

        if (! $expense && $request->filled('paid_now') && Money::compare(Money::of($request->input('paid_now')), '0.00') > 0) {
            if (! $request->filled('payment_mode')) {
                throw ValidationException::withMessages([
                    'payment_mode' => __('validation.required', ['attribute' => __('payments.mode')]),
                ]);
            }

            $data['paid_now'] = Money::of($request->input('paid_now'));
            $data['payment_mode'] = $data['payment_mode'];
            $data['is_advance'] = $request->boolean('is_advance');

            if (Money::compare($data['paid_now'], $data['amount']) > 0) {
                throw ValidationException::withMessages([
                    'paid_now' => __('payments.overpayment'),
                ]);
            }
        } else {
            unset($data['paid_now'], $data['payment_mode'], $data['is_advance']);
        }

        return $data;
    }

    /**
     * @return list<int>
     */
    private function validatedMemberIds(Request $request, CashLedgerService $ledger, string $type): array
    {
        if ($type !== ExpenseType::Member->value) {
            return [];
        }

        $memberIds = collect($request->input('member_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($memberIds->isEmpty()) {
            throw ValidationException::withMessages([
                'member_ids' => __('expenses.members_required'),
            ]);
        }

        $familyIds = $ledger->familyMemberIds($request->user());
        foreach ($memberIds as $memberId) {
            if (! in_array($memberId, $familyIds, true)) {
                throw ValidationException::withMessages([
                    'member_ids' => __('cash.member_invalid'),
                ]);
            }
        }

        return $memberIds->all();
    }

    private function resolveVendor(int $weddingId, string $name): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        return Vendor::query()->firstOrCreate(['wedding_id' => $weddingId, 'name' => $name])->id;
    }

    private function resolveCategory(int $weddingId, string $type, string $name): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        return ExpenseCategory::query()->firstOrCreate([
            'wedding_id' => $weddingId,
            'expense_type' => $type,
            'name' => $name,
        ])->id;
    }

    private function saveAttachments(Request $request, Expense $expense): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store('expenses/'.$expense->id, 'local');
            $expense->attachments()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }
}
