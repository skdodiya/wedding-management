<?php

use App\Models\CashAccount;
use App\Models\CashReceipt;
use App\Models\Expense;
use App\Models\User;

test('guests are redirected from cash accounts', function () {
    $this->get('/cash')->assertRedirect('/login');
});

test('viewer cannot record received cash', function () {
    [$owner, $family] = weddingUser();
    $viewer = User::factory()->create(['current_family_id' => $family->id]);
    $family->members()->attach($viewer->id, ['role' => 'viewer', 'is_active' => true]);

    $this->actingAs($viewer)->post('/cash', [
        'giver_name' => 'Mineshbhai',
        'holder_user_id' => $owner->id,
        'amount' => '50000.00',
        'received_on' => now()->toDateString(),
    ])->assertForbidden();
});

test('owner can record cash and add later amounts', function () {
    [$user] = weddingUser();

    $this->actingAs($user)->post('/cash', [
        'giver_name' => 'Mineshbhai',
        'holder_user_id' => $user->id,
        'amount' => '50000.00',
        'received_on' => '2026-12-01',
        'notes' => 'Wedding cash',
    ])->assertRedirect();

    $account = CashAccount::query()->first();
    expect($account)->not->toBeNull();
    $this->assertDatabaseHas('cash_receipts', [
        'cash_account_id' => $account->id,
        'amount' => '50000.00',
    ]);

    $this->actingAs($user)->post("/cash/{$account->id}/receipts", [
        'amount' => '20000.00',
        'received_on' => '2026-12-10',
    ])->assertRedirect();

    $this->actingAs($user)->post("/cash/{$account->id}/receipts", [
        'amount' => '10000.00',
        'received_on' => '2026-12-20',
    ])->assertRedirect();

    $this->actingAs($user)->get("/cash/{$account->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Cash/Show')
            ->where('totals.received', '80000.00')
            ->where('totals.spent', '0.00')
            ->where('totals.remaining', '80000.00')
            ->has('receipts', 3)
        );
});

test('expense can be paid from one cash receipt and remaining is tracked', function () {
    [$user, $family, $wedding] = weddingUser();
    $account = CashAccount::factory()->create([
        'wedding_id' => $wedding->id,
        'holder_user_id' => $user->id,
        'created_by' => $user->id,
        'giver_name' => 'Mineshbhai',
    ]);
    $first = CashReceipt::factory()->create([
        'cash_account_id' => $account->id,
        'amount' => '50000.00',
        'received_on' => '2026-12-01',
        'created_by' => $user->id,
    ]);
    CashReceipt::factory()->create([
        'cash_account_id' => $account->id,
        'amount' => '20000.00',
        'received_on' => '2026-12-10',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Flowers',
        'expense_type' => 'general',
        'amount' => '15000.00',
        'expense_date' => '2026-12-05',
        'description' => 'Mandap flowers',
        'from_cash' => true,
        'cash_account_id' => $account->id,
        'allocations' => [
            ['cash_receipt_id' => $first->id, 'amount' => '15000.00'],
        ],
    ])->assertRedirect();

    $this->assertDatabaseHas('expenses', [
        'wedding_id' => $wedding->id,
        'name' => 'Flowers',
        'total_deal_amount' => '15000.00',
    ]);
    $this->assertDatabaseHas('expense_cash_allocations', [
        'cash_receipt_id' => $first->id,
        'amount' => '15000.00',
    ]);

    $this->actingAs($user)->get("/cash/{$account->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('totals.received', '70000.00')
            ->where('totals.spent', '15000.00')
            ->where('totals.remaining', '55000.00')
            ->where('receipts.0.spent', '15000.00')
            ->where('receipts.0.remaining', '35000.00')
            ->where('receipts.0.expenses.0.name', 'Flowers')
            ->where('receipts.1.spent', '0.00')
            ->where('receipts.1.remaining', '20000.00')
        );
});

