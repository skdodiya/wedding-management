<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\Guest;
use App\Models\InvitationSendLog;
use App\Services\CashLedgerService;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(CashLedgerService $ledger): Response
    {
        $wedding = $this->wedding();
        $expenses = Expense::query()
            ->withSum(['activePayments as total_paid'], 'amount')
            ->where('wedding_id', $wedding->id)
            ->get();

        $total = '0.00';
        $general = '0.00';
        $member = '0.00';
        $paid = '0.00';

        foreach ($expenses as $expense) {
            $total = Money::add($total, (string) $expense->total_deal_amount);
            $paid = Money::add($paid, Money::of($expense->total_paid ?? 0));
            if ($expense->expense_type === 'general') {
                $general = Money::add($general, (string) $expense->total_deal_amount);
            } else {
                $member = Money::add($member, (string) $expense->total_deal_amount);
            }
        }

        $cashRemaining = '0.00';
        $accounts = CashAccount::query()->with('receipts')->where('wedding_id', $wedding->id)->get();
        foreach ($accounts as $account) {
            $cashRemaining = Money::add($cashRemaining, $ledger->accountTotals($account)['remaining']);
        }

        $guestCount = Guest::query()->where('wedding_id', $wedding->id)->count();
        $generated = Guest::query()
            ->where('wedding_id', $wedding->id)
            ->whereNotNull('invitation_name')
            ->where('invitation_name', '!=', '')
            ->count();
        $sent = InvitationSendLog::query()->where('wedding_id', $wedding->id)->where('status', 'sent_confirmed')->distinct('guest_id')->count('guest_id');

        return Inertia::render('Dashboard', [
            'stats' => [
                'guests' => $guestCount,
                'invitations_generated' => $generated,
                'invitations_sent' => $sent,
                'invitations_pending' => max($guestCount - $sent, 0),
                'general_total' => $general,
                'member_total' => $member,
                'expense_total' => $total,
                'paid_total' => $paid,
                'outstanding_total' => Money::sub($total, $paid),
                'cash_remaining' => $cashRemaining,
            ],
            'recentExpenses' => Expense::query()
                ->withSum(['activePayments as total_paid'], 'amount')
                ->where('wedding_id', $wedding->id)
                ->latest('expense_date')
                ->orderByDesc('id')
                ->limit(8)
                ->get(['id', 'name', 'expense_type', 'total_deal_amount', 'expense_date', 'payment_status'])
                ->map(function (Expense $expense) {
                    $paidAmount = Money::of($expense->total_paid ?? 0);
                    $expense->setAttribute('total_paid', $paidAmount);
                    $expense->setAttribute('remaining_amount', Money::sub((string) $expense->total_deal_amount, $paidAmount));

                    return $expense;
                }),
            'recentActivities' => ActivityLog::query()
                ->with('user:id,name')
                ->where('family_id', $wedding->family_id)
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }
}
