<?php

use App\Models\Expense;
use App\Models\User;
use App\Services\ExpensePaymentService;

test('multiple payments update remaining amount', function () {
    [$user, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'paid_by_user_id' => $user->id,
        'total_deal_amount' => '150000.00',
    ]);

    $service = app(ExpensePaymentService::class);
    $service->addPayment($expense, [
        'amount' => '10000.00',
        'payment_date' => now()->toDateString(),
        'payment_mode' => 'upi',
        'is_advance' => true,
    ], $user);

    $service->addPayment($expense->fresh(), [
        'amount' => '40000.00',
        'payment_date' => now()->toDateString(),
        'payment_mode' => 'cash',
    ], $user);

    $expense->refresh();
    expect($expense->totalPaid())->toBe('50000.00');
    expect($expense->remainingAmount())->toBe('100000.00');
    expect($expense->payment_status)->toBe('partially_paid');
});

test('overpayment is prevented', function () {
    [$user, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'total_deal_amount' => '150000.00',
    ]);

    $this->actingAs($user)->post("/expenses/{$expense->id}/payments", [
        'amount' => '160000.00',
        'payment_date' => now()->toDateString(),
        'payment_mode' => 'cash',
    ])->assertSessionHasErrors('amount');
});

test('all members can view expenses', function () {
    [$owner, $family, $wedding] = weddingUser();
    Expense::factory()->create(['wedding_id' => $wedding->id, 'name' => 'Catering', 'created_by' => $owner->id]);

    $viewer = User::factory()->create(['current_family_id' => $family->id]);
    $family->members()->attach($viewer->id, ['role' => 'viewer', 'is_active' => true]);

    $this->actingAs($viewer)->get('/expenses/general')->assertOk();
});

test('reports show the expense total', function () {
    [$user, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'total_deal_amount' => '150000.00',
    ]);
    app(ExpensePaymentService::class)->addPayment($expense, [
        'amount' => '10000.00',
        'payment_date' => now()->toDateString(),
        'payment_mode' => 'upi',
        'is_advance' => true,
    ], $user);

    $this->actingAs($user)->get('/reports')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Reports/Index')
        ->where('report.totals.amount', '150000.00')
        ->where('report.totals.paid', '10000.00')
        ->where('report.totals.remaining', '140000.00')
        ->where('report.rows.0.name', 'Photography')
        ->where('report.rows.0.paid', '10000.00')
        ->where('report.rows.0.remaining', '140000.00')
    );
});