test('expense can be split across two cash receipts', function () {
    [$user, $family, $wedding] = weddingUser();
    $account = CashAccount::factory()->create([
        'wedding_id' => $wedding->id,
        'holder_user_id' => $user->id,
        'giver_name' => 'Mineshbhai',
    ]);
    $first = CashReceipt::factory()->create([
        'cash_account_id' => $account->id,
        'amount' => '50000.00',
        'received_on' => '2026-12-01',
    ]);
    $second = CashReceipt::factory()->create([
        'cash_account_id' => $account->id,
        'amount' => '20000.00',
        'received_on' => '2026-12-10',
    ]);

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Catering advance',
        'expense_type' => 'general',
        'amount' => '25000.00',
        'expense_date' => '2026-12-12',
        'from_cash' => true,
        'cash_account_id' => $account->id,
        'allocations' => [
            ['cash_receipt_id' => $first->id, 'amount' => '10000.00'],
            ['cash_receipt_id' => $second->id, 'amount' => '15000.00'],
        ],
    ])->assertRedirect();

    $this->assertDatabaseHas('expense_cash_allocations', [
        'cash_receipt_id' => $first->id,
        'amount' => '10000.00',
    ]);
    $this->assertDatabaseHas('expense_cash_allocations', [
        'cash_receipt_id' => $second->id,
        'amount' => '15000.00',
    ]);
});

test('cash receipt cannot be overspent', function () {
    [$user, $family, $wedding] = weddingUser();
    $account = CashAccount::factory()->create([
        'wedding_id' => $wedding->id,
        'holder_user_id' => $user->id,
        'giver_name' => 'Mineshbhai',
    ]);
    $receipt = CashReceipt::factory()->create([
        'cash_account_id' => $account->id,
        'amount' => '10000.00',
    ]);

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Too much',
        'expense_type' => 'general',
        'amount' => '12000.00',
        'expense_date' => now()->toDateString(),
        'from_cash' => true,
        'cash_account_id' => $account->id,
        'allocations' => [
            ['cash_receipt_id' => $receipt->id, 'amount' => '12000.00'],
        ],
    ])->assertSessionHasErrors('allocations.0.amount');

    $this->assertDatabaseMissing('expenses', ['name' => 'Too much']);
});

test('cash allocations must match the expense amount', function () {
    [$user, $family, $wedding] = weddingUser();
    $account = CashAccount::factory()->create([
        'wedding_id' => $wedding->id,
        'holder_user_id' => $user->id,
        'giver_name' => 'Mineshbhai',
    ]);
    $receipt = CashReceipt::factory()->create([
        'cash_account_id' => $account->id,
        'amount' => '50000.00',
    ]);

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Mismatch',
        'expense_type' => 'general',
        'amount' => '15000.00',
        'expense_date' => now()->toDateString(),
        'from_cash' => true,
        'cash_account_id' => $account->id,
        'allocations' => [
            ['cash_receipt_id' => $receipt->id, 'amount' => '10000.00'],
        ],
    ])->assertSessionHasErrors('allocations');
});

test('another family cannot view a cash account', function () {
    [$user, $family, $wedding] = weddingUser();
    $account = CashAccount::factory()->create([
        'wedding_id' => $wedding->id,
        'holder_user_id' => $user->id,
        'giver_name' => 'Mineshbhai',
    ]);

    [$other] = weddingUser(['email' => 'other@wedding.test']);

    $this->actingAs($other)->get("/cash/{$account->id}")->assertForbidden();
});

test('deleting an expense returns cash to the receipt', function () {
    [$user, $family, $wedding] = weddingUser();
    $account = CashAccount::factory()->create([
        'wedding_id' => $wedding->id,
        'holder_user_id' => $user->id,
        'giver_name' => 'Mineshbhai',
    ]);
    $receipt = CashReceipt::factory()->create([
        'cash_account_id' => $account->id,
        'amount' => '50000.00',
    ]);
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'total_deal_amount' => '15000.00',
        'name' => 'Lights',
    ]);
    $expense->cashAllocations()->create([
        'cash_receipt_id' => $receipt->id,
        'amount' => '15000.00',
    ]);

    $this->actingAs($user)->delete("/expenses/{$expense->id}")->assertRedirect();

    $this->actingAs($user)->get("/cash/{$account->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('totals.spent', '0.00')
            ->where('totals.remaining', '50000.00')
        );
});
