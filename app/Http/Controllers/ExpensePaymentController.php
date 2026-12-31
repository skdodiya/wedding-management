<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Services\ExpensePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpensePaymentController extends Controller
{
    public function store(Request $request, Expense $expense, ExpensePaymentService $service): RedirectResponse
    {
        $this->authorize('view', $expense);
        $this->authorize('create', ExpensePayment::class);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', Rule::in(['cash', 'upi', 'bank_transfer', 'cheque', 'other'])],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_advance' => ['sometimes', 'boolean'],
        ]);

        $service->addPayment($expense, $data, $request->user());

        return back()->with('success', __('payments.created'));
    }

    public function update(Request $request, ExpensePayment $payment, ExpensePaymentService $service): RedirectResponse
    {
        $this->authorize('update', $payment);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', Rule::in(['cash', 'upi', 'bank_transfer', 'cheque', 'other'])],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_advance' => ['sometimes', 'boolean'],
        ]);

        $service->updatePayment($payment, $data, $request->user());

        return back()->with('success', __('payments.updated'));
    }

    public function reverse(Request $request, ExpensePayment $payment, ExpensePaymentService $service): RedirectResponse
    {
        $this->authorize('reverse', $payment);
        $service->reversePayment($payment, $request->user(), $request->string('reason')->toString());

        return back()->with('success', __('payments.reversed'));
    }
}
