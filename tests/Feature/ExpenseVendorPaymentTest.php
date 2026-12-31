<?php

use App\Models\Expense;
use App\Models\User;
use App\Services\ExpensePaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('photography deal shows advance paid and remaining amount', function () {
    [$user, $family, $wedding] = weddingUser();

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Photography',
        'expense_type' => 'general',
        'amount' => '150000.00',
        'expense_date' => '2026-12-20',
        'paid_now' => '10000.00',
        'payment_mode' => 'upi',
        'is_advance' => true,
    ])->assertRedirect();

    $expense = Expense::query()->where('name', 'Photography')->first();
    expect($expense)->not->toBeNull();
    expect($expense->totalPaid())->toBe('10000.00');
    expect($expense->remainingAmount())->toBe('140000.00');
    expect($expense->payment_status)->toBe('partially_paid');
    expect($expense->payments()->first()->is_advance)->toBeTrue();

    $this->actingAs($user)->get('/expenses/general')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Expenses/General')
            ->where('expenses.data.0.name', 'Photography')
            ->where('expenses.data.0.total_paid', '10000.00')
            ->where('expenses.data.0.remaining_amount', '140000.00')
            ->where('paid', '10000.00')
            ->where('remaining', '140000.00')
        );

    $this->actingAs($user)->get("/expenses/{$expense->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Expenses/Show')
            ->where('expense.total_paid', '10000.00')
            ->where('expense.remaining_amount', '140000.00')
        );
});

test('later vendor payment reduces the remaining amount', function () {
    [$user, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'total_deal_amount' => '150000.00',
        'name' => 'Photography',
    ]);
    app(ExpensePaymentService::class)->addPayment($expense, [
        'amount' => '10000.00',
        'payment_date' => '2026-12-20',
        'payment_mode' => 'upi',
        'is_advance' => true,
    ], $user);

    $this->actingAs($user)->post("/expenses/{$expense->id}/payments", [
        'amount' => '40000.00',
        'payment_date' => '2026-12-28',
        'payment_mode' => 'cash',
    ])->assertRedirect();

    $expense->refresh();
    expect($expense->totalPaid())->toBe('50000.00');
    expect($expense->remainingAmount())->toBe('100000.00');
});

test('deal amount cannot be reduced below the amount already paid', function () {
    [$user, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'total_deal_amount' => '150000.00',
        'name' => 'Photography',
        'expense_date' => '2026-12-20',
    ]);
    app(ExpensePaymentService::class)->addPayment($expense, [
        'amount' => '10000.00',
        'payment_date' => '2026-12-20',
        'payment_mode' => 'upi',
        'is_advance' => true,
    ], $user);

    $this->actingAs($user)->put("/expenses/{$expense->id}", [
        'name' => 'Photography',
        'amount' => '5000.00',
        'expense_date' => '2026-12-20',
    ])->assertSessionHasErrors('amount');

    expect($expense->fresh()->total_deal_amount)->toBe('150000.00');
});

test('photos and bills can be added to an expense later', function () {
    Storage::fake('local');
    [$user, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $user->id,
        'name' => 'Photography',
    ]);

    $this->actingAs($user)->post("/expenses/{$expense->id}/attachments", [
        'attachments' => [
            UploadedFile::fake()->image('stage.jpg'),
            UploadedFile::fake()->create('bill.pdf', 80, 'application/pdf'),
        ],
    ])->assertRedirect();

    expect($expense->fresh()->attachments)->toHaveCount(2);
});

test('viewer cannot add photos to an expense', function () {
    Storage::fake('local');
    [$owner, $family, $wedding] = weddingUser();
    $expense = Expense::factory()->create([
        'wedding_id' => $wedding->id,
        'created_by' => $owner->id,
    ]);
    $viewer = User::factory()->create(['current_family_id' => $family->id]);
    $family->members()->attach($viewer->id, ['role' => 'viewer', 'is_active' => true]);

    $this->actingAs($viewer)->post("/expenses/{$expense->id}/attachments", [
        'attachments' => [UploadedFile::fake()->image('bill.jpg')],
    ])->assertForbidden();
});

test('advance payment cannot exceed the deal amount', function () {
    [$user] = weddingUser();

    $this->actingAs($user)->post('/expenses', [
        'name' => 'Photography',
        'expense_type' => 'general',
        'amount' => '150000.00',
        'expense_date' => '2026-12-20',
        'paid_now' => '160000.00',
        'payment_mode' => 'cash',
    ])->assertSessionHasErrors('paid_now');

    expect(Expense::query()->where('name', 'Photography')->exists())->toBeFalse();
});
