<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\CashReceipt;
use App\Services\ActivityLogger;
use App\Services\CashLedgerService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CashAccountController extends Controller
{
    public function index(Request $request, CashLedgerService $ledger): Response
    {
        $this->authorize('viewAny', CashAccount::class);
        $wedding = $this->wedding();

        $accounts = CashAccount::query()
            ->with(['holder:id,name', 'receipts'])
            ->where('wedding_id', $wedding->id)
            ->orderBy('giver_name')
            ->get()
            ->map(function (CashAccount $account) use ($ledger) {
                $totals = $ledger->accountTotals($account);

                return [
                    'id' => $account->id,
                    'giver_name' => $account->giver_name,
                    'holder_name' => $account->holder?->name,
                    'receipt_count' => $account->receipts->count(),
                    'received' => $totals['received'],
                    'spent' => $totals['spent'],
                    'remaining' => $totals['remaining'],
                ];
            });

        return Inertia::render('Cash/Index', [
            'accounts' => $accounts,
            'members' => $request->user()->currentFamily->members()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function store(Request $request, ActivityLogger $logger, CashLedgerService $ledger): RedirectResponse
    {
        $this->authorize('create', CashAccount::class);
        $wedding = $this->wedding();
        $data = $request->validate([
            'giver_name' => ['required', 'string', 'max:255'],
            'giver_user_id' => ['nullable', 'integer'],
            'holder_user_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'received_on' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $ledger->assertFamilyMember($request->user(), (int) $data['holder_user_id'], 'holder_user_id');
        if (! empty($data['giver_user_id'] ?? null)) {
            $ledger->assertFamilyMember($request->user(), (int) $data['giver_user_id'], 'giver_user_id');
        }

        $account = DB::transaction(function () use ($request, $wedding, $data) {
            $account = CashAccount::query()->create([
                'wedding_id' => $wedding->id,
                'giver_name' => trim($data['giver_name']),
                'giver_user_id' => $data['giver_user_id'] ?? null,
                'holder_user_id' => $data['holder_user_id'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $account->receipts()->create([
                'amount' => Money::of($data['amount']),
                'received_on' => $data['received_on'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            return $account;
        });

        $logger->log($request->user(), 'cash.received', $account);

        return redirect()->route('cash.show', $account)->with('success', __('cash.account_created'));
    }

    public function show(Request $request, CashAccount $cashAccount, CashLedgerService $ledger): Response
    {
        $this->authorize('view', $cashAccount);
        $cashAccount->load([
            'holder:id,name',
            'giver:id,name',
            'receipts' => fn ($query) => $query->orderBy('received_on')->orderBy('id'),
            'receipts.allocations.expense:id,name,expense_date,total_deal_amount,deleted_at',
        ]);

        $receipts = $cashAccount->receipts->map(function (CashReceipt $receipt) use ($ledger) {
            $spent = $ledger->receiptSpent($receipt);

            return [
                'id' => $receipt->id,
                'amount' => Money::of($receipt->amount),
                'received_on' => optional($receipt->received_on)?->toDateString(),
                'notes' => $receipt->notes,
                'spent' => $spent,
                'remaining' => $ledger->receiptRemaining($receipt),
                'expenses' => $receipt->allocations
                    ->filter(fn ($allocation) => $allocation->expense !== null)
                    ->map(fn ($allocation) => [
                        'id' => $allocation->expense->id,
                        'name' => $allocation->expense->name,
                        'expense_date' => optional($allocation->expense->expense_date)?->toDateString(),
                        'amount' => Money::of($allocation->amount),
                    ])->values(),
            ];
        });

        return Inertia::render('Cash/Show', [
            'account' => [
                'id' => $cashAccount->id,
                'giver_name' => $cashAccount->giver_name,
                'holder_name' => $cashAccount->holder?->name,
                'notes' => $cashAccount->notes,
            ],
            'receipts' => $receipts,
            'totals' => $ledger->accountTotals($cashAccount),
        ]);
    }

    public function storeReceipt(Request $request, CashAccount $cashAccount, ActivityLogger $logger): RedirectResponse
    {
        $this->authorize('update', $cashAccount);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'received_on' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $cashAccount->receipts()->create([
            'amount' => Money::of($data['amount']),
            'received_on' => $data['received_on'],
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $logger->log($request->user(), 'cash.received', $cashAccount, [
            'amount' => Money::of($data['amount']),
        ]);

        return back()->with('success', __('cash.receipt_created'));
    }
}
